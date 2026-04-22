<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use App\Livewire\Student\FeesReceipts;

Route::view('/', 'welcome');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified.all'])->name('dashboard');

Route::middleware(['auth', 'verified.all'])->prefix('admin')->name('admin.')->group(function () {
    // Examination Module
    Route::prefix('exams')->name('exams.')->middleware('context.permission:exam.manage-exam-events')->group(function () {
        Volt::route('/events', 'admin.exams.exam-events')->name('events');
        Volt::route('/scheduling', 'admin.exams.exam-scheduling')->name('scheduling');
        Volt::route('/scheduling/{courseExamDetail}/timetable', 'admin.exams.timetable-manager')->name('timetable');
        Volt::route('/examiner-assignment', 'admin.exams.examiner-assignment')->name('examiner-assignment');
        Volt::route('/form-approvals', 'admin.exams.form-approvals')->name('form-approvals');
        Volt::route('/mark-validations', 'admin.exams.mark-validations')->name('mark-validations');
        Volt::route('/declare-results', 'admin.exams.declare-results')->name('declare-results');
        Volt::route('/question-paper-vault', 'admin.exams.question-paper-vault')->name('question-paper-vault');
    });

    // Master Data Routes
    Route::prefix('master-data')->name('master-data.')->middleware('context.permission:system.manage-master-data')->group(function () {
        Volt::route('/academic-years', 'admin.master-data.academic-years')->name('academic-years');
        // ... all other master data routes
        Volt::route('/course-subjects', 'admin.master-data.course-subjects')->name('course-subjects');
        Volt::route('/financial-years', 'admin.master-data.financial-years')->name('financial-years');
        Volt::route('/streams', 'admin.master-data.streams')->name('streams');
        Volt::route('/levels', 'admin.master-data.levels')->name('levels');
        Volt::route('/departments', 'admin.master-data.departments')->name('departments');
        Volt::route('/programs', 'admin.master-data.programs')->name('programs');
        Volt::route('/program-outcomes', 'admin.master-data.program-outcomes')->name('program-outcomes');
        Volt::route('/courses', 'admin.master-data.courses')->name('courses');
        Volt::route('/semesters', 'admin.master-data.semesters')->name('semesters');
        Volt::route('/subject-verticals', 'admin.master-data.subject-verticals')->name('subject-verticals');
        Volt::route('/subject-types', 'admin.master-data.subject-types')->name('subject-types');
        Volt::route('/subjects', 'admin.master-data.subjects')->name('subjects');
        Volt::route('/subject-cos', 'admin.master-data.subject-cos')->name('subject-cos');
        Volt::route('/document-types', 'admin.master-data.document-types')->name('document-types');
        Volt::route('/countries', 'admin.master-data.countries')->name('countries');
        Volt::route('/states', 'admin.master-data.states')->name('states');
        Volt::route('/districts', 'admin.master-data.districts')->name('districts');
        Volt::route('/castes', 'admin.master-data.castes')->name('castes');
        Volt::route('/sub-castes', 'admin.master-data.sub-castes')->name('sub-castes');
        Volt::route('/grade-systems', 'admin.master-data.grade-systems')->name('grade-systems');
        Volt::route('/grades', 'admin.master-data.grades')->name('grades');
        Volt::route('/exam-types', 'admin.master-data.exam-types')->name('exam-types');
    });

    // Staff Management Routes
    Route::prefix('staff')->name('staff.')->middleware('context.permission:staff.manage-marks-sessions')->group(function () {
        Volt::route('/mfa-verify/{return_to?}', 'staff.mfa-verify')
            ->name('mfa-verify')
            ->where('return_to', '.*')
            ->withoutMiddleware([\App\Http\Middleware\SecureMarksEntry::class]);

        Volt::route('/department-staff', 'admin.staff.department-staff')->name('department-staff');
        Volt::route('/subject-assignments', 'admin.staff.subject-assignments')->name('subject-assignments');
        Volt::route('/authorized-machines', 'admin.staff.authorized-machines')->name('authorized-machines');
        Volt::route('/principal-history', 'admin.staff.principal-history')->name('principal-history');
        Volt::route('/marks-entry-sessions', 'admin.staff.marks-entry-sessions')->name('marks-entry-sessions')->middleware('secure.marks');
        Volt::route('/teaching-requests', 'admin.staff.teaching-requests')->name('teaching-requests');
        Volt::route('/marks-entry-terminal', 'admin.staff.marks-entry-terminal')->name('marks-entry-terminal')->middleware('secure.marks');
        Volt::route('/marks-approval', 'admin.staff.marks-approval')->name('marks-approval')->middleware('secure.marks');
        Volt::route('/question-paper-uploader', 'teacher.question-paper-uploader')->name('question-paper-uploader');
        Volt::route('/principal-console', 'admin.staff.principal-console')->name('principal-console');
    });
    
    // Accounts & Fee Management
    Route::prefix('accounts')->name('accounts.')->middleware('context.permission:enrollment.manage')->group(function () {
        Volt::route('/fee-collection', 'admin.accounts.fee-collection')->name('fee-collection');
        Volt::route('/reports', 'admin.accounts.reports')->name('reports');
    });

    // Super Admin Controls
    Route::prefix('settings')->name('settings.')->middleware('context.permission:system.manage-master-data')->group(function () {
        Volt::route('/global-controls', 'admin.settings.global-controls')->name('global-controls');
    });

    // User Management (RBAC) Routes
    Route::prefix('users')->name('users.')->middleware('context.permission:system.manage-users')->group(function () {
        Volt::route('/roles', 'admin.users.roles')->name('roles');
        Volt::route('/manage', 'admin.users.users-manager')->name('manage');
        Volt::route('/permissions', 'admin.users.permissions')->name('permissions');
        Volt::route('/role-permissions', 'admin.users.role-permissions')->name('role-permissions');
        Volt::route('/documents', 'admin.users.document-verification')->name('documents');
    });

    // Support & Helpline Routes
    Route::prefix('support')->name('support.')->middleware('context.permission:staff.view-all-staff')->group(function () {
        Volt::route('/tickets', 'admin.support.tickets')->name('tickets');
        Volt::route('/ticket-view/{ticketId}', 'admin.support.ticket-view')->name('ticket-view');
    });

    // Enrollments
    Route::prefix('enrollments')->name('enrollments.')->middleware('context.permission:enrollment.manage')->group(function () {
        Volt::route('/student-enrollments', 'admin.enrollments.student-enrollments')->name('student-enrollments');
        Volt::route('/education-verification', 'admin.enrollments.education-verification')->name('education-verification');
        Volt::route('/exam-registrations', 'admin.enrollments.exam-registrations')->name('exam-registrations');
    });
});

