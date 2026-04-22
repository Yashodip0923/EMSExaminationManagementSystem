<?php

use App\Models\StudentExamRegistration;
use App\Models\CourseExamDetail;
use App\Models\StudentCourse;
use App\Models\StudentExamMark;
use App\Models\StudentSubject;
use App\Models\SemesterVerticalSubjectType;
use Illuminate\Support\Str;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    use WithPagination;

    public $search = '';
    public $filter_exam_detail = '';
    public $filter_status = '';
    
    public $courseExamDetails = [];

    // Form fields
    public $isModalOpen = false;
    public $editingId = null;
    public $student_course_id = '';
    public $course_exam_detail_id = '';
    public $payment_status = 'Pending';
    public $approval_status = 'Pending';
    
    public $availableStudentCourses = [];

    public function mount()
    {
        $this->courseExamDetails = CourseExamDetail::with(['exam', 'semester.courseAcademicYear.course'])
            ->where('is_active', true)
            ->get();
            
        $this->availableStudentCourses = StudentCourse::with(['user', 'courseAcademicYear.course'])
            ->where('is_active', true)
            ->get();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedFilterExamDetail()
    {
        $this->resetPage();
    }

    public function updatedFilterStatus()
    {
        $this->resetPage();
    }

    public function openModal()
    {
        $this->resetValidation();
        $this->resetForm();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->editingId = null;
        $this->student_course_id = '';
        $this->course_exam_detail_id = '';
        $this->payment_status = 'Pending';
        $this->approval_status = 'Pending';
    }

    public function save()
    {
        $this->validate([
            'student_course_id' => 'required',
            'course_exam_detail_id' => 'required',
            'payment_status' => 'required|in:Pending,Paid,Failed',
            'approval_status' => 'required|in:Pending,Approved,Rejected',
        ], [
            'student_course_id.required' => 'Please select a student.',
            'course_exam_detail_id.required' => 'Please select an exam cycle.',
        ]);

        if ($this->editingId) {
            $registration = StudentExamRegistration::findOrFail($this->editingId);
            $wasPending = $registration->approval_status !== 'Approved';
            
            $registration->update([
                'student_course_id' => $this->student_course_id,
                'course_exam_detail_id' => $this->course_exam_detail_id,
                'payment_status' => $this->payment_status,
                'approval_status' => $this->approval_status,
                'approved_by' => $this->approval_status === 'Approved' ? auth()->id() : null,
            ]);

            // GENERATE BLANK LEDGER ENTRIES IF APPROVED
            if ($wasPending && $this->approval_status === 'Approved') {
                $this->generateBlankMarksLedger($registration);
            }

            session()->flash('message', 'Registration updated successfully.');
        } else {
            $registration = StudentExamRegistration::create([
                'id' => Str::ulid(),
                'student_course_id' => $this->student_course_id,
                'course_exam_detail_id' => $this->course_exam_detail_id,
                'payment_status' => $this->payment_status,
                'approval_status' => $this->approval_status,
                'is_active' => true,
                'created_by' => auth()->id(),
                'approved_by' => $this->approval_status === 'Approved' ? auth()->id() : null,
            ]);

            // GENERATE BLANK LEDGER ENTRIES IF APPROVED
            if ($this->approval_status === 'Approved') {
                $this->generateBlankMarksLedger($registration);
            }

            session()->flash('message', 'Registration created successfully.');
        }

        $this->closeModal();
    }

    private function generateBlankMarksLedger($registration)
    {
        $enrolledSubjects = StudentSubject::where('student_course_id', $registration->student_course_id)->get();
        
        foreach ($enrolledSubjects as $studentSubject) {
            $subjectTypes = SemesterVerticalSubjectType::where('semester_vertical_subject_id', $studentSubject->semester_vertical_subject_id)->get();
            
            foreach ($subjectTypes as $type) {
                StudentExamMark::firstOrCreate(
                    [
                        'student_exam_registration_id' => $registration->id,
                        'semester_vertical_subject_type_id' => $type->id,
                    ],
                    [
                        'id' => Str::ulid(),
                        'student_subject_id' => $studentSubject->id,
                        'co_marks' => null,
                        'total_obtained_marks' => null,
                        'is_active' => true,
                        'created_by' => auth()->id()
                    ]
                );
            }
        }
    }

    public function edit($id)
    {
        $this->resetValidation();
        $registration = StudentExamRegistration::findOrFail($id);
        $this->editingId = $registration->id;
        $this->student_course_id = $registration->student_course_id;
        $this->course_exam_detail_id = $registration->course_exam_detail_id;
        $this->payment_status = $registration->payment_status;
        $this->approval_status = $registration->approval_status;
        
        $this->isModalOpen = true;
    }

    public function delete($id)
    {
        $reg = StudentExamRegistration::findOrFail($id);
        StudentExamMark::where('student_exam_registration_id', $reg->id)->delete();
        $reg->delete();
        session()->flash('message', 'Registration removed successfully.');
    }

    public function with(): array
    {
        $query = StudentExamRegistration::with([
            'studentCourse.user', 
            'studentCourse.courseAcademicYear.course',
            'courseExamDetail.exam',
            'courseExamDetail.semester.courseAcademicYear.course',
            'approver'
        ]);

        if ($this->search) {
            $query->whereHas('studentCourse.user', function($q) {
                $q->where('first_name', 'ilike', "%{$this->search}%")
                  ->orWhere('last_name', 'ilike', "%{$this->search}%")
                  ->orWhere('enrollment_no', 'ilike', "%{$this->search}%");
            });
        }

        if ($this->filter_exam_detail) {
            $query->where('course_exam_detail_id', $this->filter_exam_detail);
        }

        if ($this->filter_status) {
            $query->where('approval_status', $this->filter_status);
        }

        return [
            'registrations' => $query->orderBy('created_at', 'desc')->paginate(15)
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Exam Registrations</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="openModal" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Registration
            </button>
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
                <div class="flex-1 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by student name or enrollment number..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
                </div>
                
                <div class="w-full md:w-64">
                    <select wire:model.live="filter_exam_detail" class="w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all py-2.5">
                        <option value="">All Exams</option>
                        @foreach($courseExamDetails as $examDetail)
                            <option value="{{ $examDetail->id }}">{{ optional(optional(optional($examDetail->semester)->courseAcademicYear)->course)->name }} - {{ optional($examDetail->exam)->name }}</option>
                        @endforeach
                    </select>
                </div>
                
                <div class="w-full md:w-48">
                    <select wire:model.live="filter_status" class="w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all py-2.5">
                        <option value="">All Statuses</option>
                        <option value="Pending">Pending</option>
                        <option value="Approved">Approved</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Main Table View --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Student Information</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Exam Name</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Payment</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($registrations as $reg)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">
                                        {{ optional(optional($reg->studentCourse)->user)->first_name }} {{ optional(optional($reg->studentCourse)->user)->last_name }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 font-medium mt-0.5">
                                        {{ optional($reg->studentCourse)->enrollment_no }}
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-700 leading-tight">
                                        {{ optional(optional(optional(optional($reg->courseExamDetail)->semester)->courseAcademicYear)->course)->name }}
                                    </div>
                                    <div class="text-xs text-gray-500 font-medium mt-0.5">
                                        {{ optional(optional($reg->courseExamDetail)->exam)->name }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($reg->payment_status === 'Paid')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">
                                            Paid
                                        </span>
                                    @elseif($reg->payment_status === 'Pending')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-800">
                                            Pending
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">
                                            Failed
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($reg->approval_status === 'Approved')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700">
                                            Approved
                                        </span>
                                    @elseif($reg->approval_status === 'Pending')
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-gray-100 text-gray-600">
                                            Pending
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">
                                            Rejected
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 pr-6 text-right space-x-2 whitespace-nowrap">
                                    <button wire:click="edit('{{ $reg->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button onclick="confirm('Are you sure you want to delete this registration?') || event.stopImmediatePropagation()" wire:click="delete('{{ $reg->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No exam registrations found.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($registrations->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $registrations->links() }}
                </div>
            @endif
        </div>

        {{-- Create/Edit Modal --}}
        <x-modal name="manage-registration" :show="$isModalOpen" maxWidth="lg">
            <div class="relative overflow-hidden">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ $editingId ? 'Edit Registration' : 'New Registration' }}
                        </h2>
                    </div>
                </div>

                <form wire:submit="save" class="p-6 space-y-6 bg-white">
                    <div>
                        <x-input-label for="student_course_id" value="Select Student" />
                        <select wire:model="student_course_id" id="student_course_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" {{ $editingId ? 'disabled' : '' }}>
                            <option value="">-- Choose Student --</option>
                            @foreach($availableStudentCourses as $sc)
                                <option value="{{ $sc->id }}">{{ optional($sc->user)->first_name }} {{ optional($sc->user)->last_name }} ({{ $sc->enrollment_no }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('student_course_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="course_exam_detail_id" value="Select Exam" />
                        <select wire:model="course_exam_detail_id" id="course_exam_detail_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" {{ $editingId ? 'disabled' : '' }}>
                            <option value="">-- Choose Exam --</option>
                            @foreach($courseExamDetails as $exam)
                                <option value="{{ $exam->id }}">{{ optional(optional(optional($exam->semester)->courseAcademicYear)->course)->name }} - {{ optional($exam->exam)->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('course_exam_detail_id')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="payment_status" value="Payment Status" />
                            <select wire:model="payment_status" id="payment_status" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm">
                                <option value="Pending">Pending</option>
                                <option value="Paid">Paid</option>
                                <option value="Failed">Failed</option>
                            </select>
                            <x-input-error :messages="$errors->get('payment_status')" class="mt-2" />
                        </div>
                        
                        <div>
                            <x-input-label for="approval_status" value="Approval Status" />
                            <select wire:model="approval_status" id="approval_status" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm">
                                <option value="Pending">Pending</option>
                                <option value="Approved">Approved</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                            <x-input-error :messages="$errors->get('approval_status')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-6 border-t border-gray-100">
                        <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md">
                            Save Changes
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>
    </main>
</div>
