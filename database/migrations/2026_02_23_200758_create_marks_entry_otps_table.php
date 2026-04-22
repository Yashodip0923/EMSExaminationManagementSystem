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
        Schema::create('marks_entry_otps', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->string('otp');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            
            // Context of the entry for verification
            $table->foreignUlid('course_exam_detail_id')->nullable();
            $table->foreignUlid('subject_id')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('marks_entry_otps');
    }
};
