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
        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->foreignUlid('support_ticket_id')->constrained('support_tickets', 'id')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete(); // Sender
            
            $table->text('message');
            $table->string('communication_medium')->default('Support Portal'); // Chat, Phone Call, Video Call, Letter, In-Person
            $table->string('attachment_path')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
    }
};
