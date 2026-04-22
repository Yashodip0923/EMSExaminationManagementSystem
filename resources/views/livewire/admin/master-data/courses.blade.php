<?php

use App\Models\Course;
use App\Models\Program;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\WithPagination;
use App\Events\SystemDataUpdated;

new #[Layout('layouts.app')] class extends Component
{
    use WithPagination;

    public $search = '';
    public $isOpen = false;
    public $confirmingDeletion = false;

    // Form fields
    public $course_id;
    public $short_name;
    public $name;
    public $program_id = '';
    public $is_active = true;

    // Subject Management
    public $managingSubjects = false;
    public $courseSubjects = [];
    public $selectedCourseId;

    #[On('echo:system-updates,SystemDataUpdated')]
    public function refreshData() {}

    protected function rules()
    {
        return [
            'short_name' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'program_id' => 'required|exists:programs,id',
            'is_active' => 'boolean',
        ];
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function create()
    {
        $this->resetForm();
        $this->isOpen = true;
        $this->dispatch('open-modal', 'add-course');
    }

    public function edit($id)
    {
        $course = Course::findOrFail($id);
        $this->course_id = $id;
        $this->short_name = $course->short_name;
        $this->name = $course->name;
        $this->program_id = $course->program_id;
        $this->is_active = $course->is_active;

        $this->isOpen = true;
        $this->dispatch('open-modal', 'add-course');
    }

    public function manageSubjects($id)
    {
        $this->selectedCourseId = $id;
        $this->loadCourseSubjects();
        $this->managingSubjects = true;
        $this->dispatch('open-modal', 'manage-course-subjects');
    }

    private function loadCourseSubjects()
    {
        // Traversal: Course -> CAY -> Semester -> Vertical -> Subject
        $this->courseSubjects = \App\Models\SemesterVerticalSubject::whereHas('semesterVertical.semester.courseAcademicYear', function($q) {
            $q->where('course_id', $this->selectedCourseId);
        })->with(['subject', 'semesterVertical.semester'])->get()->toArray();
    }

    public function updateSubjectFee($index, $fee)
    {
        $subject = \App\Models\SemesterVerticalSubject::find($this->courseSubjects[$index]['id']);
        if ($subject) {
            $subject->subject_fee = $fee;
            $subject->save();
            $this->loadCourseSubjects();
            session()->flash('subject_message', 'Fee updated for ' . $subject->subject->name);
        }
    }

    public function store()
    {
        $this->validate();

        Course::updateOrCreate(['id' => $this->course_id], [
            'short_name' => $this->short_name,
            'name' => $this->name,
            'program_id' => $this->program_id,
            'is_active' => $this->is_active,
        ]);

        broadcast(new SystemDataUpdated('courses'))->toOthers();
        session()->flash('message', $this->course_id ? 'Course updated successfully.' : 'Course created successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->course_id = $id;
        $this->confirmingDeletion = true;
        $this->dispatch('open-modal', 'confirm-course-deletion');
    }

    public function delete()
    {
        Course::findOrFail($this->course_id)->delete();
        broadcast(new SystemDataUpdated('courses'))->toOthers();
        session()->flash('message', 'Course removed safely.');
        $this->confirmingDeletion = false;
        $this->dispatch('close-modal', 'confirm-course-deletion');
        $this->resetForm();
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->confirmingDeletion = false;
        $this->managingSubjects = false;
        $this->dispatch('close-modal', 'add-course');
        $this->dispatch('close-modal', 'confirm-course-deletion');
        $this->dispatch('close-modal', 'manage-course-subjects');
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['course_id', 'short_name', 'name', 'program_id', 'is_active', 'managingSubjects', 'courseSubjects', 'selectedCourseId']);
    }

    public function with(): array
    {
        return [
            'courses' => Course::with('program')
                ->where(function($q) {
                    $q->where('name', 'ilike', '%' . $this->search . '%')
                      ->orWhere('short_name', 'ilike', '%' . $this->search . '%');
                })
                ->orderBy('short_name', 'asc')
                ->paginate(10),
            'programs' => Program::where('is_active', true)->orderBy('short_name')->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Manage Courses</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="create" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Course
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search Courses..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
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
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Course Code</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Course Title</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Mapped Program</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($courses as $course)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2 py-1 rounded border border-blue-100 uppercase tracking-widest">{{ $course->short_name }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">{{ $course->name }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-xs font-bold text-gray-600 px-2 py-1 bg-gray-100 inline-block border border-gray-200 rounded-lg shadow-sm">
                                        {{ $course->program->short_name ?? 'Unmapped' }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($course->is_active)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span>
                                            Active
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                            Inactive
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 pr-6 text-right space-x-2 whitespace-nowrap">
                                    <button wire:click="manageSubjects('{{ $course->id }}')" class="px-3 py-1.5 bg-gray-100 text-gray-900 hover:bg-gray-900 hover:text-white border border-gray-200 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all shadow-sm group-hover:border-gray-900">
                                        MANAGE
                                    </button>
                                    <button wire:click="edit('{{ $course->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button wire:click="confirmDelete('{{ $course->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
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
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No courses listed.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($courses->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $courses->links() }}
                </div>
            @endif
        </div>

        {{-- Manage Subjects & Fees Modal --}}
        <x-modal name="manage-course-subjects" :show="$managingSubjects" maxWidth="2xl">
            <div class="relative overflow-hidden">
                <div class="h-1.5 bg-gray-900 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-gray-50 rounded-lg text-gray-900 border border-gray-200">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">Subjects & Fee Configuration</h2>
                    </div>
                </div>

                <div class="p-6">
                    @if (session()->has('subject_message'))
                        <div class="bg-green-50 border border-green-200 text-green-700 text-[10px] font-black uppercase tracking-widest p-2 rounded-lg mb-4 flex items-center gap-2">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            {{ session('subject_message') }}
                        </div>
                    @endif

                    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                        <table class="min-w-full divide-y divide-gray-100 text-left">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-[10px] font-black text-gray-400 uppercase tracking-widest">Sem / Subject</th>
                                    <th class="px-4 py-3 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">Fee (INR)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @forelse($courseSubjects as $index => $sub)
                                    <tr>
                                        <td class="px-4 py-4">
                                            <p class="text-[9px] font-black text-blue-600 uppercase italic">Semester {{ $sub['semester_vertical']['semester']['semester_number'] }}</p>
                                            <p class="text-xs font-bold text-gray-900 uppercase mt-0.5">{{ $sub['subject']['name'] }}</p>
                                            <p class="text-[10px] text-gray-400 font-mono mt-0.5 italic">{{ $sub['subject']['short_name'] }}</p>
                                        </td>
                                        <td class="px-4 py-4 text-right">
                                            <div class="flex items-center justify-end gap-2">
                                                <span class="text-xs font-bold text-gray-400">₹</span>
                                                <input 
                                                    type="number" 
                                                    class="w-24 px-2 py-1.5 border border-gray-200 rounded-lg text-xs font-black text-gray-900 bg-gray-50 focus:ring-blue-500 focus:border-blue-500 text-right"
                                                    value="{{ $sub['subject_fee'] }}"
                                                    onblur="@this.updateSubjectFee({{ $index }}, this.value)"
                                                >
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="px-4 py-8 text-center text-[10px] font-bold text-gray-400 uppercase tracking-widest">No subjects mapped to this course</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="p-6 bg-gray-50 border-t border-gray-100 flex justify-end">
                    <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-gray-900 text-white rounded-xl text-xs font-black uppercase tracking-widest hover:bg-gray-800 transition-all shadow-md">
                        Done & Finish
                    </button>
                </div>
            </div>
        </x-modal>

        {{-- Create/Edit Modal --}}
        <x-modal name="add-course" :show="$isOpen" maxWidth="md">
            <div class="relative overflow-hidden">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ $course_id ? 'Edit Course Details' : 'Add New Course' }}
                        </h2>
                    </div>
                </div>

                <form wire:submit="store" class="p-6 space-y-6">
                    <div>
                        <x-input-label for="short_name" value="Course Code (e.g., BTECH-CS)" />
                        <x-text-input wire:model="short_name" id="short_name" type="text" class="mt-1 block w-full bg-gray-50 text-sm font-medium" placeholder="E.g. BTECH-CS" required />
                        <x-input-error :messages="$errors->get('short_name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="name" value="Full Course Title" />
                        <x-text-input wire:model="name" id="name" type="text" class="mt-1 block w-full bg-gray-50 text-sm font-medium" placeholder="E.g. Bachelor of Technology in CS" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="program_id" value="Associated Program" />
                        <select wire:model="program_id" id="program_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                            <option value="">-- Assign a Program --</option>
                            @foreach($programs as $program)
                                <option value="{{ $program->id }}">{{ $program->short_name }} - {{ $program->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('program_id')" class="mt-2" />
                    </div>

                    <div class="flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200 shadow-sm">
                        <input wire:model="is_active" id="is_active" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="is_active" class="ml-2 block text-sm font-bold text-gray-900">
                            Course is active and open for enrollment
                        </label>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md">
                            Save Data
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="confirm-course-deletion" :show="$confirmingDeletion" maxWidth="sm">
            <div class="p-6 flex flex-col h-full">
                <div class="flex flex-col items-center text-center flex-grow">
                    <div class="h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Delete Course Data</h3>
                    <p class="text-sm text-gray-500 font-medium mb-6">Are you sure you want to permanently delete this course? Related history could be affected.</p>
                </div>
                
                <div class="flex justify-center gap-3 w-full mt-auto">
                    <button wire:click="closeModal" class="flex-1 px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        Cancel
                    </button>
                    <button wire:click="delete" class="flex-1 px-4 py-2.5 bg-red-600 text-white rounded-lg text-sm font-bold hover:bg-red-700 transition-colors shadow-md">
                        Delete
                    </button>
                </div>
            </div>
        </x-modal>

    </main>
</div>
