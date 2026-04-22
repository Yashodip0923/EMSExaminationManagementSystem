<?php

namespace App\Models;

use App\Traits\BroadcastsSystemUpdates;

use Illuminate\Database\Eloquent\Model;

class FeeReceipt extends Model
{
    use BroadcastsSystemUpdates;
    use \Illuminate\Database\Eloquent\Concerns\HasUlids, \Illuminate\Database\Eloquent\SoftDeletes;

    protected $fillable = [
        'receipt_no',
        'student_exam_registration_id',
        'student_course_id',
        'amount_paid',
        'payment_mode',
        'transaction_reference',
        'financial_year',
        'serial_no',
        'clerk_id',
        'payment_date',
    ];

    public function registration()
    {
        return $this->belongsTo(StudentExamRegistration::class, 'student_exam_registration_id');
    }

    public function studentCourse()
    {
        return $this->belongsTo(StudentCourse::class, 'student_course_id');
    }

    public function clerk()
    {
        return $this->belongsTo(User::class, 'clerk_id');
    }
}
