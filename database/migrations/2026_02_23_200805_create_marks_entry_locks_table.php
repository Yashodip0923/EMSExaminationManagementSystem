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
        Schema::create('marks_entry_locks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('examiner_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignUlid('course_exam_detail_id');
            $table->foreignUlid('subject_id');
            
            $table->boolean('is_locked')->default(false);
            $table->timestamp('locked_at')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marks_entry_locks');
    }
};
