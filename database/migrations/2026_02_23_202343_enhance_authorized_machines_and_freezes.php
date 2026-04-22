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
        Schema::table('authorized_machines', function (Blueprint $table) {
            $table->string('approval_status')->default('Pending'); // Pending, Approved, Rejected
            $table->foreignUlid('approved_by')->nullable()->constrained('users', 'id');
            $table->text('approval_notes')->nullable();
            $table->timestamp('approved_at')->nullable();
        });

        Schema::create('system_freezes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->string('freeze_type'); // User, Role, Permission
            $table->string('target_id'); // ULID or Name
            
            $table->boolean('is_frozen')->default(true);
            $table->text('freeze_reason');
            
            $table->foreignUlid('action_by')->constrained('users', 'id'); // Principal
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
