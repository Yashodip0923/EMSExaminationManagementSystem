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
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->string('ticket_number')->unique();
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete(); // student/teacher who raised
            $table->foreignUlid('assigned_to')->nullable()->constrained('users', 'id')->nullOnDelete(); // helpline desk agent
            
            $table->string('subject');
            $table->text('description');
            
            $table->string('contact_number')->nullable();
            $table->string('category')->default('General'); // General, Exam, Admissions, Technical
            $table->string('priority')->default('Medium'); // Low, Medium, High, Critical
            $table->string('status')->default('Open'); // Open, In Progress, Resolved, Closed
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
    }
};
