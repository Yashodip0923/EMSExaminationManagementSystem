<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Course;
use App\Models\AcademicYear;
use App\Models\CourseAcademicYear;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\SubjectVertical;
use App\Models\SemesterVertical;
use App\Models\SemesterVerticalSubject;

class SeedCurriculum extends Command
{
    protected $signature = 'app:seed-curriculum';
    protected $description = 'Seed course curriculum data';

    public function handle()
    {
        // 0. Base Master Data
        $stream = \App\Models\Stream::firstOrCreate(['name' => 'Science'], ['is_active' => true]);
        $level = \App\Models\Level::firstOrCreate(['short_name' => 'UG'], ['full_name' => 'Undergraduate', 'is_active' => true]);
        $dept = \App\Models\Department::firstOrCreate(['code' => 'IT_DEPT'], ['name' => 'Information Technology', 'is_active' => true]);
        
        $program = \App\Models\Program::firstOrCreate(
            ['short_name' => 'BSc IT'],
            [
                'name' => 'Bachelor of Science in Information Technology',
                'stream_id' => $stream->id,
                'level_id' => $level->id,
                'department_id' => $dept->id,
                'is_active' => true
            ]
        );

        // 1. Active AY
        $ay = AcademicYear::firstOrCreate(
            ['title' => '2024-2025'],
            ['is_active' => true, 'start_date' => '2024-06-01', 'end_date' => '2025-05-31']
        );

        // 2. Verticals
        $theory = SubjectVertical::firstOrCreate(['name' => 'Theory'], ['is_active' => true]);
        $practical = SubjectVertical::firstOrCreate(['name' => 'Practical'], ['is_active' => true]);

        // 3. Courses
        $bscIt = Course::firstOrCreate(
            ['short_name' => 'BSc IT'],
            ['name' => 'Bachelor of Science in Information Technology', 'program_id' => $program->id]
        );
        
        $bscCs = Course::firstOrCreate(
            ['short_name' => 'BSc CS'],
            ['name' => 'Bachelor of Science in Computer Science', 'program_id' => $program->id]
        );

        // 4. Subjects Data
        $subjectsMapping = [
            'BSc IT' => [
                1 => [
                    ['IP', 'Imperative Programming', 2, 800],
                    ['DE', 'Digital Electronics', 2, 800],
                    ['OS', 'Operating Systems', 2, 800],
                    ['DM', 'Discrete Mathematics', 2, 800],
                ],
                2 => [
                    ['OOP', 'Object Oriented Programming', 2, 1000],
                    ['MA', 'Microprocessor Architecture', 2, 1000],
                    ['WP', 'Web Programming', 2, 1000],
                    ['NSM', 'Numerical Methods', 2, 1000],
                ]
            ],
            'BSc CS' => [
                1 => [
                    ['C1', 'Computer Organization', 2, 900],
                    ['C2', 'Programming with C', 2, 900],
                    ['C3', 'Soft Skills', 2, 900],
                ]
            ]
        ];

        foreach ($subjectsMapping as $courseCode => $semData) {
            $course = Course::where('short_name', $courseCode)->first();
            $cay = CourseAcademicYear::firstOrCreate([
                'course_id' => $course->id,
                'academic_year_id' => $ay->id
            ]);

            foreach ($semData as $semNum => $subjs) {
                $semester = Semester::firstOrCreate([
                    'course_academic_year_id' => $cay->id,
                    'semester_number' => $semNum
                ], ['is_active' => true]);

                foreach ($subjs as $sEntry) {
                    [$code, $name, $credits, $fee] = $sEntry;
                    
                    $subject = Subject::firstOrCreate(['short_name' => $code], ['name' => $name, 'is_active' => true]);

                    // Add Theory
                    $svT = SemesterVertical::firstOrCreate(['semester_id' => $semester->id, 'vertical_id' => $theory->id]);
                    SemesterVerticalSubject::updateOrCreate([
                        'semester_vertical_id' => $svT->id,
                        'subject_id' => $subject->id
                    ], [
                        'subject_fee' => $fee,
                        'credits' => $credits,
                        'is_active' => true
                    ]);

                    // Add Practical
                    $svP = SemesterVertical::firstOrCreate(['semester_id' => $semester->id, 'vertical_id' => $practical->id]);
                    SemesterVerticalSubject::updateOrCreate([
                        'semester_vertical_id' => $svP->id,
                        'subject_id' => $subject->id
                    ], [
                        'subject_fee' => $fee * 0.5,
                        'credits' => $credits * 0.5,
                        'is_active' => true
                    ]);
                }
            }
        }

        $this->info('Curriculum Seeded Successfully!');
    }
}
