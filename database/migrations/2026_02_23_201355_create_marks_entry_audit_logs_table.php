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
        Schema::create('marks_entry_audit_logs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('user_id')->constrained('users', 'id'); // Action by who
            $table->foreignUlid('course_exam_detail_id');
            $table->foreignUlid('subject_id');
            $table->foreignUlid('student_id')->nullable(); // If specific student mark changed
            
            $table->string('action'); // Created, Modified, Locked, Approved, Rejected
            $table->string('old_marks')->nullable();
            $table->string('new_marks')->nullable();
            $table->text('remarks')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marks_entry_audit_logs');
    }
};
