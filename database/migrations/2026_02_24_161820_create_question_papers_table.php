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
        Schema::create('question_papers', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('exam_id')->constrained('exams', 'id');
            $table->foreignUlid('subject_id')->constrained('subjects', 'id');
            $table->foreignUlid('teacher_id')->constrained('users', 'id');
            
            $table->integer('set_number'); // 1, 2, or 3
            $table->string('file_path');
            $table->string('original_filename');
            
            $table->boolean('is_selected')->default(false);
            $table->string('selection_type')->nullable(); // Random, Manual
            $table->foreignUlid('selected_by')->nullable()->constrained('users', 'id');
            
            $table->timestamps();
            $table->softDeletes();
            
            // Uniqueness per set for a teacher/subject/exam
            $table->unique(['exam_id', 'subject_id', 'teacher_id', 'set_number'], 'unique_qp_set');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('question_papers');
    }
};