// Profile routes (served by the profile.blade.php view + Livewire components)
Route::middleware(['auth', 'verified.all'])->group(function () {
    Route::view('/profile', 'profile')->name('profile.edit');
    Volt::route('/personal', 'personal-details')->name('personal');
    
    // Student Portal Routes
    Route::prefix('student')->name('student.')->middleware('context.permission:enrollment.view-own')->group(function () {
        Volt::route('/educations', 'student.educations')->name('educations');
        Volt::route('/course-selection', 'student.course-enrollment')->name('course-selection');
        Volt::route('/exam-form', 'student.exam-form')->name('exam-form');
        Route::get('/fees-receipts', FeesReceipts::class)->name('fees-receipts');
        Volt::route('/hall-ticket', 'student.hall-ticket')->name('hall-ticket');
        Volt::route('/results-atkt', 'student.results-atkt')->name('results-atkt');
        Volt::route('/practice-arena', 'student.practice-arena')->name('practice-arena');
        Volt::route('/re-evaluations', 'student.re-evaluations')->name('re-evaluations');
        Volt::route('/my-tickets', 'student.my-tickets')->name('my-tickets');
        Volt::route('/teaching-request', 'student.teaching-request')->name('teaching-request');
        
        // Receipt PDF Route - Corrected name within 'student.' group
        Route::get('/receipt/{id}/pdf', [\App\Http\Controllers\Student\ReceiptController::class, 'download'])->name('receipt.pdf');
    });
});


require __DIR__.'/auth.php';
