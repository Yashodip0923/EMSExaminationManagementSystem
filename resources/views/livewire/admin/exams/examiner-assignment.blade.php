<?php

use App\Models\ExamTimetable;
use App\Models\ExamExaminerAssignment;
use App\Models\User;
use App\Models\CourseExamDetail;
use Illuminate\Support\Str;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    use WithPagination;

    public $search = '';
    public $filter_course_exam = '';
    public $courseExamDetails = [];

    // Form fields
    public $isModalOpen = false;
    public $isConfirmDeleteOpen = false;
    public $editingId = null;
    
    public $exam_timetable_id = '';
    public $examiner_id = '';
    public $assessment_type = 'Grading';
    public $is_active = true;

    public $timetables = [];
    public $examiners = [];

    protected function rules()
    {
        return [
            'exam_timetable_id' => 'required|exists:exam_timetables,id',
            'examiner_id' => 'required|exists:users,id',
            'assessment_type' => 'required|string|in:Grading,Re-evaluation,Re-verification,Photocopy-Review',
            'is_active' => 'boolean',
        ];
    }

    public function mount()
    {
        $this->courseExamDetails = CourseExamDetail::with(['exam', 'semester.courseAcademicYear.course'])
            ->where('is_active', true)->get();
            
        $this->examiners = User::whereHas('roles', function($q) {
            $q->whereIn('name', ['Examinar', 'Teacher', 'HOD']); 
        })->where('is_active', true)->orderBy('first_name')->get();
    }

    public function updatedFilterCourseExam($value)
    {
        $this->resetPage();
        $this->loadTimetables($value);
    }

    public function updatedSearch() { $this->resetPage(); }

    private function loadTimetables($courseExamDetailId)
    {
        if ($courseExamDetailId) {
            $this->timetables = ExamTimetable::with(['subjectTypeLink.subject', 'subjectTypeLink.subjectType'])
                ->where('course_exam_detail_id', $courseExamDetailId)
                ->where('is_active', true)->get();
        } else {
            $this->timetables = [];
        }
    }

    public function openModal()
    {
        $this->resetValidation();
        $this->resetForm();
        $this->loadTimetables($this->filter_course_exam);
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
        $this->exam_timetable_id = '';
        $this->examiner_id = '';
        $this->assessment_type = 'Grading';
        $this->is_active = true;
    }

    public function save()
    {
        $this->validate();

        if (!$this->editingId) {
            $exists = ExamExaminerAssignment::where('exam_timetable_id', $this->exam_timetable_id)
                ->where('examiner_id', $this->examiner_id)
                ->where('assessment_type', $this->assessment_type)
                ->exists();
                
            if ($exists) {
                session()->flash('error', 'Examiner already scheduled for this task.');
                return;
            }
        }

        if ($this->editingId) {
            $assignment = ExamExaminerAssignment::findOrFail($this->editingId);
            $assignment->update([
                'exam_timetable_id' => $this->exam_timetable_id,
                'examiner_id' => $this->examiner_id,
                'assessment_type' => $this->assessment_type,
                'is_active' => $this->is_active,
            ]);
            session()->flash('message', 'Assignment modified.');
        } else {
            ExamExaminerAssignment::create([
                'id' => Str::ulid(),
                'exam_timetable_id' => $this->exam_timetable_id,
                'examiner_id' => $this->examiner_id,
                'assessment_type' => $this->assessment_type,
                'is_active' => $this->is_active,
                'assigned_by' => auth()->id(),
            ]);
            session()->flash('message', 'Assignment completed.');
        }

        $this->closeModal();
    }

    public function edit($id)
    {
        $this->resetValidation();
        $assignment = ExamExaminerAssignment::with('examTimetable')->findOrFail($id);
        
        $this->filter_course_exam = $assignment->examTimetable->course_exam_detail_id;
        $this->loadTimetables($this->filter_course_exam);

        $this->editingId = $id;
        $this->exam_timetable_id = $assignment->exam_timetable_id;
        $this->examiner_id = $assignment->examiner_id;
        $this->assessment_type = $assignment->assessment_type;
        $this->is_active = $assignment->is_active;

        $this->isModalOpen = true;
    }

    public function confirmDelete($id)
    {
        $this->editingId = $id;
        $this->isConfirmDeleteOpen = true;
    }

    public function delete()
    {
        $assignment = ExamExaminerAssignment::findOrFail($this->editingId);
        $assignment->delete();

        $this->isConfirmDeleteOpen = false;
        $this->editingId = null;
        session()->flash('message', 'Assignment removed.');
    }

    public function with(): array
    {
        return [
            'assignments' => ExamExaminerAssignment::with([
                    'examTimetable.subjectTypeLink.subject',
                    'examTimetable.courseExamDetail.exam',
                    'examTimetable.courseExamDetail.semester.courseAcademicYear.course',
                    'examiner',
                    'assigner'
                ])
                ->when($this->search, function ($query) {
                    $query->whereHas('examiner', function($q) {
                        $q->where('first_name', 'ilike', '%' . $this->search . '%')
                          ->orWhere('last_name', 'ilike', '%' . $this->search . '%');
                    });
                })
                ->when($this->filter_course_exam, function ($query) {
                    $query->whereHas('examTimetable', function($q) {
                        $q->where('course_exam_detail_id', $this->filter_course_exam);
                    });
                })
                ->orderBy('created_at', 'desc')
                ->paginate(15)
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Examiner Assignments</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="openModal" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Assign Staff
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

        @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                {{ session('error') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-red-400 hover:text-red-700 ml-4">✕</button>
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search team member..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
                </div>
                
                <div class="w-full md:w-1/3">
                    <select wire:model.live="filter_course_exam" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium text-gray-700 transition-all">
                        <option value="">All Exams</option>
                        @foreach($courseExamDetails as $ce)
                            <option value="{{ $ce->id }}">
                                {{ optional(optional(optional($ce->semester)->courseAcademicYear)->course)->name }} ({{ optional($ce->exam)->title ?? optional($ce->exam)->month.' '.optional($ce->exam)->year }})
                            </option>
                        @endforeach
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
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Staff Details</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Exam Subject Target</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Task Profile</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Manage</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($assignments as $assignment)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 rounded-lg bg-indigo-50 text-indigo-700 flex items-center justify-center font-bold text-xs border border-indigo-100 shadow-sm transition-transform group-hover:scale-105">
                                            {{ substr($assignment->examiner->first_name, 0, 1) }}{{ substr($assignment->examiner->last_name ?? '', 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-gray-900 leading-tight">
                                                {{ $assignment->examiner->first_name }} {{ $assignment->examiner->last_name }}
                                            </div>
                                            <div class="text-[11px] text-gray-500 font-medium mt-0.5">
                                                {{ $assignment->examiner->email }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">
                                        {{ optional(optional($assignment->examTimetable->subjectTypeLink)->subject)->name ?? 'Undefined' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 font-medium mt-1">
                                        <span class="bg-gray-100 px-1.5 py-0.5 rounded text-gray-600 font-bold border border-gray-200">
                                            {{ optional(optional(optional(optional($assignment->examTimetable)->courseExamDetail)->semester)->courseAcademicYear)->course->code ?? 'N/A' }}
                                        </span>
                                        <span class="mx-1">•</span>
                                        {{ \Carbon\Carbon::parse($assignment->examTimetable->exam_date)->format('M d') }} @ {{ \Carbon\Carbon::parse($assignment->examTimetable->exam_time)->format('h:i A') }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @php
                                        $colors = [
                                            'Grading' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                            'Re-evaluation' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'Re-verification' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
                                            'Photocopy-Review' => 'bg-fuchsia-100 text-fuchsia-800 border-fuchsia-200',
                                        ];
                                        $c = $colors[$assignment->assessment_type] ?? 'bg-gray-100 text-gray-800 border-gray-200';
                                    @endphp
                                    <span class="px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider rounded-md border shadow-sm {{ $c }}">
                                        {{ $assignment->assessment_type }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 pr-6 text-right space-x-2 whitespace-nowrap">
                                    <button wire:click="edit('{{ $assignment->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button onclick="confirm('Are you sure you want to drop this assignment?') || event.stopImmediatePropagation()" wire:click="confirmDelete('{{ $assignment->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Drop
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No examiner assignments match your filters.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($assignments->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $assignments->links() }}
                </div>
            @endif
        </div>

        {{-- Create/Edit Modal --}}
        <x-modal name="add-assignment" :show="$isModalOpen" maxWidth="lg">
            <div class="relative overflow-hidden bg-white max-h-[90vh] flex flex-col">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ $editingId ? 'Modify Staff Record' : 'Assign Staff Routine' }}
                        </h2>
                    </div>
                </div>

                <div class="overflow-y-auto flex-1 custom-scrollbar">
                    <form wire:submit="save" class="p-6 space-y-6 shrink-0">
                        
                        <div>
                            <x-input-label for="filter_course_exam" value="Target Course & Exam Window" />
                            <select wire:model.live="filter_course_exam" id="filter_course_exam" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" {{ $editingId ? 'disabled' : '' }}>
                                <option value="">-- Start Typing Course Name --</option>
                                @foreach($courseExamDetails as $ce)
                                    <option value="{{ $ce->id }}">
                                        {{ optional(optional(optional($ce->semester)->courseAcademicYear)->course)->name }} ({{ optional($ce->exam)->title ?? optional($ce->exam)->month.' '.optional($ce->exam)->year }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if($filter_course_exam)
                            <div>
                                <x-input-label for="exam_timetable_id" value="Timetable Exam Slot" />
                                <select wire:model="exam_timetable_id" id="exam_timetable_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm">
                                    <option value="">-- Choose Subject Hook --</option>
                                    @foreach($timetables as $slot)
                                        <option value="{{ $slot->id }}">
                                            {{ optional(optional($slot->subjectTypeLink)->subject)->name }} 
                                            ({{ \Carbon\Carbon::parse($slot->exam_date)->format('M d') }} @ {{ \Carbon\Carbon::parse($slot->exam_time)->format('h:i A') }})
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('exam_timetable_id')" class="mt-2" />
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <x-input-label for="examiner_id" value="Staff Member" />
                                    <select wire:model="examiner_id" id="examiner_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm">
                                        <option value="">-- Teacher Name --</option>
                                        @foreach($examiners as $ex)
                                            <option value="{{ $ex->id }}">{{ $ex->first_name }} {{ $ex->last_name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('examiner_id')" class="mt-2" />
                                </div>
                                
                                <div>
                                    <x-input-label for="assessment_type" value="Activity Target" />
                                    <select wire:model="assessment_type" id="assessment_type" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-bold text-gray-700 bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm">
                                        <option value="Grading">Primary Grading</option>
                                        <option value="Re-evaluation">Re-evaluations</option>
                                        <option value="Re-verification">Re-verifications</option>
                                        <option value="Photocopy-Review">Photocopy Process</option>
                                    </select>
                                    <x-input-error :messages="$errors->get('assessment_type')" class="mt-2" />
                                </div>
                            </div>
                        @else
                            <div class="bg-blue-50 border border-blue-100 rounded-lg p-5 text-center text-sm font-bold text-blue-700 h-32 flex items-center justify-center">
                                Select an Exam Window above first!
                            </div>
                        @endif

                        <div class="flex justify-end gap-3 pt-6 shrink-0 mt-6 border-t border-gray-100">
                            <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                                Abort
                            </button>
                            <button type="submit" @if(!$filter_course_exam) disabled @endif class="px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md disabled:bg-gray-300 disabled:cursor-not-allowed">
                                Embed Role
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </x-modal>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="confirm-delete" :show="$isConfirmDeleteOpen" maxWidth="sm">
            <div class="p-6 text-center">
                <div class="h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Clear Activity?</h3>
                <p class="text-sm text-gray-500 font-medium mb-6">Are you sure? Revoking this removes their access pipeline.</p>
                
                <div class="flex justify-center gap-3 w-full">
                    <button wire:click="$set('isConfirmDeleteOpen', false)" class="flex-1 px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        Keep Node
                    </button>
                    <button wire:click="delete" class="flex-1 px-4 py-2.5 bg-red-600 text-white rounded-lg text-sm font-bold hover:bg-red-700 transition-colors shadow-md">
                        Drop Instantly
                    </button>
                </div>
            </div>
        </x-modal>

    </main>
</div>
