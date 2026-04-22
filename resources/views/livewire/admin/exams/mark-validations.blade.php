<?php

use App\Models\CourseExamDetail;
use App\Models\StudentExamMark;
use App\Models\SemesterVerticalSubjectType;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    public $courseExamDetails = [];
    public $subjects = [];
    
    public $filter_course_exam = '';
    public $filter_subject = '';
    
    public $marksList = [];
    
    public $isConfirmModalOpen = false;

    public function mount()
    {
        $this->courseExamDetails = CourseExamDetail::with(['exam', 'semester.courseAcademicYear.course'])
            ->where('is_active', true)->get();
    }

    public function updatedFilterCourseExam($value)
    {
        $this->filter_subject = '';
        $this->marksList = [];
        
        if ($value) {
            $timetables = \App\Models\ExamTimetable::where('course_exam_detail_id', $value)
                ->where('is_active', true)
                ->pluck('semester_vertical_subject_type_id');
                
            $this->subjects = SemesterVerticalSubjectType::with(['subject', 'subjectType'])
                ->whereIn('id', $timetables)
                ->get();
        } else {
            $this->subjects = [];
        }
    }

    public function updatedFilterSubject()
    {
        $this->loadMarks();
    }

    public function loadMarks()
    {
        if (!$this->filter_course_exam || !$this->filter_subject) {
            $this->marksList = [];
            return;
        }

        $this->marksList = StudentExamMark::with(['registration.studentCourse.user', 'studentSubject'])
            ->whereHas('registration', function($q) {
                $q->where('course_exam_detail_id', $this->filter_course_exam)
                  ->where('approval_status', 'Approved'); 
            })
            ->where('semester_vertical_subject_type_id', $this->filter_subject)
            ->get();
    }

    public function toggleValidation($markId)
    {
        $mark = StudentExamMark::findOrFail($markId);
        $mark->update([
            'is_validated' => !$mark->is_validated,
            'updated_by' => auth()->id()
        ]);
        
        $this->loadMarks();
    }
    
    public function openConfirmModal()
    {
        if (count($this->marksList) === 0) return;
        $this->isConfirmModalOpen = true;
    }

    public function validateAll()
    {
        foreach ($this->marksList as $mark) {
            if (!$mark->is_validated) {
                $mark->update([
                    'is_validated' => true,
                    'updated_by' => auth()->id()
                ]);
            }
        }
        
        $this->isConfirmModalOpen = false;
        $this->loadMarks();
        session()->flash('message', 'All entered marks have been locked.');
    }
    
    public function with(): array
    {
        return [];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Validate Marks</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @if(count($marksList) > 0)
                <button wire:click="openConfirmModal" class="flex items-center gap-2 px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Lock All Displayed Marks
                </button>
            @endif
        </div>
    </header>

    <main class="p-5 space-y-5">
        
        @if (session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        {{-- Filters Bar --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex flex-col md:flex-row gap-4">
                <div class="w-full md:w-1/2">
                    <select wire:model.live="filter_course_exam" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium text-gray-700 transition-all">
                        <option value="">-- Start by Choosing an Exam --</option>
                        @foreach($courseExamDetails as $ce)
                            <option value="{{ $ce->id }}">
                                {{ optional(optional(optional($ce->semester)->courseAcademicYear)->course)->name }} ({{ optional($ce->exam)->title ?? optional($ce->exam)->month.' '.optional($ce->exam)->year }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="w-full md:w-1/2">
                    <select wire:model.live="filter_subject" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium text-gray-700 transition-all" {{ count($subjects) === 0 ? 'disabled' : '' }}>
                        <option value="">-- Choose Subject to Validate --</option>
                        @foreach($subjects as $sub)
                            <option value="{{ $sub->id }}">{{ optional($sub->subject)->name }} ({{ optional($sub->subjectType)->name }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @if(!$filter_course_exam || !$filter_subject)
            <div class="bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl p-16 text-center flex flex-col items-center">
                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                </svg>
                <h3 class="text-lg font-bold text-gray-400">Wait for Selection</h3>
                <p class="text-sm text-gray-400 mt-2 font-medium">Please choose an exam and subject from the list above.</p>
            </div>
        @else
            {{-- Main Table View --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-blue-600"></div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Student ID</th>
                                <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Student Profile</th>
                                <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Entered Mark</th>
                                <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Security State</th>
                                <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Manage</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($marksList as $mark)
                                <tr class="hover:bg-blue-50/30 transition-colors group">
                                    <td class="px-5 py-4 pl-6 text-sm font-bold font-mono text-gray-900 border-r border-gray-50/50">
                                        {{ optional($mark->registration->studentCourse)->enrollment_no ?? 'Missing Data' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="text-sm font-bold text-gray-900 leading-tight">
                                            {{ optional(optional($mark->registration->studentCourse)->user)->first_name }} {{ optional(optional($mark->registration->studentCourse)->user)->last_name }}
                                        </div>
                                        <div class="text-[11px] text-gray-500 font-medium mt-0.5">
                                            {{ optional(optional($mark->registration->studentCourse)->user)->email }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        @if($mark->total_obtained_marks !== null)
                                            <span class="text-lg font-black text-blue-700 bg-blue-50 px-3 py-1 rounded inline-block shadow-inner border border-blue-100">{{ $mark->total_obtained_marks }}</span>
                                        @else
                                            <span class="text-[10px] font-bold text-gray-500 uppercase bg-gray-100 px-2 py-1 rounded border border-gray-200">Waiting</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        @if($mark->is_validated)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 border-b border-green-200">
                                                Locked
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-700 border-b border-yellow-200">
                                                Open
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 pr-6 text-right space-x-2 whitespace-nowrap">
                                        @if($mark->total_obtained_marks !== null)
                                            @if(!$mark->is_validated)
                                                <button wire:click="toggleValidation('{{ $mark->id }}')" class="px-3 py-1.5 bg-green-50 hover:bg-green-600 text-green-700 hover:text-white border border-green-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                                    Lock Entry
                                                </button>
                                            @else
                                                <button wire:click="toggleValidation('{{ $mark->id }}')" class="px-3 py-1.5 bg-white hover:bg-gray-50 border border-gray-200 rounded-lg text-sm font-bold text-gray-700 transition-all shadow-sm">
                                                    Unlock
                                                </button>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-16 text-center">
                                        <div class="flex flex-col items-center">
                                            <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                                <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                </svg>
                                            </div>
                                            <p class="text-sm font-bold text-gray-400">No marks entered for this subject slot yet.</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        {{-- Bulk Lock Modal --}}
        <x-modal name="confirm-lock" :show="$isConfirmModalOpen" maxWidth="sm">
            <div class="p-6">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-green-100 rounded-full flex items-center justify-center mb-4 border border-green-200">
                        <svg class="h-8 w-8 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Lock Entire Batch?</h3>
                    <p class="text-sm text-gray-500 font-medium mb-6">Are you sure you want to lock all the displayed scores? Teachers will immediately lose the rights to change them.</p>
                </div>
                
                <div class="flex justify-center gap-3 w-full">
                    <button wire:click="$set('isConfirmModalOpen', false)" class="flex-1 px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        Go Back
                    </button>
                    <button wire:click="validateAll" class="flex-1 px-4 py-2.5 bg-green-600 text-white rounded-lg text-sm font-bold hover:bg-green-700 transition-colors shadow-md">
                        Lock Batch
                    </button>
                </div>
            </div>
        </x-modal>

    </main>
</div>
