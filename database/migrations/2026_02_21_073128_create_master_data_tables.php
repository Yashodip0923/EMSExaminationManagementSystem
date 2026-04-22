<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 8. Academic_Years
        Schema::create('academic_years', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title'); // e.g., 2024-2025
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 9. Financial_Years
        Schema::create('financial_years', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('title'); // e.g., 2024-2025
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 10. Streams
        Schema::create('streams', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 11. Levels
        Schema::create('levels', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('short_name')->unique(); // e.g., UG, PG
            $table->string('full_name');
            
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 12. Departments
        Schema::create('departments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique();
            $table->string('code')->unique();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 13. Programs
        Schema::create('programs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('short_name');
            $table->string('name');
            
            // Foreign Keys
            $table->foreignUlid('stream_id')->constrained('streams', 'id')->cascadeOnDelete();
            $table->foreignUlid('level_id')->constrained('levels', 'id')->cascadeOnDelete();
            $table->foreignUlid('department_id')->constrained('departments', 'id')->cascadeOnDelete();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 14. Courses
        Schema::create('courses', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('short_name');
            $table->string('name');
            
            $table->foreignUlid('program_id')->constrained('programs', 'id')->cascadeOnDelete();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 15. Course Academic Years
        Schema::create('course_academic_years', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('course_id')->constrained('courses', 'id')->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained('academic_years', 'id')->cascadeOnDelete();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 16. Course_Academic_Year_Sem
        Schema::create('semesters', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('course_academic_year_id')->constrained('course_academic_years', 'id')->cascadeOnDelete();
            
            $table->integer('semester_number'); 
            $table->integer('number_of_verticals')->default(0);
            $table->decimal('total_credits', 5, 2)->default(0);
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 17. Subject Verticals
        Schema::create('subject_verticals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 18. Course_Academic_Year_Sem_Verticals (Semester Verticals)
        Schema::create('semester_verticals', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('semester_id')->constrained('semesters', 'id')->cascadeOnDelete();
            $table->foreignUlid('vertical_id')->constrained('subject_verticals', 'id')->cascadeOnDelete();
            
            $table->decimal('total_credits', 5, 2)->default(0);
            
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 19. Subjects
        Schema::create('subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('short_name'); // subject code
            $table->string('name');
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 20. Subject Types
        Schema::create('subject_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique(); // Theory, Practical
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 21. Semester Vertical Subjects
        Schema::create('semester_vertical_subjects', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('semester_vertical_id')->constrained('semester_verticals', 'id')->cascadeOnDelete();
            $table->foreignUlid('subject_id')->constrained('subjects', 'id')->cascadeOnDelete();
            
            $table->string('subject_code')->nullable();
            $table->decimal('credits', 5, 2)->default(0);
            $table->decimal('subject_fee', 8, 2)->default(0);
            $table->integer('max_marks')->default(100);
            $table->integer('min_marks')->default(40);
            
            $table->integer('number_of_cos')->default(0);
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->foreignUlid('updated_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 22. Subject COs (Course Outcomes)
        Schema::create('subject_cos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('semester_vertical_subject_id')->constrained('semester_vertical_subjects', 'id')->cascadeOnDelete();
            
            $table->string('co_no'); // CO1, CO2
            $table->text('description')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 23. Semester Vertical Subject Types
        Schema::create('semester_vertical_subject_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('semester_vertical_subject_id')->constrained('semester_vertical_subjects', 'id')->cascadeOnDelete();
            $table->foreignUlid('subject_type_id')->constrained('subject_types', 'id')->cascadeOnDelete();
            
            $table->integer('max_marks')->default(100);
            $table->integer('min_marks')->default(40);
            $table->boolean('is_co_wise_marks_entry')->default(false);
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('semester_vertical_subject_types');
        Schema::dropIfExists('subject_cos');
        Schema::dropIfExists('semester_vertical_subjects');
        Schema::dropIfExists('subject_types');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('semester_verticals');
        Schema::dropIfExists('subject_verticals');
        Schema::dropIfExists('semesters');
        Schema::dropIfExists('course_academic_years');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('levels');
        Schema::dropIfExists('streams');
        Schema::dropIfExists('financial_years');
        Schema::dropIfExists('academic_years');
    }
};
