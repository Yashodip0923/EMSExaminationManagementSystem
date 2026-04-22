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
        Schema::table('student_courses', function (Blueprint $table) {
            $table->string('payment_status')->default('Pending')->after('admission_date');
            $table->decimal('admission_fee', 10, 2)->default(0)->after('payment_status');
        });

        Schema::table('fee_receipts', function (Blueprint $table) {
            $table->foreignUlid('student_exam_registration_id')->nullable()->change();
            $table->foreignUlid('student_course_id')->nullable()->after('student_exam_registration_id')->constrained('student_courses', 'id');
        });
    }

    public function down(): void
    {
        Schema::table('student_courses', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'admission_fee']);
        });

        Schema::table('fee_receipts', function (Blueprint $table) {
            $table->dropForeign(['student_course_id']);
            $table->dropColumn('student_course_id');
        });
    }
};
