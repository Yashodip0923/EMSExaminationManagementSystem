<?php

namespace App\Livewire\Student;

use Livewire\Component;
use App\Models\StudentExamRegistration;
use App\Models\FeeReceipt;
use Razorpay\Api\Api;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Attributes\Layout;
use App\Models\StudentCourse;

#[Layout('layouts.app')]
class FeesReceipts extends Component
{
    public $pendingRegistrations = [];
    public $pendingAdmissions = [];
    public $paidReceipts = [];
    
    public $razorpayOrderId = null;
    public $amountToPay = 0;
    public $registrationIdToPay = null;
    public $courseIdToPay = null;

    public function mount()
    {
        $this->loadData();
    }

    public function loadData()
    {
        $user = auth()->user();
        
        $this->pendingAdmissions = StudentCourse::with(['courseAcademicYear.course'])
            ->where('user_id', $user->id)
            ->where('payment_status', 'Pending')
            ->get();

        $this->pendingRegistrations = StudentExamRegistration::with(['studentCourse.courseAcademicYear.course', 'courseExamDetail.semester'])
            ->whereIn('student_course_id', $this->pendingAdmissions->pluck('id'))
            ->orWhereIn('student_course_id', StudentCourse::where('user_id', $user->id)->pluck('id'))
            ->where('payment_status', 'Pending')
            ->get()
            ->map(function ($registration) {
                $registration->calculated_fee = 1200; 
                return $registration;
            });

        $this->paidReceipts = FeeReceipt::whereHas('registration', function($query) use ($user) {
                $query->whereHas('studentCourse', function($q) use($user) { $q->where('user_id', $user->id); });
            })
            ->orWhereHas('studentCourse', function($query) use ($user) {
                $query->where('user_id', $user->id);
            })
            ->with(['registration.courseExamDetail.semester', 'studentCourse.courseAcademicYear.course'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function initiatePayment($id, $amount, $type = 'exam')
    {
        $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

        $this->amountToPay = $amount;
        if ($type == 'course') {
            $this->courseIdToPay = $id;
            $this->registrationIdToPay = null;
            $description = 'Admission Fee';
        } else {
            $this->registrationIdToPay = $id;
            $this->courseIdToPay = null;
            $description = 'Exam Registration Fee';
        }
        
        $receiptId = 'rcptid_' . Str::random(10);
        
        try {
            $order = $api->order->create([
                'receipt'         => $receiptId,
                'amount'          => $amount * 100, 
                'currency'        => 'INR',
                'payment_capture' => 1
            ]);

            $this->razorpayOrderId = $order['id'];
            
            $this->dispatch('initiate-razorpay', [
                'key' => env('RAZORPAY_KEY'),
                'amount' => $amount * 100,
                'currency' => 'INR',
                'name' => 'Exam Management System',
                'description' => $description,
                'order_id' => $this->razorpayOrderId,
                'prefill' => [
                    'name' => auth()->user()->first_name . ' ' . auth()->user()->last_name,
                    'email' => auth()->user()->email,
                    'contact' => auth()->user()->contact_number ?? '9999999999',
                ],
                'notes' => [
                    'type' => $type,
                    'id' => $id
                ]
            ]);

        } catch (\Exception $e) {
            session()->flash('error', 'Error initiating payment: ' . $e->getMessage());
        }
    }

    #[On('payment-success')]
    public function verifyPayment($paymentId, $orderId, $signature)
    {
        $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));

        try {
            $attributes = [
                'razorpay_order_id'   => $orderId,
                'razorpay_payment_id' => $paymentId,
                'razorpay_signature'  => $signature
            ];

            $api->utility->verifyPaymentSignature($attributes);
            
            if ($this->courseIdToPay) {
                $course = StudentCourse::find($this->courseIdToPay);
                $course->payment_status = 'Paid';
                $course->save();
            } else {
                $registration = StudentExamRegistration::find($this->registrationIdToPay);
                $registration->payment_status = 'Paid';
                $registration->save();
            }

            $financialYear = date('Y') . '-' . date('y', strtotime('+1 year'));
            $maxSerial = FeeReceipt::where('financial_year', $financialYear)->max('serial_no') ?? 0;

            FeeReceipt::create([
                'receipt_no' => 'FY' . date('y') . date('y', strtotime('+1 year')) . '-' . str_pad($maxSerial + 1, 4, '0', STR_PAD_LEFT),
                'student_exam_registration_id' => $this->registrationIdToPay,
                'student_course_id' => $this->courseIdToPay,
                'amount_paid' => $this->amountToPay,
                'payment_mode' => 'Online',
                'transaction_reference' => $paymentId,
                'financial_year' => $financialYear,
                'serial_no' => $maxSerial + 1,
                'payment_date' => now(),
            ]);

            session()->flash('success', 'Payment successful and receipt generated!');
            $this->razorpayOrderId = null;
            $this->registrationIdToPay = null;
            $this->courseIdToPay = null;
            $this->amountToPay = 0;
            
            $this->loadData();

        } catch (\Exception $e) {
            session()->flash('error', 'Payment verification failed: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.student.fees-receipts');
    }
}
