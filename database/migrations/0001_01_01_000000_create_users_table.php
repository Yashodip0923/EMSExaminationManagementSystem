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
        // 1. Users Table
        Schema::create('users', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            // Core Identity
            $table->string('student_id')->nullable()->unique();
            $table->string('abc_id')->nullable()->unique();
            $table->string('adhar_card_id')->nullable()->unique();
            $table->string('prn')->nullable()->unique();
            
            // Name Fields
            $table->string('first_name');
            $table->string('last_name');
            $table->string('middle_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('mother_name_in_marathi')->nullable();
            $table->string('full_name_in_marathi')->nullable();
            
            // Contact & Auth
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('mobile1')->nullable()->unique();
            $table->string('mobile2')->nullable();
            $table->boolean('is_mobile1_verified')->default(false);
            $table->timestamp('mobile1_verified_at')->nullable();
            $table->string('password');
            
            // Personal & System
            $table->date('date_of_birth')->nullable();
            $table->string('gender')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('signature_path')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('default_role_id')->nullable(); 
            
            // Audit Trails (No immediate constraint to avoid circular dependency)
            $table->foreignUlid('created_by')->nullable();
            $table->foreignUlid('updated_by')->nullable();
            $table->foreignUlid('status_change_by')->nullable();
            $table->foreignUlid('approved_by')->nullable();
            
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUlid('user_id')->nullable()->index(); 
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('model_has_permissions');
        Schema::dropIfExists('role_has_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('permission_categories');
        Schema::dropIfExists('model_has_roles');
        Schema::dropIfExists('roles');
        
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
