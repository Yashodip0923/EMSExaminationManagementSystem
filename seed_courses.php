<?php

use App\Models\Program;
use App\Models\Course;
use App\Models\CourseAcademicYear;
use App\Models\AcademicYear;
use App\Models\Semester;
use App\Models\SemesterVertical;
use App\Models\Subject;
use App\Models\SemesterVerticalSubject;
use App\Models\SemesterVerticalSubjectType;
use App\Models\SubjectType;
use App\Models\Department;
use App\Models\Stream;
use App\Models\Level;
use App\Models\SubjectVertical;
use Illuminate\Support\Str;

require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

// Settings
$academicYearTitle = '2024-2025';
$ay = AcademicYear::where('title', $academicYearTitle)->first();
if (!$ay) {
    $ay = AcademicYear::create([
        'title' => $academicYearTitle,
        'start_date' => '2024-04-01',
        'end_date' => '2025-03-31',
        'is_active' => true
    ]);
}

$dept = Department::first();
$stream = Stream::first();
$level = Level::where('short_name', 'UG')->first();
$subVertical = SubjectVertical::first() ?? SubjectVertical::create(['name' => 'Core Subjects', 'is_active' => true]);
$subjectType = SubjectType::first() ?? SubjectType::create(['name' => 'Theory', 'is_active' => true]);

$programs = [
    ['short_name' => 'BSc IT', 'name' => 'Bachelor of Science in Information Technology'],
    ['short_name' => 'BSc CS', 'name' => 'Bachelor of Science in Computer Science']
];

$subjectsData = [
    'BSc IT' => [
        'FY' => [
            'Semester 1' => ['Discrete Mathematics', 'Digital Electronics', 'Programming with C', 'Communication Skills'], 
            'Semester 2' => ['Object Oriented Programming', 'Microprocessor Architecture', 'Web Programming', 'Computer Networks']
        ],
        'SY' => [
            'Semester 3' => ['Python Programming', 'Data Structures', 'Computer Networks II', 'Database Management Systems'], 
            'Semester 4' => ['Core Java', 'Introduction to Embedded Systems', 'Computer Oriented Statistical Techniques', 'Software Engineering']
        ],
        'TY' => [
            'Semester 5' => ['Software Project Management', 'Internet of Things', 'Advanced Web Programming', 'Artificial Intelligence'], 
            'Semester 6' => ['Software Quality Assurance', 'Security in Computing', 'Business Intelligence', 'Principles of GIS']
        ]
    ],
    'BSc CS' => [
        'FY' => [
            'Semester 1' => ['Computer Architecture', 'Programming with Python I', 'FOSS', 'Database Systems'], 
            'Semester 2' => ['Programming with C', 'Programming with Python II', 'Linux Admin', 'Advanced Data Structures']
        ],
        'SY' => [
            'Semester 3' => ['Theory of Computation', 'Core JAVA', 'Operating Systems', 'DBMS'], 
            'Semester 4' => ['Software Engineering', 'IoT', 'Android Development', 'Advanced JAVA']
        ],
        'TY' => [
            'Semester 5' => ['Artificial Intelligence', 'SQA', 'Network Security', 'Web Services'], 
            'Semester 6' => ['Data Science', 'Cloud Computing', 'Cyber Forensics', 'Image Processing']
        ]
    ]
];

foreach ($programs as $progData) {
    echo "Processing {$progData['short_name']}...\n";
    
    $program = Program::updateOrCreate(
        ['short_name' => $progData['short_name']],
        [
            'name' => $progData['name'],
            'department_id' => $dept->id,
            'stream_id' => $stream->id,
            'level_id' => $level->id,
            'is_active' => true
        ]
    );

    $course = Course::updateOrCreate(
        ['program_id' => $program->id],
        [
            'name' => $progData['name'],
            'short_name' => $progData['short_name'],
            'is_active' => true
        ]
    );

    $cay = CourseAcademicYear::updateOrCreate(
        ['course_id' => $course->id, 'academic_year_id' => $ay->id],
        ['is_active' => true]
    );

    $yearMap = ['FY' => [1, 2], 'SY' => [3, 4], 'TY' => [5, 6]];
    foreach ($yearMap as $yearKey => $sems) {
        foreach ($sems as $semNum) {
            $semester = Semester::updateOrCreate(
                ['course_academic_year_id' => $cay->id, 'semester_number' => $semNum],
                ['number_of_verticals' => 1, 'total_credits' => 20, 'is_active' => true]
            );

            $vertical = SemesterVertical::updateOrCreate(
                ['semester_id' => $semester->id, 'vertical_id' => $subVertical->id],
                ['total_credits' => 20]
            );

            $semName = "Semester $semNum";
            $subs = $subjectsData[$progData['short_name']][$yearKey][$semName] ?? [];
            
            foreach ($subs as $subName) {
                // Remove spaces and special chars for code
                $subCode = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', substr($subName, 0, 4))) . $semNum . "-25";
                
                $subject = Subject::updateOrCreate(
                    ['name' => $subName],
                    ['short_name' => strtoupper(substr(Str::slug($subName), 0, 5)), 'is_active' => true]
                );

                $svs = SemesterVerticalSubject::updateOrCreate(
                    [
                        'semester_vertical_id' => $vertical->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'subject_code' => $subCode,
                        'credits' => 4,
                        'subject_fee' => 500.00,
                        'max_marks' => 100,
                        'min_marks' => 35,
                        'is_active' => true
                    ]
                );

                SemesterVerticalSubjectType::updateOrCreate(
                    [
                        'semester_vertical_subject_id' => $svs->id,
                        'subject_type_id' => $subjectType->id,
                    ],
                    [
                        'max_marks' => 100,
                        'min_marks' => 35,
                        'is_active' => true
                    ]
                );
            }
        }
    }
}

echo "Successfully seeded courses and subjects.\n";
