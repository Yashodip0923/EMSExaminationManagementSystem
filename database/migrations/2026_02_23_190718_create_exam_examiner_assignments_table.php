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
        Schema::create('exam_examiner_assignments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('exam_timetable_id')->constrained('exam_timetables', 'id')->cascadeOnDelete();
            $table->foreignUlid('examiner_id')->constrained('users', 'id')->cascadeOnDelete();
            
            // Types: Grading, Re-evaluation, Re-verification, Photocopy-Review
            $table->string('assessment_type')->default('Grading');
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('assigned_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('exam_examiner_assignments');
    }
};
