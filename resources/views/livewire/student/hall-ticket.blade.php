<?php

use Livewire\Volt\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Layout;
use App\Models\StudentExamRegistration;
use App\Models\StudentCourse;

new #[Layout('layouts.app')] class extends Component
{
    public $registration;
    public $studentCourse;

    public function mount()
    {
        $this->loadHallTicket();
    }

    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        $this->loadHallTicket();
    }

    public function loadHallTicket()
    {
        $user = auth()->user();
        
        // Find the student's active course
        $this->studentCourse = StudentCourse::where('user_id', $user->id)
            ->with(['courseAcademicYear.course'])
            ->first();

        if ($this->studentCourse) {
            // Find the latest Approved and Paid exam registration
            $this->registration = StudentExamRegistration::where('student_course_id', $this->studentCourse->id)
                ->where('approval_status', 'Approved')
                ->where('payment_status', 'Paid')
                ->with([
                    'courseExamDetail.semester',
                    'courseExamDetail.timetables.subjectTypeLink.semesterVerticalSubject.subject',
                    'courseExamDetail.timetables.subjectTypeLink.subjectType'
                ])
                ->latest()
                ->first();
        }
    }
}; ?>

<div class="min-h-screen bg-gray-100 pb-20">
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z"></path></svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Hall Ticket</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Your official entry pass for examinations</p>
            </div>
        </div>
    </header>

    <main class="p-5 max-w-5xl mx-auto space-y-5">
        
        @if($registration)
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative">
            <div class="h-1 bg-blue-600"></div> 
            
            <div class="p-6 md:p-8 space-y-8">
                {{-- Ticket Top Header --}}
                <div class="flex flex-col md:flex-row items-center md:items-start justify-between gap-6 border-b border-gray-100 pb-8">
                    <div class="flex flex-col md:flex-row items-center gap-6">
                        <div class="h-28 w-28 bg-gray-900 rounded-2xl flex flex-col items-center justify-center text-white shadow-lg rotate-2">
                            <span class="text-3xl font-black">{{ substr(auth()->user()->first_name, 0, 1) }}</span>
                            <p class="text-[8px] font-bold uppercase tracking-widest mt-1 opacity-50">Verified</p>
                        </div>
                        
                        <div class="text-center md:text-left">
                            <p class="text-[10px] font-bold text-blue-600 uppercase tracking-widest leading-none mb-2">Admission Ticket</p>
                            <h2 class="text-2xl font-black text-gray-900 tracking-tight uppercase">
                                {{ $registration->courseExamDetail->exam->name ?? 'SUMMER SESSION 2026' }}
                            </h2>
                            <p class="text-sm font-bold text-gray-400 mt-1 uppercase">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</p>
                        </div>
                    </div>

                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100 text-center md:text-right min-w-[160px]">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-2">Seat Number</p>
                        <p class="text-xl font-black text-gray-900 font-mono">{{ $registration->id ? substr($registration->id, -8) : 'S2600123' }}</p>
                    </div>
                </div>

                {{-- Information Grid --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div class="space-y-1">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Degree Program</p>
                        <p class="text-sm font-bold text-gray-900 uppercase">{{ $studentCourse->courseAcademicYear->course->name ?? 'N/A' }}</p>
                    </div>
                    <div class="space-y-1 border-l border-gray-100 pl-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Semester</p>
                        <p class="text-sm font-bold text-gray-900 uppercase text-blue-600">{{ $registration->courseExamDetail->semester->name ?? 'N/A' }}</p>
                    </div>
                    <div class="space-y-1 border-l border-gray-100 pl-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Center Code</p>
                        <p class="text-sm font-bold text-gray-900 uppercase">THN-401</p>
                    </div>
                    <div class="space-y-1 border-l border-gray-100 pl-4">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Exam Center</p>
                        <p class="text-sm font-bold text-gray-900 uppercase">Main Campus Hall A</p>
                    </div>
                </div>

                {{-- Subject List Section --}}
                <div class="space-y-4">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none flex items-center gap-2">
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        Examination Timetable
                    </p>
                    
                    <div class="overflow-hidden border border-gray-100 rounded-xl shadow-sm">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 border-b border-gray-100">
                                <tr>
                                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Date & Time</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Code</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Subject Name</th>
                                    <th class="px-6 py-4 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Type</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @forelse($registration->courseExamDetail->timetables as $slot)
                                    <tr class="hover:bg-blue-50/20 transition-colors">
                                        <td class="px-6 py-4">
                                            <p class="text-sm font-bold text-gray-900">{{ \Carbon\Carbon::parse($slot->exam_date)->format('d-M-Y') }}</p>
                                            <p class="text-[10px] text-blue-600 font-bold font-mono mt-0.5">{{ $slot->exam_time }}</p>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="bg-gray-100 text-gray-500 px-2 py-0.5 rounded text-[10px] font-black font-mono">{{ $slot->subjectTypeLink->semesterVerticalSubject->subject_code ?? '---' }}</span>
                                        </td>
                                        <td class="px-6 py-4">
                                            <p class="text-sm font-bold text-gray-700 uppercase">{{ $slot->subjectTypeLink->semesterVerticalSubject->subject->name ?? 'N/A' }}</p>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">{{ $slot->subjectTypeLink->subjectType->name ?? 'THEORY' }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-10 text-center text-gray-400 italic">No timetable slots found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Action Area --}}
                <div class="pt-8 border-t border-gray-100 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 bg-green-50 rounded-full flex items-center justify-center text-green-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                        <div>
                            <p class="text-sm font-bold text-gray-900">Form Verified & Approved</p>
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">Record Status: Active Hall Ticket</p>
                        </div>
                    </div>

                    <button class="bg-gray-900 hover:bg-gray-800 text-white font-bold py-3 px-10 rounded-xl shadow-lg transition-all transform active:scale-95 flex items-center gap-3">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                        Print Hall Ticket
                    </button>
                </div>
            </div>
        </div>

        <div class="bg-blue-50/50 border border-blue-100 rounded-xl p-5 flex items-start gap-4">
            <svg class="h-5 w-5 text-blue-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            <div>
                <p class="text-xs font-bold text-blue-900 uppercase tracking-wide">Important Instruction</p>
                <p class="text-xs text-blue-700 font-medium mt-1">Please check the dates and times carefully. Report any discrepancy to the exam cell immediately. Carry a physical copy for entry.</p>
            </div>
        </div>
        @else
        <div class="bg-white rounded-xl border border-gray-200 p-12 text-center space-y-4">
            <div class="h-16 w-16 bg-gray-50 rounded-full flex items-center justify-center text-gray-300 mx-auto">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
            </div>
            <div>
                <h3 class="text-lg font-bold text-gray-900">Hall Ticket Not Available</h3>
                <p class="text-sm text-gray-500 mt-1 max-w-sm mx-auto">Hall tickets are only generated for approved examination forms with successful fee payments. Please check your application status.</p>
            </div>
            <a href="{{ route('student.fees-receipts') }}" wire:navigate class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-8 rounded-lg text-xs shadow-md transition-all">
                Check Payment Status
            </a>
        </div>
        @endif
    </main>
</div>
