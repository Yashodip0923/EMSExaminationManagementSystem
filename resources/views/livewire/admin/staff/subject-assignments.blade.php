<?php

use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Semester;
use App\Models\SemesterVerticalSubjectType;
use App\Models\TeacherSubjectAssignment;
use App\Models\User;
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

    public $selected_academic_year_id = '';
    public $selected_course_id = '';
    public $selected_semester_id = '';
    
    public $teacher_id = '';
    public $assignment_id;
    public $isFormOpen = false;
    public $semester_vertical_subject_type_id = '';

    public function mount()
    {
        if (!auth()->user()->hasPermissionTo('manage-marks-entry')) {
            abort(403);
        }

        $activeAY = AcademicYear::where('is_active', true)->orderBy('start_date', 'desc')->first();
        if ($activeAY) {
            $this->selected_academic_year_id = $activeAY->id;
        }
    }

    public function updatedSelectedCourseId()
    {
        $this->selected_semester_id = '';
        $this->semester_vertical_subject_type_id = '';
        $this->resetPage();
    }

    public function updatedSelectedSemesterId()
    {
        $this->semester_vertical_subject_type_id = '';
        $this->resetPage();
    }

    public function create()
    {
        $this->resetForm();
        $this->isFormOpen = true;
    }

    public function resetForm()
    {
        $this->teacher_id = '';
        $this->semester_vertical_subject_type_id = '';
        $this->assignment_id = null;
    }

    public function save()
    {
        $this->validate([
            'teacher_id' => 'required|exists:users,id',
            'semester_vertical_subject_type_id' => 'required',
        ]);

        TeacherSubjectAssignment::updateOrCreate(
            ['id' => $this->assignment_id],
            [
                'teacher_id' => $this->teacher_id,
                'semester_vertical_subject_type_id' => $this->semester_vertical_subject_type_id,
                'is_active' => true,
                'assigned_by' => auth()->id(),
            ]
        );

        session()->flash('message', $this->assignment_id ? 'Subject assignment updated.' : 'New subject assignment created.');
        $this->isFormOpen = false;
        $this->resetForm();
    }

    public function edit($id)
    {
        $assignment = TeacherSubjectAssignment::findOrFail($id);
        $this->assignment_id = $assignment->id;
        $this->teacher_id = $assignment->teacher_id;
        $this->semester_vertical_subject_type_id = $assignment->semester_vertical_subject_type_id;
        
        $link = $assignment->subjectTypeLink;
        $subj = $link->semesterVerticalSubject;
        $sem = $subj->semesterVertical->semester;
        
        $this->selected_course_id = $sem->course_id;
        $this->selected_semester_id = $sem->id;
        
        $this->isFormOpen = true;
    }

    public function toggleStatus($id)
    {
        $assignment = TeacherSubjectAssignment::findOrFail($id);
        $assignment->update(['is_active' => !$assignment->is_active]);
        
        $status = $assignment->is_active ? 'Active' : 'Inactive';
        session()->flash('message', "Assignment logic is now {$status}.");
    }

    public function delete($id)
    {
        TeacherSubjectAssignment::findOrFail($id)->delete();
        session()->flash('message', 'Assignment removed successfully.');
    }

    public function with(): array
    {
        return [
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
            'courses' => Course::where('is_active', true)->orderBy('name')->get(),
            'semesters' => $this->selected_course_id 
                ? Semester::where('course_id', $this->selected_course_id)->orderBy('semester_number')->get()
                : [],
            'subjectTypeLinks' => $this->selected_semester_id
                ? SemesterVerticalSubjectType::with(['semesterVerticalSubject.subject', 'subjectType'])
                    ->whereHas('semesterVerticalSubject.semesterVertical', function($q) {
                        $q->where('semester_id', $this->selected_semester_id);
                    })->get()
                : [],
            'teachers' => User::whereHas('roles', function($q) {
                $q->where('name', 'Teacher');
            })->orderBy('first_name')->orderBy('last_name')->get(),
            'assignments' => TeacherSubjectAssignment::with(['teacher', 'subjectTypeLink.semesterVerticalSubject.subject', 'subjectTypeLink.subjectType'])
                ->when($this->selected_academic_year_id, function($q) {
                    $q->whereHas('subjectTypeLink.semesterVerticalSubject.semesterVertical.semester', function($sq) {
                        $sq->whereHas('courseAcademicYear', function($ssq) {
                            $ssq->where('academic_year_id', $this->selected_academic_year_id);
                        });
                    });
                })
                ->when($this->selected_course_id, function($q) {
                    $q->whereHas('subjectTypeLink.semesterVerticalSubject.semesterVertical.semester', function($sq) {
                        $sq->where('course_id', $this->selected_course_id);
                    });
                })
                ->paginate(15),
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
                <p class="text-white font-bold text-sm leading-none">Assign Subjects to Teachers</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="create" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Assign New Subject
            </button>
        </div>
    </header>

    <main class="p-5 space-y-5">
        
        @if (session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        {{-- Filters Bar --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1.5">Select Academic Year</label>
                    <select wire:model.live="selected_academic_year_id" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium transition-all">
                        <option value="">-- All Academic Years --</option>
                        @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-500 mb-1.5">Select Course</label>
                    <select wire:model.live="selected_course_id" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium transition-all">
                        <option value="">-- All Courses --</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Assignments Table Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <h3 class="text-sm font-bold text-gray-900 uppercase">Current Assignments</h3>
                <span class="text-xs font-bold text-gray-500 bg-gray-200 px-2 py-1 rounded-md">{{ $assignments->total() }} Assignments Found</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-white border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Teacher</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Subject</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($assignments as $item)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center font-bold text-sm flex-shrink-0">
                                            {{ strtoupper(substr($item->teacher->first_name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-gray-900 leading-none">{{ $item->teacher->first_name }} {{ $item->teacher->last_name }}</div>
                                            <div class="text-xs text-gray-500 mt-1">{{ $item->teacher->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-800 leading-tight">
                                        {{ $item->subjectTypeLink->semesterVerticalSubject->subject->name }}
                                    </div>
                                    <div class="flex flex-wrap items-center mt-1.5 gap-2">
                                        <span class="text-xs bg-gray-100 text-gray-600 px-2 py-0.5 rounded-md font-medium border border-gray-200">
                                            Semester {{ $item->subjectTypeLink->semesterVerticalSubject->semesterVertical->semester->semester_number }}
                                        </span>
                                        <span class="text-xs bg-blue-50 text-blue-700 px-2 py-0.5 rounded-md font-medium border border-blue-200">
                                            {{ $item->subjectTypeLink->subjectType->name }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <button wire:click="toggleStatus('{{ $item->id }}')" 
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold transition-all {{ $item->is_active ? 'bg-green-100 text-green-700 hover:bg-green-200' : 'bg-red-100 text-red-700 hover:bg-red-200' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $item->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                                        {{ $item->is_active ? 'Active' : 'Inactive' }}
                                    </button>
                                </td>
                                <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                    <button wire:click="edit('{{ $item->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all">
                                        Edit
                                    </button>
                                    <button wire:click="delete('{{ $item->id }}')" wire:confirm="Are you sure you want to remove this assignment?" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all">
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-20 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No assignments found.</p>
                                        <p class="text-xs text-gray-400 mt-1">Click "Assign New Subject" to begin.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-gray-100 bg-gray-50">
                {{ $assignments->links() }}
            </div>
        </div>

        {{-- Assignment Modal --}}
        <x-modal name="assignment-modal" :show="$isFormOpen" maxWidth="xl">
            <div class="relative overflow-hidden">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900 leading-none">
                                {{ $assignment_id ? 'Edit Assignment' : 'Assign New Subject' }}
                            </h2>
                        </div>
                    </div>
                    <button wire:click="$set('isFormOpen', false)" class="text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="p-6 space-y-6">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1.5">Select Teacher <span class="text-red-500">*</span></label>
                        <select wire:model="teacher_id" class="w-full border-gray-200 rounded-lg bg-gray-50 py-3 font-medium text-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="">-- Choose Teacher --</option>
                            @foreach($teachers as $teacher)
                                <option value="{{ $teacher->id }}">{{ $teacher->first_name }} {{ $teacher->last_name }} ({{ $teacher->email }})</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('teacher_id')" class="mt-2" />
                    </div>

                    <div class="p-5 bg-gray-50 border border-gray-200 rounded-xl space-y-4">
                        <h3 class="text-sm font-bold text-gray-800">Subject Details</h3>
                        
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-1.5">Course</label>
                            <select wire:model.live="selected_course_id" class="w-full border-gray-200 rounded-lg bg-white py-2.5 text-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Choose Course --</option>
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}">{{ $course->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        @if($selected_course_id)
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-1.5">Semester</label>
                            <select wire:model.live="selected_semester_id" class="w-full border-gray-200 rounded-lg bg-white py-2.5 text-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Choose Semester --</option>
                                @foreach($semesters as $sem)
                                    <option value="{{ $sem->id }}">Semester {{ $sem->semester_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        @endif

                        @if($selected_semester_id)
                        <div>
                            <label class="block text-xs font-bold text-gray-500 mb-1.5">Subject Component <span class="text-red-500">*</span></label>
                            <select wire:model="semester_vertical_subject_type_id" class="w-full border-gray-200 rounded-lg bg-white py-2.5 text-sm focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Select Subject Component --</option>
                                @foreach($subjectTypeLinks as $link)
                                    <option value="{{ $link->id }}">
                                        {{ $link->semesterVerticalSubject->subject->name }} [{{ $link->subjectType->name }}]
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('semester_vertical_subject_type_id')" class="mt-2" />
                        </div>
                        @endif
                    </div>
                </div>

                <div class="pt-5 pb-6 px-6 border-t border-gray-100 flex justify-end gap-3 bg-gray-50">
                    <button wire:click="$set('isFormOpen', false)" class="px-6 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        Cancel
                    </button>
                    <button wire:click="save" class="px-6 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md">
                        Save Assignment
                    </button>
                </div>
            </div>
        </x-modal>

    </main>
</div>
