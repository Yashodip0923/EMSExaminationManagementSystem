<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 24. Grade Systems
        Schema::create('grade_systems', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique();
            $table->integer('total_grades')->default(0);
            
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 25. Grades Master
        Schema::create('grades', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('grade_system_id')->constrained('grade_systems', 'id')->cascadeOnDelete();
            
            $table->decimal('max_percentage', 5, 2);
            $table->decimal('min_percentage', 5, 2);
            $table->string('grade'); // A, B, C
            $table->decimal('grade_point', 4, 2);
            $table->string('performance')->nullable(); // Excellent, Good
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 26. Exam Types
        Schema::create('exam_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique(); // Regular, ATKT, Additional
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 27. Exam Details (Session)
        Schema::create('exams', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_type_id')->constrained('exam_types', 'id')->cascadeOnDelete();
            
            $table->string('month'); // e.g., October
            $table->integer('year'); // e.g., 2026 
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 28. Course_AY_Sem_Exam_Details
        Schema::create('course_exam_details', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('exam_id')->constrained('exams', 'id')->cascadeOnDelete();
            $table->foreignUlid('semester_id')->constrained('semesters', 'id')->cascadeOnDelete();
            $table->foreignUlid('grade_system_id')->nullable()->constrained('grade_systems', 'id')->nullOnDelete();
            
            $table->date('date_of_commencement')->nullable();
            $table->date('date_of_result')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 29. Course_AY_Sem_Exam_Details_Subject_Type (Timetable)
        Schema::create('exam_timetables', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('course_exam_detail_id')->constrained('course_exam_details', 'id')->cascadeOnDelete();
            $table->foreignUlid('semester_vertical_subject_type_id')->constrained('semester_vertical_subject_types', 'id')->cascadeOnDelete();
            
            $table->date('exam_date')->nullable();
            $table->time('exam_time')->nullable();
            
            $table->boolean('is_changed')->default(false);
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique(['course_exam_detail_id', 'semester_vertical_subject_type_id'], 'exam_timetable_unique');
        });

        // 30. Exam Timetable Modify History
        Schema::create('exam_timetable_histories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('exam_timetable_id')->constrained('exam_timetables', 'id')->cascadeOnDelete();
            
            $table->date('old_exam_date')->nullable();
            $table->time('old_exam_time')->nullable();
            
            $table->foreignUlid('changed_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_timetable_histories');
        Schema::dropIfExists('exam_timetables');
        Schema::dropIfExists('course_exam_details');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('exam_types');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('grade_systems');
    }
};
