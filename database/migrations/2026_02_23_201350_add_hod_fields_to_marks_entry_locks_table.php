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
        Schema::table('marks_entry_locks', function (Blueprint $table) {
            $table->string('hod_approval_status')->default('Pending'); // Pending, Approved, Sent Back
            $table->foreignUlid('hod_id')->nullable()->constrained('users', 'id');
            $table->timestamp('hod_approved_at')->nullable();
            
            $table->string('committee_approval_status')->default('Pending'); // Pending, Approved
            $table->foreignUlid('committee_id')->nullable()->constrained('users', 'id');
            $table->timestamp('committee_approved_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marks_entry_locks', function (Blueprint $table) {
            //
        });
    }
};
