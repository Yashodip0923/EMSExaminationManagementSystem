<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 37. Student Course Enrollment
        Schema::create('student_courses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignUlid('course_academic_year_id')->constrained('course_academic_years', 'id')->cascadeOnDelete();
            
            $table->string('enrollment_no')->unique(); // Student ID for that specific course
            $table->date('admission_date')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 38. Student Subject Enrollment
        Schema::create('student_subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('student_course_id')->constrained('student_courses', 'id')->cascadeOnDelete();
            $table->foreignUlid('semester_vertical_subject_id')->constrained('semester_vertical_subjects', 'id')->cascadeOnDelete();
            
            $table->boolean('is_optional')->default(false); 
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 44. Student Exam Registrations (Exam Forms)
        Schema::create('student_exam_registrations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('student_course_id')->constrained('student_courses', 'id')->cascadeOnDelete();
            $table->foreignUlid('course_exam_detail_id')->constrained('course_exam_details', 'id')->cascadeOnDelete();
            
            $table->string('payment_status')->default('Pending'); 
            $table->string('approval_status')->default('Pending'); 
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('approved_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 45. Student Exam Marks (The Ledger)
        Schema::create('student_exam_marks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('student_exam_registration_id')->constrained('student_exam_registrations', 'id')->cascadeOnDelete();
            $table->foreignUlid('student_subject_id')->constrained('student_subjects', 'id')->cascadeOnDelete();
            $table->foreignUlid('semester_vertical_subject_type_id')->constrained('semester_vertical_subject_types', 'id')->cascadeOnDelete();
            
            $table->jsonb('co_marks')->nullable();
            $table->decimal('total_obtained_marks', 5, 2)->nullable();
            
            $table->foreignUlid('grade_id')->nullable()->constrained('grades', 'id')->nullOnDelete(); 
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete(); 
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique(['student_exam_registration_id', 'semester_vertical_subject_type_id'], 'student_exam_mark_unique');
        });

        // 46. Student Exam Mark History (Audit trails)
        Schema::create('student_exam_mark_histories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('student_exam_mark_id')->constrained('student_exam_marks', 'id')->cascadeOnDelete();
            
            $table->jsonb('old_co_marks')->nullable();
            $table->decimal('old_total_marks', 5, 2)->nullable();
            
            $table->jsonb('new_co_marks')->nullable();
            $table->decimal('new_total_marks', 5, 2)->nullable();
            
            $table->string('reason')->nullable(); 
            
            $table->foreignUlid('changed_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_exam_mark_histories');
        Schema::dropIfExists('student_exam_marks');
        Schema::dropIfExists('student_exam_registrations');
        Schema::dropIfExists('student_subjects');
        Schema::dropIfExists('student_courses');
    }
};
