<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 39. Countries
        Schema::create('countries', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique();
            $table->string('iso_code')->nullable();
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 40. States
        Schema::create('states', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('country_id')->constrained('countries', 'id')->cascadeOnDelete();
            
            $table->string('name');
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 41. Districts
        Schema::create('districts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('state_id')->constrained('states', 'id')->cascadeOnDelete();
            
            $table->string('name');
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 42. Caste Categories
        Schema::create('castes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('category_name')->unique(); // e.g., OPEN, OBC, SC, ST
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 43. Sub Castes
        Schema::create('sub_castes', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('caste_id')->constrained('castes', 'id')->cascadeOnDelete();
            
            $table->string('name');
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
            $table->softDeletes();
        });

        // 47. Document Types
        Schema::create('document_types', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('name')->unique(); // LC, Marksheet, Caste Cert
            
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        // 48. User Documents
        Schema::create('user_documents', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('user_id')->constrained('users', 'id')->cascadeOnDelete();
            $table->foreignUlid('document_type_id')->constrained('document_types', 'id')->cascadeOnDelete();
            
            $table->string('file_path'); // Secure ULID-named path in storage
            $table->string('verification_status')->default('Pending'); // Pending, Verified, Rejected
            
            $table->boolean('is_active')->default(true);
            $table->foreignUlid('verified_by')->nullable()->constrained('users', 'id')->nullOnDelete();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_documents');
        Schema::dropIfExists('document_types');
        Schema::dropIfExists('sub_castes');
        Schema::dropIfExists('castes');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('states');
        Schema::dropIfExists('countries');
    }
};
