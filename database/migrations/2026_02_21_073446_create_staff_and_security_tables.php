<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 31. Principal History
        Schema::create('principal_histories', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained('academic_years', 'id')->cascadeOnDelete();
            
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('assigned_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 32. Department HODs
        Schema::create('department_hods', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('department_id')->constrained('departments', 'id')->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained('academic_years', 'id')->cascadeOnDelete();
            $table->foreignUlid('hod_id')->constrained('users', 'id')->cascadeOnDelete(); // teacher acting as HOD
            
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('assigned_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 33. Department Teachers
        Schema::create('department_teachers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('department_id')->constrained('departments', 'id')->cascadeOnDelete();
            $table->foreignUlid('academic_year_id')->constrained('academic_years', 'id')->cascadeOnDelete();
            $table->foreignUlid('teacher_id')->constrained('users', 'id')->cascadeOnDelete(); // teacher
            
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('assigned_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 34. Teacher Subject Assignments
        Schema::create('teacher_subject_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('teacher_id')->constrained('users', 'id')->cascadeOnDelete();
            // Assigns to a specific component (Theory/Practical)
            $table->foreignUlid('semester_vertical_subject_type_id')->constrained('semester_vertical_subject_types', 'id')->cascadeOnDelete();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('assigned_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->foreignUlid('approved_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 35. Authorized Machines (Security)
        Schema::create('authorized_machines', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->nullable()->constrained('users', 'id')->cascadeOnDelete(); 
            
            $table->string('mac_address')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('device_name')->nullable(); // Exam-PC-01
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('created_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 36. Marks Entry Sessions (Locks and state)
        Schema::create('marks_entry_sessions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('teacher_subject_assignment_id')->constrained('teacher_subject_assignments', 'id')->cascadeOnDelete();
            $table->foreignUlid('course_exam_detail_id')->constrained('course_exam_details', 'id')->cascadeOnDelete();
            
            $table->boolean('is_locked')->default(false);
            $table->foreignUlid('locked_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            $table->timestamp('locked_at')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marks_entry_sessions');
        Schema::dropIfExists('authorized_machines');
        Schema::dropIfExists('teacher_subject_assignments');
        Schema::dropIfExists('department_teachers');
        Schema::dropIfExists('department_hods');
        Schema::dropIfExists('principal_histories');
    }
};
