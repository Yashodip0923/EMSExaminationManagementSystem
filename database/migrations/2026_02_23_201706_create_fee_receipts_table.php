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
        Schema::create('fee_receipts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            
            $table->string('receipt_no')->unique(); // e.g. FY2324-001
            $table->foreignUlid('student_exam_registration_id')->constrained('student_exam_registrations', 'id')->cascadeOnDelete();
            
            $table->decimal('amount_paid', 10, 2);
            $table->string('payment_mode'); // Online, Cash, Cheque, Transfer
            $table->string('transaction_reference')->nullable();
            
            $table->string('financial_year'); // 2023-24
            $table->integer('serial_no'); // Daily/Yearly incrementing counter
            
            $table->foreignUlid('clerk_id')->nullable()->constrained('users', 'id')->nullOnDelete(); // The one who accepted offline payment
            
            $table->timestamp('payment_date');
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->unique(['financial_year', 'serial_no']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fee_receipts');
    }
};
