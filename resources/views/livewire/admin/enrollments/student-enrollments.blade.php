<?php

use App\Models\StudentCourse;
use App\Models\User;
use App\Models\Role;
use App\Models\CourseAcademicYear;
use App\Models\Semester;
use App\Models\StudentSubject;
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
    public $isModalOpen = false;
    public $isConfirmDeleteOpen = false;

    // Form fields
    public $editingId = null;
    public $user_id = '';
    public $course_academic_year_id = '';
    public $enrollment_no = '';
    public $admission_date = '';
    public $selected_subjects = []; // Array of semester_vertical_subject_id

    // Dependent Dropdowns & Data
    public $students = [];
    public $courseAcademicYears = [];
    public $availableSemesters = [];

    public function mount()
    {
        $this->loadSetupData();
    }

    private function loadSetupData()
    {
        $studentRole = Role::where('name', 'Student')->first();
        if ($studentRole) {
            $this->students = User::whereHas('roles', fn($q) => $q->where('role_id', $studentRole->id))
                ->where('is_active', true)
                ->get();
        }

        $this->courseAcademicYears = CourseAcademicYear::with(['course', 'academicYear'])
            ->where('is_active', true)
            ->get();
    }

    public function updatedCourseAcademicYearId($value)
    {
        $this->availableSemesters = [];
        $this->selected_subjects = [];

        if ($value) {
            $this->availableSemesters = Semester::with([
                    'semesterVerticals.semesterVerticalSubjects.subject',
                    'semesterVerticals.vertical'
                ])
                ->where('course_academic_year_id', $value)
                ->where('is_active', true)
                ->get();
        }
    }

    public function openModal()
    {
        $this->resetValidation();
        $this->resetForm();
        $this->loadSetupData();
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->isConfirmDeleteOpen = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->editingId = null;
        $this->user_id = '';
        $this->course_academic_year_id = '';
        $this->enrollment_no = '';
        $this->admission_date = date('Y-m-d');
        $this->selected_subjects = [];
        $this->availableSemesters = [];
    }

    public function save()
    {
        $this->validate([
            'user_id' => 'required',
            'course_academic_year_id' => 'required',
            'enrollment_no' => 'required|unique:student_courses,enrollment_no,' . $this->editingId,
            'admission_date' => 'required|date',
            'selected_subjects' => 'required|array|min:1',
        ]);

        if ($this->editingId) {
            $enrollment = StudentCourse::findOrFail($this->editingId);
            $enrollment->update([
                'user_id' => $this->user_id,
                'course_academic_year_id' => $this->course_academic_year_id,
                'enrollment_no' => $this->enrollment_no,
                'admission_date' => $this->admission_date,
            ]);

            // Sync subjects
            StudentSubject::where('student_course_id', $enrollment->id)->delete();
            foreach ($this->selected_subjects as $subjectId) {
                StudentSubject::create([
                    'id' => Str::ulid(),
                    'student_course_id' => $enrollment->id,
                    'semester_vertical_subject_id' => $subjectId,
                    'is_active' => true,
                    'created_by' => auth()->id()
                ]);
            }
            session()->flash('message', 'Enrollment Record Refreshed successfully.');
        } else {
            $enrollment = StudentCourse::create([
                'id' => Str::ulid(),
                'user_id' => $this->user_id,
                'course_academic_year_id' => $this->course_academic_year_id,
                'enrollment_no' => $this->enrollment_no,
                'admission_date' => $this->admission_date,
                'is_active' => true,
                'created_by' => auth()->id()
            ]);

            foreach ($this->selected_subjects as $subjectId) {
                StudentSubject::create([
                    'id' => Str::ulid(),
                    'student_course_id' => $enrollment->id,
                    'semester_vertical_subject_id' => $subjectId,
                    'is_active' => true,
                    'created_by' => auth()->id()
                ]);
            }
            session()->flash('message', 'Student formally registered to program.');
        }

        $this->closeModal();
    }

    public function edit($id)
    {
        $this->resetValidation();
        $this->loadSetupData();
        
        $enrollment = StudentCourse::with('studentSubjects')->findOrFail($id);
        $this->editingId = $enrollment->id;
        $this->user_id = $enrollment->user_id;
        $this->course_academic_year_id = $enrollment->course_academic_year_id;
        $this->enrollment_no = $enrollment->enrollment_no;
        $this->admission_date = $enrollment->admission_date;

        $this->updatedCourseAcademicYearId($this->course_academic_year_id);

        $this->selected_subjects = $enrollment->studentSubjects->pluck('semester_vertical_subject_id')->toArray();

        $this->isModalOpen = true;
    }

    public function confirmDelete($id)
    {
        $this->editingId = $id;
        $this->isConfirmDeleteOpen = true;
    }

    public function delete()
    {
        $enrollment = StudentCourse::findOrFail($this->editingId);
        $enrollment->studentSubjects()->delete();
        $enrollment->delete();

        $this->closeModal();
        session()->flash('message', 'Student unassigned safely.');
    }

    public function with(): array
    {
        return [
            'enrollments' => StudentCourse::with(['user', 'courseAcademicYear.course', 'courseAcademicYear.academicYear'])
                ->when($this->search, function ($query) {
                    $query->where('enrollment_no', 'ilike', "%{$this->search}%")
                          ->orWhereHas('user', function($q) {
                              $q->where('first_name', 'ilike', "%{$this->search}%")
                                ->orWhere('last_name', 'ilike', "%{$this->search}%");
                          });
                })
                ->orderBy('created_at', 'desc')
                ->paginate(10)
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Register Enrollments</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="openModal" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Sign Up New Student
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search Registries by ID or Username..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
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
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Registration Number</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Assigned Batch</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Enrollment Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Management</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($enrollments as $enrollment)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <div class="flex items-center gap-3 text-sm font-bold text-gray-900 leading-tight">
                                        <div class="h-8 w-8 bg-blue-100 flex items-center justify-center rounded-full text-blue-700 shadow-inner">
                                            {{ substr($enrollment->user->first_name, 0, 1) }}
                                        </div>
                                        <div>
                                            {{ $enrollment->user->first_name }} {{ $enrollment->user->last_name }}
                                            <div class="text-[10px] text-gray-400 font-medium uppercase">{{ $enrollment->user->email }}</div>    
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-blue-800 bg-blue-50/50 rounded inline-block px-2 py-0.5 border border-blue-100 shadow-sm">
                                        {{ $enrollment->enrollment_no }}
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-medium text-gray-700">{{ optional(optional($enrollment->courseAcademicYear)->course)->name ?? 'No Match' }}</div>
                                    <div class="text-[10px] text-gray-500 font-bold uppercase tracking-wider bg-gray-100 mt-1 inline-block px-2 py-0.5 rounded shadow-sm">{{ optional(optional($enrollment->courseAcademicYear)->academicYear)->title ?? 'N/A' }}</div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($enrollment->is_active)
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
                                    <button wire:click="edit('{{ $enrollment->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button wire:click="confirmDelete('{{ $enrollment->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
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
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No students are currently registered here.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($enrollments->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $enrollments->links() }}
                </div>
            @endif
        </div>

        {{-- Create/Edit Modal --}}
        <x-modal name="add-enrollment" :show="$isModalOpen" maxWidth="4xl">
            <div class="relative overflow-hidden bg-white max-h-[90vh] flex flex-col">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ $editingId ? 'Modify Record' : 'Enroll Scholar' }}
                        </h2>
                    </div>
                </div>

                <div class="overflow-y-auto flex-1 custom-scrollbar">
                    <form wire:submit="save" class="p-6 space-y-6 shrink-0">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="col-span-1 md:col-span-2">
                                <x-input-label for="user_id" value="Identity Match (Locate User Profile)" />
                                <select wire:model="user_id" id="user_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                                    <option value="">-- Start Typing User Name --</option>
                                    @foreach($students as $student)
                                        <option value="{{ $student->id }}">{{ $student->first_name }} {{ $student->last_name }} <{{ $student->email }}></option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                            </div>

                            <div class="col-span-1 md:col-span-2">
                                <x-input-label for="course_academic_year_id" value="Adhere to Course Batch Timeline" />
                                <select wire:model.live="course_academic_year_id" id="course_academic_year_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-blue-50/50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                                    <option value="">-- Map Available Timelines --</option>
                                    @foreach($courseAcademicYears as $cay)
                                        <option value="{{ $cay->id }}">
                                            {{ optional($cay->course)->name }} >>> {{ optional($cay->academicYear)->title }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('course_academic_year_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="enrollment_no" value="Provide Registration No" />
                                <x-text-input wire:model="enrollment_no" id="enrollment_no" type="text" class="mt-1 block w-full bg-white text-sm font-medium" placeholder="PRN..." required />
                                <x-input-error :messages="$errors->get('enrollment_no')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="admission_date" value="Onboarding Date" />
                                <x-text-input wire:model="admission_date" id="admission_date" type="date" class="mt-1 block w-full bg-white text-sm font-medium" required />
                                <x-input-error :messages="$errors->get('admission_date')" class="mt-2" />
                            </div>
                        </div>

                        {{-- Subject Select --}}
                        @if($course_academic_year_id)
                            <div class="p-5 rounded-lg border border-blue-200 bg-blue-50 shadow-inner mt-4">
                                <h3 class="text-xs font-bold uppercase text-blue-800 tracking-wider mb-4 border-b border-blue-100 pb-2">Subjects Assigned In Program Pipeline</h3>
                                
                                @if(count($availableSemesters) > 0)
                                    <div class="space-y-6">
                                        @foreach($availableSemesters as $semester)
                                            <div class="bg-white rounded-md border border-gray-200 p-4 shadow-sm">
                                                <div class="text-[10px] font-bold uppercase text-gray-500 mb-3 bg-gray-50 px-2 py-1 rounded-full whitespace-nowrap inline-flex">
                                                   Timeline Segment {{ $semester->semester_number }}
                                                </div>

                                                <div class="space-y-4">
                                                    @foreach($semester->semesterVerticals as $vertical)
                                                        <div>
                                                            <div class="text-[10px] uppercase font-bold text-gray-400 mb-2 border-l-2 border-gray-300 pl-2">Segment {{ optional($vertical->vertical)->name }}</div>
                                                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                                                                @foreach($vertical->semesterVerticalSubjects as $subject)
                                                                    <label class="flex items-center gap-3 p-2 bg-gray-50 border border-gray-100 hover:border-blue-300 hover:bg-blue-50 rounded cursor-pointer transition-colors group">
                                                                        <input type="checkbox" wire:model="selected_subjects" value="{{ $subject->id }}" class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded">
                                                                        <div class="flex flex-col">
                                                                            <span class="text-xs font-bold text-gray-900 group-hover:text-blue-900 leading-tight">{{ optional($subject->subject)->name }}</span>
                                                                            <span class="text-[9px] text-gray-500 font-bold uppercase">{{ $subject->subject_code }}</span>
                                                                        </div>
                                                                    </label>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                    @error('selected_subjects') <span class="text-red-500 text-xs mt-3 block font-bold p-2 bg-red-50 rounded">{{ $message }}</span> @enderror
                                @else
                                    <div class="text-sm font-medium text-red-600 py-4 px-3 bg-red-50 rounded shadow-sm flex gap-2">
                                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        No subjects found for this structure mapping. Link curriculum via course builder panel.
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="mt-4 p-4 rounded-lg border border-dashed border-gray-300 bg-gray-50 text-center">
                                <p class="text-xs font-medium text-gray-500">Pick a timeline structure above to reveal available assignment topics.</p>
                            </div>
                        @endif

                        <div class="flex justify-end gap-3 pt-6 shrink-0 mt-6 border-t border-gray-100">
                            <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                                Abort Registry
                            </button>
                            <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md">
                                Finalize Binding
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </x-modal>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="confirm-enrollment-deletion" :show="$isConfirmDeleteOpen" maxWidth="sm">
            <div class="p-6">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Nullify Admission Data</h3>
                    <p class="text-sm text-gray-500 font-medium mb-6">Are you sure you want to completely strike off this student registration sequence?</p>
                </div>
                
                <div class="flex justify-center gap-3 w-full">
                    <button wire:click="closeModal" class="flex-1 px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        Keep Registration
                    </button>
                    <button wire:click="delete" class="flex-1 px-4 py-2.5 bg-red-600 text-white rounded-lg text-sm font-bold hover:bg-red-700 transition-colors shadow-md">
                        Drop Entity
                    </button>
                </div>
            </div>
        </x-modal>

    </main>
</div>
