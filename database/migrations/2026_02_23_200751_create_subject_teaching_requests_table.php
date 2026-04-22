<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('subject_teaching_requests', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('teacher_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignUlid('semester_vertical_subject_type_id')->constrained('semester_vertical_subject_types', 'id')->cascadeOnDelete();
            
            $table->string('hod_approval')->default('Pending'); // Pending, Approved, Rejected
            $table->foreignUlid('hod_id')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->string('exam_committee_approval')->default('Pending'); // Pending, Approved, Rejected
            $table->foreignUlid('exam_committee_id')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->boolean('is_assigned_as_examiner')->default(false);
            
            $table->text('request_notes')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subject_teaching_requests');
    }
};
