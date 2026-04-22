<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\FeeReceipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReceiptController extends Controller
{
    public function download($id)
    {
        $receipt = FeeReceipt::with([
            'registration.studentCourse.courseAcademicYear.course',
            'registration.courseExamDetail.semester',
            'studentCourse.courseAcademicYear.course',
            'studentCourse.user'
        ])->findOrFail($id);

        $data = [
            'receipt' => $receipt,
            'student' => $receipt->registration ? $receipt->registration->studentCourse->user : $receipt->studentCourse->user,
            'course' => $receipt->registration ? $receipt->registration->studentCourse->courseAcademicYear->course : $receipt->studentCourse->courseAcademicYear->course,
            'type' => $receipt->registration ? 'Examination Fee' : 'Admission Fee',
            'detail' => $receipt->registration ? $receipt->registration->courseExamDetail->semester->name : 'FY 2026-27'
        ];

        $pdf = Pdf::loadView('pdf.receipt', $data);
        
        return $pdf->download('receipt-' . $receipt->receipt_no . '.pdf');
    }
}
