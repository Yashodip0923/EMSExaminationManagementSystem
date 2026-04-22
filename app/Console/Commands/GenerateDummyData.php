<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\{
    AcademicYear, Stream, Level, Program, Department, Subject, SubjectType,
    Course, CourseAcademicYear, Semester, SemesterVertical, SubjectVertical,
    SemesterVerticalSubject, SemesterVerticalSubjectType,
    ExamType, Exam, CourseExamDetail, TeacherSubjectAssignment, MarksEntrySession,
    User, Role, UserHasRole
};
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class GenerateDummyData extends Command
{
    protected $signature = 'data:dummy';
    protected $description = 'Generate full dummy environment for testing all modules';

    public function handle()
    {
        $this->info('Starting Dummy Data Generation...');

        DB::beginTransaction();

        try {
            // 1. Core Masters
            $academicYear = AcademicYear::firstOrCreate(['title' => '2025-2026'], ['id' => Str::ulid(), 'start_date' => '2025-06-01', 'end_date' => '2026-05-31', 'is_active' => true]);
            $stream = Stream::firstOrCreate(['name' => 'Engineering'], ['id' => Str::ulid(), 'is_active' => true]);
            $level = Level::firstOrCreate(['short_name' => 'UG'], ['id' => Str::ulid(), 'full_name' => 'Undergraduate', 'is_active' => true]);
            
            $hodUser = User::whereHas('roles', fn($q) => $q->where('name', 'HOD'))->first();
            $department = Department::firstOrCreate(['code' => 'CS'], [
                'id' => Str::ulid(), 'name' => 'Computer Science Department',
                'is_active' => true
            ]);

            $program = Program::firstOrCreate(['short_name' => 'BTECH-CS'], [
                'id' => Str::ulid(), 'name' => 'B.Tech Computer Science',
                'stream_id' => $stream->id, 'level_id' => $level->id, 
                'department_id' => $department->id,
                'is_active' => true
            ]);

            // 2. Course & Semesters
            $course = Course::firstOrCreate(['short_name' => 'B.Tech-CS-25'], [
                'id' => Str::ulid(), 'name' => 'B.Tech Computer Science (2025)',
                'program_id' => $program->id, 'is_active' => true
            ]);

            $courseAcYear = CourseAcademicYear::firstOrCreate([
                'course_id' => $course->id, 'academic_year_id' => $academicYear->id
            ], ['id' => Str::ulid(), 'is_active' => true]);

            $semester = Semester::firstOrCreate(['course_academic_year_id' => $courseAcYear->id, 'semester_number' => 1], [
                'id' => Str::ulid(), 'number_of_verticals' => 2, 'total_credits' => 20, 'is_active' => true
            ]);

            // 3. Subjects & Verticals
            $vertical = SubjectVertical::firstOrCreate(['name' => 'Core Subject'], ['id' => Str::ulid(), 'is_active' => true]);
            $subjectType = SubjectType::firstOrCreate(['name' => 'Theory'], ['id' => Str::ulid(), 'is_active' => true]);

            $subject = Subject::firstOrCreate(['short_name' => 'CS101'], [
                'id' => Str::ulid(), 'name' => 'Programming Foundations',
                'is_active' => true
            ]);

            $semVertical = SemesterVertical::firstOrCreate([
                'semester_id' => $semester->id, 'vertical_id' => $vertical->id
            ], ['id' => Str::ulid(), 'total_credits' => 10, 'is_active' => true]);

            $semVertSubject = SemesterVerticalSubject::firstOrCreate([
                'semester_vertical_id' => $semVertical->id, 'subject_id' => $subject->id
            ], ['id' => Str::ulid(), 'subject_code' => 'CS101-25', 'credits' => 4, 'max_marks' => 100, 'min_marks' => 35, 'is_active' => true]);

            $semVertSubjType = SemesterVerticalSubjectType::firstOrCreate([
                'semester_vertical_subject_id' => $semVertSubject->id, 'subject_type_id' => $subjectType->id
            ], [
                'id' => Str::ulid(), 'min_marks' => 35, 'max_marks' => 100,
                'is_active' => true
            ]);

            // 4. Exams
            $examType = ExamType::firstOrCreate(['name' => 'End Semester'], ['id' => Str::ulid(), 'is_active' => true]);
            $exam = Exam::firstOrCreate(['exam_type_id' => $examType->id], [
                'id' => Str::ulid(), 
                'month' => 'December', 'year' => 2025, 'is_active' => true
            ]);

            $courseExamDetail = CourseExamDetail::firstOrCreate([
                'exam_id' => $exam->id, 'semester_id' => $semester->id
            ], [
                'id' => Str::ulid(), 'date_of_commencement' => '2025-12-01', 'date_of_result' => '2025-12-15',
                'is_active' => true
            ]);

            // 5. Staff Mapping (Teacher Subject Assignment)
            $teacherUser = User::whereHas('roles', fn($q) => $q->where('name', 'Teacher'))->first();
            if ($teacherUser) {
                $assignment = TeacherSubjectAssignment::firstOrCreate([
                    'teacher_id' => $teacherUser->id,
                    'semester_vertical_subject_type_id' => $semVertSubjType->id,
                ], ['id' => Str::ulid(), 'is_active' => true]);

                MarksEntrySession::firstOrCreate([
                    'teacher_subject_assignment_id' => $assignment->id,
                    'course_exam_detail_id' => $courseExamDetail->id,
                ], [
                    'id' => Str::ulid(), 'is_active' => true, 'is_locked' => false
                ]);
            }

            // 6. Bulk Fake Students
            $studentRole = Role::where('name', 'Student')->first();
            for ($i = 1; $i <= 5; $i++) {
                $uid = Str::random(5);
                $stu = User::create([
                    'id' => Str::ulid(), 'prn' => "PRN-2025-{$uid}",
                    'first_name' => "Student_{$i}", 'last_name' => 'Test',
                    'email' => "student{$i}@college.edu",
                    'password' => bcrypt('password'),
                    'default_role_id' => $studentRole->id,
                    'is_active' => true
                ]);
                UserHasRole::create(['id' => Str::ulid(), 'model_id' => $stu->id, 'model_type' => User::class, 'role_id' => $studentRole->id, 'is_active' => true]);
            }

            DB::commit();
            $this->info('Dummy data successfully inserted! The entire module pipeline flow is ready to test.');

        } catch (\Exception $e) {
            DB::rollBack();
            echo "\n-------------------\n";
            echo $e->getMessage();
            echo "\n-------------------\n";
            $this->error('Failed due to error above.');
        }
    }
}
