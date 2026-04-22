<?php

use App\Models\Exam;
use App\Models\CourseExamDetail;
use App\Models\Semester;
use App\Models\GradeSystem;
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
    public $selected_exam_id = '';
    public $isOpen = false;
    public $confirmingDeletion = false;

    // Form fields
    public $schedule_id;
    public $semester_id = '';
    public $grade_system_id = '';
    public $date_of_commencement;
    public $date_of_result;
    public $is_active = true;

    protected function rules()
    {
        return [
            'selected_exam_id' => 'required|exists:exams,id',
            'semester_id' => 'required|exists:semesters,id',
            'grade_system_id' => 'nullable|exists:grade_systems,id',
            'date_of_commencement' => 'nullable|date',
            'date_of_result' => 'nullable|date|after_or_equal:date_of_commencement',
            'is_active' => 'boolean',
        ];
    }

    public function mount()
    {
        $latestExam = Exam::where('is_active', true)->orderBy('year', 'desc')->orderBy('created_at', 'desc')->first();
        if ($latestExam) {
            $this->selected_exam_id = $latestExam->id;
        }
    }

    public function updatedSelectedExamId()
    {
        $this->resetPage();
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function create()
    {
        if (!$this->selected_exam_id) {
            session()->flash('error', 'Select an Exam Event first.');
            return;
        }
        $this->resetForm();
        $this->isOpen = true;
    }

    public function edit($id)
    {
        $this->resetValidation();
        $schedule = CourseExamDetail::findOrFail($id);
        $this->schedule_id = $id;
        $this->semester_id = $schedule->semester_id;
        $this->grade_system_id = $schedule->grade_system_id;
        $this->date_of_commencement = $schedule->date_of_commencement;
        $this->date_of_result = $schedule->date_of_result;
        $this->is_active = $schedule->is_active;

        $this->isOpen = true;
    }

    public function store()
    {
        $this->validate();

        CourseExamDetail::updateOrCreate(['id' => $this->schedule_id], [
            'exam_id' => $this->selected_exam_id,
            'semester_id' => $this->semester_id,
            'grade_system_id' => $this->grade_system_id ?: null,
            'date_of_commencement' => $this->date_of_commencement,
            'date_of_result' => $this->date_of_result,
            'is_active' => $this->is_active,
            'created_by' => auth()->id(),
        ]);

        session()->flash('message', $this->schedule_id ? 'Schedule updated.' : 'Course added to schedule.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->schedule_id = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        CourseExamDetail::findOrFail($this->schedule_id)->delete();
        session()->flash('message', 'Course removed from schedule.');
        $this->confirmingDeletion = false;
        $this->resetForm();
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->confirmingDeletion = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['schedule_id', 'semester_id', 'grade_system_id', 'date_of_commencement', 'date_of_result', 'is_active']);
    }

    public function with(): array
    {
        return [
            'schedules' => CourseExamDetail::with(['semester.courseAcademicYear.course', 'gradeSystem'])
                ->where('exam_id', $this->selected_exam_id)
                ->when($this->search, function($q) {
                    $q->whereHas('semester.courseAcademicYear.course', function($cq) {
                        $cq->where('name', 'ilike', '%' . $this->search . '%')
                           ->orWhere('code', 'ilike', '%' . $this->search . '%');
                    });
                })
                ->orderBy('semester_id')
                ->paginate(15),
            'exams' => Exam::with('examType')->orderBy('year', 'desc')->get(),
            'semesters' => Semester::with('courseAcademicYear.course')->where('is_active', true)->orderBy('course_academic_year_id')->orderBy('semester_number')->get(),
            'gradeSystems' => GradeSystem::orderBy('name')->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Exam Scheduling</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @if($selected_exam_id)
                <button wire:click="create" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    Add Course Schedule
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
                <div class="w-full md:w-1/3">
                    <select wire:model.live="selected_exam_id" class="w-full border-gray-200 rounded-lg text-sm bg-blue-50/50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-bold text-blue-900 transition-all">
                        <option value="">-- Select Active Exam --</option>
                        @foreach($exams as $exam)
                            <option value="{{ $exam->id }}">[{{ $exam->examType->name }}] {{ $exam->month }} {{ $exam->year }}</option>
                        @endforeach
                    </select>
                </div>
                @if($selected_exam_id)
                <div class="flex-1 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search tied courses..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
                </div>
                @endif
            </div>
        </div>

        @if($selected_exam_id)
        {{-- Main Table View --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Course Link</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Dates Set</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Metrics</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Commands</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($schedules as $schedule)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">
                                        {{ optional(optional($schedule->semester)->courseAcademicYear->course)->name ?? 'Deleted Course Data' }}
                                    </div>
                                    <div class="text-xs text-gray-500 font-bold mt-1 uppercase tracking-widest bg-gray-100 inline-block px-2 py-0.5 rounded shadow-sm">
                                        Term {{ optional($schedule->semester)->semester_number }} 
                                        <span class="text-gray-300 mx-1">|</span> 
                                        {{ optional(optional($schedule->semester)->courseAcademicYear->course)->code }}
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-col gap-1 text-sm font-medium text-gray-700">
                                        <div class="flex items-center gap-2">
                                            <span class="w-12 text-gray-400 font-bold text-[10px] uppercase">Start:</span>
                                            <span>{{ $schedule->date_of_commencement ? \Carbon\Carbon::parse($schedule->date_of_commencement)->format('M d, Y') : 'TBD' }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="w-12 text-gray-400 font-bold text-[10px] uppercase">Result:</span>
                                            <span class="font-bold text-indigo-700">{{ $schedule->date_of_result ? \Carbon\Carbon::parse($schedule->date_of_result)->format('M d, Y') : 'TBD' }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="px-2.5 py-1 bg-gray-50 text-gray-700 text-xs font-bold border border-gray-200 rounded-md">
                                        {{ optional($schedule->gradeSystem)->name ?? 'System Default' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($schedule->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700 border-b border-green-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700 border-b border-red-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 pr-6 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('admin.exams.timetable', $schedule->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-green-50 hover:bg-green-600 text-green-700 hover:text-white border border-green-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Timetable Map
                                    </a>
                                    <button wire:click="edit('{{ $schedule->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button wire:click="confirmDelete('{{ $schedule->id }}')" class="px-3 py-1.5 bg-white border border-red-200 text-red-600 hover:bg-red-50 transition-all rounded-lg text-sm font-bold shadow-sm">
                                        Drop
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No courses tagged to this exam yet.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($schedules->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $schedules->links() }}
                </div>
            @endif
        </div>
        @else
            <div class="bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl p-16 text-center flex flex-col items-center">
                <svg class="w-16 h-16 text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <h3 class="text-lg font-bold text-gray-400">Awaiting Exam Selection</h3>
                <p class="text-sm text-gray-400 mt-2 font-medium">Use the dropdown to target an exam event and modify its attached schedules.</p>
            </div>
        @endif

        {{-- Create/Edit Modal --}}
        <x-modal name="add-schedule" :show="$isOpen" maxWidth="2xl">
            <div class="relative overflow-hidden bg-white max-h-[90vh] flex flex-col">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ $schedule_id ? 'Tweak Record' : 'Attach Course Group' }}
                        </h2>
                    </div>
                </div>

                <div class="overflow-y-auto flex-1 custom-scrollbar">
                    <form wire:submit="store" class="p-6 space-y-6 shrink-0">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="col-span-1 md:col-span-2">
                                <x-input-label for="semester_id" value="Course Linkage" />
                                <select wire:model="semester_id" id="semester_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                                    <option value="">-- Start Typing Course Name --</option>
                                    @foreach($semesters as $sem)
                                        <option value="{{ $sem->id }}">{{ optional(optional($sem->courseAcademicYear)->course)->name }} (Term {{ $sem->semester_number }})</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('semester_id')" class="mt-2" />
                            </div>

                            <div class="col-span-1 md:col-span-2">
                                <x-input-label for="grade_system_id" value="Calculation Matrix Override" />
                                <select wire:model="grade_system_id" id="grade_system_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm">
                                    <option value="">-- Apply Default Institution Matrix --</option>
                                    @foreach($gradeSystems as $gs)
                                        <option value="{{ $gs->id }}">{{ $gs->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('grade_system_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="date_of_commencement" value="Start Date" />
                                <x-text-input wire:model="date_of_commencement" id="date_of_commencement" type="date" class="mt-1 block w-full bg-white text-sm font-medium" />
                                <x-input-error :messages="$errors->get('date_of_commencement')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="date_of_result" value="Publish Target" />
                                <x-text-input wire:model="date_of_result" id="date_of_result" type="date" class="mt-1 block w-full bg-white text-sm font-medium" />
                                <x-input-error :messages="$errors->get('date_of_result')" class="mt-2" />
                            </div>
                        </div>

                        <div class="flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200 shadow-sm">
                            <input wire:model="is_active" id="is_active_schedule" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                            <label for="is_active_schedule" class="ml-2 block text-sm font-bold text-gray-900">
                                Deploy to student view immediately
                            </label>
                        </div>

                        <div class="flex justify-end gap-3 pt-6 shrink-0 mt-6 border-t border-gray-100">
                            <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                                Abort
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md">
                                Append Node
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </x-modal>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="confirm-schedule-deletion" :show="$confirmingDeletion" maxWidth="sm">
            <div class="p-6">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Unlink Association</h3>
                    <p class="text-sm text-gray-500 font-medium mb-6">Are you sure you want to drop this component? Inner routines will lose their parent hook.</p>
                </div>
                
                <div class="flex justify-center gap-3 w-full">
                    <button wire:click="closeModal" class="flex-1 px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        Keep Link
                    </button>
                    <button wire:click="delete" class="flex-1 px-4 py-2.5 bg-red-600 text-white rounded-lg text-sm font-bold hover:bg-red-700 transition-colors shadow-md">
                        Drop Instantly
                    </button>
                </div>
            </div>
        </x-modal>

    </main>
</div>
