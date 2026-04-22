<?php

use App\Models\Subject;
use App\Models\Program;
use App\Models\Course;
use App\Models\Semester;
use App\Models\SubjectVertical;
use App\Models\SubjectType;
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
    public $isOpen = false;
    public $confirmingDeletion = false;

    // Filter fields to make adding subjects easier
    public $selected_program_id = '';
    public $coursesForSelectedProgram = [];

    // Form fields
    public $subject_id;
    public $course_id = '';
    public $semester_id = '';
    public $subject_vertical_id = '';
    public $subject_type_id = '';
    
    public $name;
    public $code;
    public $short_name;
    
    // Grading Config
    public $is_credit = true;
    public $credits;
    public $max_marks;
    public $min_marks;
    public $internal_max_marks = 0;
    public $internal_min_marks = 0;
    public $external_max_marks = 0;
    public $external_min_marks = 0;
    
    // Feature Flags
    public $has_co_wise_marks = false;
    public $is_exam_form_applicable = true;
    public $is_active = true;

    protected function rules()
    {
        return [
            'course_id' => 'required|exists:courses,id',
            'semester_id' => 'required|exists:semesters,id',
            'subject_vertical_id' => 'required|exists:subject_verticals,id',
            'subject_type_id' => 'required|exists:subject_types,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:100|unique:subjects,code,' . $this->subject_id,
            'short_name' => 'nullable|string|max:100',
            'is_credit' => 'boolean',
            'credits' => 'required|numeric|min:0',
            'max_marks' => 'required|numeric|min:0',
            'min_marks' => 'required|numeric|min:0',
            'internal_max_marks' => 'required|numeric|min:0',
            'internal_min_marks' => 'required|numeric|min:0',
            'external_max_marks' => 'required|numeric|min:0',
            'external_min_marks' => 'required|numeric|min:0',
            'has_co_wise_marks' => 'boolean',
            'is_exam_form_applicable' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedSelectedProgramId($programId)
    {
        $this->coursesForSelectedProgram = Course::where('program_id', $programId)
            ->where('is_active', true)
            ->orderBy('short_name')
            ->get();
            
        // Reset dependent fields
        $this->course_id = '';
        $this->semester_id = '';
    }

    public function create()
    {
        $this->resetForm();
        $this->isOpen = true;
    }

    public function edit($id)
    {
        $subject = Subject::findOrFail($id);
        
        $this->subject_id = $id;
        $this->course_id = $subject->course_id;
        $this->semester_id = $subject->semester_id;
        $this->subject_vertical_id = $subject->subject_vertical_id;
        $this->subject_type_id = $subject->subject_type_id;
        
        $this->name = $subject->name;
        $this->code = $subject->code;
        $this->short_name = $subject->short_name;
        
        $this->is_credit = $subject->is_credit;
        $this->credits = $subject->credits;
        $this->max_marks = $subject->max_marks;
        $this->min_marks = $subject->min_marks;
        $this->internal_max_marks = $subject->internal_max_marks;
        $this->internal_min_marks = $subject->internal_min_marks;
        $this->external_max_marks = $subject->external_max_marks;
        $this->external_min_marks = $subject->external_min_marks;
        
        $this->has_co_wise_marks = $subject->has_co_wise_marks;
        $this->is_exam_form_applicable = $subject->is_exam_form_applicable;
        $this->is_active = $subject->is_active;

        // Pre-fill the program dropdown based on the saved course
        $course = Course::find($this->course_id);
        if($course) {
            $this->selected_program_id = $course->program_id;
            $this->updatedSelectedProgramId($course->program_id);
            $this->course_id = $course->id; // re-set after update wipes it
        }

        $this->isOpen = true;
    }

    public function store()
    {
        $this->validate();

        Subject::updateOrCreate(['id' => $this->subject_id], [
            'course_id' => $this->course_id,
            'semester_id' => $this->semester_id,
            'subject_vertical_id' => $this->subject_vertical_id,
            'subject_type_id' => $this->subject_type_id,
            
            'name' => $this->name,
            'code' => $this->code,
            'short_name' => $this->short_name,
            
            'is_credit' => $this->is_credit,
            'credits' => $this->credits,
            'max_marks' => $this->max_marks,
            'min_marks' => $this->min_marks,
            'internal_max_marks' => $this->internal_max_marks,
            'internal_min_marks' => $this->internal_min_marks,
            'external_max_marks' => $this->external_max_marks,
            'external_min_marks' => $this->external_min_marks,

            'has_co_wise_marks' => $this->has_co_wise_marks,
            'is_exam_form_applicable' => $this->is_exam_form_applicable,
            'is_active' => $this->is_active,
        ]);

        session()->flash('message', $this->subject_id ? 'Subject Updated Successfully.' : 'Subject Created Successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->subject_id = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        Subject::findOrFail($this->subject_id)->delete();
        session()->flash('message', 'Subject Deleted Successfully.');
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
        $this->reset([
            'subject_id', 'selected_program_id', 'coursesForSelectedProgram',
            'course_id', 'semester_id', 'subject_vertical_id', 'subject_type_id',
            'name', 'code', 'short_name', 
            'is_credit', 'has_co_wise_marks', 'is_exam_form_applicable', 'is_active'
        ]);
        
        // Reset numeric defaults
        $this->credits = 0;
        $this->max_marks = 0;
        $this->min_marks = 0;
        $this->internal_max_marks = 0;
        $this->internal_min_marks = 0;
        $this->external_max_marks = 0;
        $this->external_min_marks = 0;
    }

    public function with(): array
    {
        $subjects = Subject::with(['course', 'semester', 'subjectVertical', 'subjectType'])
            ->where('name', 'ilike', '%' . $this->search . '%')
            ->orWhere('code', 'ilike', '%' . $this->search . '%')
            ->orderBy('course_id')
            ->orderBy('semester_id')
            ->orderBy('name')
            ->paginate(10);

        return [
            'subjects' => $subjects,
            'programs' => Program::where('is_active', true)->orderBy('short_name')->get(),
            'semesters' => $this->course_id 
                            ? Semester::where('course_id', $this->course_id)->where('is_active', true)->orderBy('semester_number')->get() 
                            : [],
            'verticals' => SubjectVertical::where('is_active', true)->orderBy('name')->get(),
            'types' => SubjectType::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data: Subjects') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-6">
                        <div class="w-1/3">
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search Subjects by Name or Code..." class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                        </div>
                        <button wire:click="create" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Add New Subject
                        </button>
                    </div>

                    @if (session()->has('message'))
                        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-4" role="alert">
                            <p>{{ session('message') }}</p>
                        </div>
                    @endif

                    <div class="overflow-x-auto bg-white shadow overflow-y-auto relative">
                        <table class="border-collapse table-auto w-full whitespace-no-wrap bg-white table-striped relative">
                            <thead>
                                <tr class="text-left">
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Code</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Name</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Course & Semester</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Type & Vertical</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Credits</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Status</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($subjects as $subject)
                                    <tr>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-mono text-sm">{{ $subject->code }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-bold text-gray-800">{{ $subject->name }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-sm">
                                            {{ $subject->course->short_name ?? 'N/A' }} 
                                            <span class="text-xs text-gray-500 block">{{ $subject->semester->name ?? 'N/A' }}</span>
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-sm">
                                            {{ $subject->subjectType->short_name ?? 'N/A' }} 
                                            <span class="text-xs text-gray-500 block">{{ $subject->subjectVertical->name ?? 'N/A' }}</span>
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-bold text-blue-600">
                                            @if($subject->is_credit)
                                                {{ $subject->credits }}
跨                                            @else
                                                <span class="text-gray-400 italic">Non-Credit</span>
                                            @endif
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">
                                            @if($subject->is_active)
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                            @else
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-nowrap">
                                            <button wire:click="edit('{{ $subject->id }}')" class="text-blue-600 hover:text-blue-900 mr-3">Edit</button>
                                            <button wire:click="confirmDelete('{{ $subject->id }}')" class="text-red-600 hover:text-red-900">Delete</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="border-dashed border-t border-gray-200 px-6 py-4 text-center text-gray-500">No subjects found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        {{ $subjects->links() }}
                    </div>

                    <!-- Create/Edit Modal -->
                    <x-modal name="add-subject" :show="$isOpen" focusable maxWidth="4xl">
                        <form wire:submit="store" class="p-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">
                                {{ $subject_id ? 'Edit Subject' : 'Create Subject' }}
                            </h2>

                            <!-- Academic Hierarchy Section -->
                            <h3 class="text-md font-semibold text-gray-700 mt-4 mb-2">Academic Placement</h3>
                            <div class="grid grid-cols-3 gap-4 bg-gray-50 p-4 border">
                                <div>
                                    <x-input-label for="selected_program_id" value="Filter by Program" />
                                    <select wire:model.live="selected_program_id" id="selected_program_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                                        <option value="">-- Select Program --</option>
                                        @foreach($programs as $program)
                                            <option value="{{ $program->id }}">{{ $program->short_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="course_id" value="Course" />
                                    <select wire:model.live="course_id" id="course_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" required {{ empty($coursesForSelectedProgram) && !$subject_id ? 'disabled' : '' }}>
                                        <option value="">-- Select Course --</option>
                                        @foreach($coursesForSelectedProgram as $course)
                                            <option value="{{ $course->id }}">{{ $course->short_name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('course_id')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="semester_id" value="Semester" />
                                    <select wire:model="semester_id" id="semester_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" required {{ empty($semesters) ? 'disabled' : '' }}>
                                        <option value="">-- Select Semester --</option>
                                        @foreach($semesters as $semester)
                                            <option value="{{ $semester->id }}">{{ $semester->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('semester_id')" class="mt-2" />
                                </div>
                            </div>

                            <!-- Subject Identity Section -->
                            <h3 class="text-md font-semibold text-gray-700 mt-6 mb-2">Subject Identity</h3>
                            <div class="grid grid-cols-3 gap-4">
                                <div>
                                    <x-input-label for="code" value="Subject Code" />
                                    <x-text-input wire:model="code" id="code" type="text" class="mt-1 block w-full uppercase" placeholder="e.g., CS101" required />
                                    <x-input-error :messages="$errors->get('code')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="name" value="Subject Name" />
                                    <x-text-input wire:model="name" id="name" type="text" class="mt-1 block w-full" placeholder="e.g., Data Structures" required />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="short_name" value="Short Name (Optional)" />
                                    <x-text-input wire:model="short_name" id="short_name" type="text" class="mt-1 block w-full" placeholder="e.g., DSA" />
                                    <x-input-error :messages="$errors->get('short_name')" class="mt-2" />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mt-4">
                                <div>
                                    <x-input-label for="subject_vertical_id" value="Subject Vertical" />
                                    <select wire:model="subject_vertical_id" id="subject_vertical_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" required>
                                        <option value="">-- Select Vertical --</option>
                                        @foreach($verticals as $vertical)
                                            <option value="{{ $vertical->id }}">{{ $vertical->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('subject_vertical_id')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="subject_type_id" value="Subject Type" />
                                    <select wire:model="subject_type_id" id="subject_type_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" required>
                                        <option value="">-- Select Type --</option>
                                        @foreach($types as $type)
                                            <option value="{{ $type->id }}">{{ $type->name }} ({{ $type->short_name }})</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('subject_type_id')" class="mt-2" />
                                </div>
                            </div>

                            <!-- Grading & Marks Section -->
                            <h3 class="text-md font-semibold text-gray-700 mt-6 mb-2 border-t pt-4">Grading & Examination Configuration</h3>
                            
                            <div class="grid grid-cols-4 gap-4 mb-4">
                                <div class="col-span-2 pt-2">
                                    <label for="is_credit" class="inline-flex items-center">
                                        <input wire:model="is_credit" id="is_credit" type="checkbox" class="border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500" name="is_credit">
                                        <span class="ml-2 text-sm text-gray-600 font-bold">Is Credit Subject?</span>
                                    </label>
                                </div>
                                <div class="col-span-2">
                                    <x-input-label for="credits" value="Credits" />
                                    <x-text-input wire:model="credits" id="credits" type="number" step="0.5" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('credits')" class="mt-2" />
                                </div>
                            </div>

                            <div class="grid grid-cols-6 gap-4 bg-gray-50 p-4 border text-sm">
                                <div class="col-span-6 font-semibold pb-2 border-b mb-2">Total Marks</div>
                                <div class="col-span-3">
                                    <x-input-label for="max_marks" value="Max Total Marks" />
                                    <x-text-input wire:model="max_marks" id="max_marks" type="number" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('max_marks')" class="mt-2" />
                                </div>
                                <div class="col-span-3">
                                    <x-input-label for="min_marks" value="Min Passing Total Marks" />
                                    <x-text-input wire:model="min_marks" id="min_marks" type="number" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('min_marks')" class="mt-2" />
                                </div>

                                <div class="col-span-3 font-semibold pt-4">Internal Marks (Continuous Eval)</div>
                                <div class="col-span-3 font-semibold pt-4">External Marks (End Semester)</div>
                                
                                <div class="col-span-1">
                                    <x-input-label for="internal_max_marks" value="Max" />
                                    <x-text-input wire:model="internal_max_marks" id="internal_max_marks" type="number" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('internal_max_marks')" class="mt-2" />
                                </div>
                                <div class="col-span-2">
                                    <x-input-label for="internal_min_marks" value="Min Pass" />
                                    <x-text-input wire:model="internal_min_marks" id="internal_min_marks" type="number" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('internal_min_marks')" class="mt-2" />
                                </div>

                                <div class="col-span-1">
                                    <x-input-label for="external_max_marks" value="Max" />
                                    <x-text-input wire:model="external_max_marks" id="external_max_marks" type="number" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('external_max_marks')" class="mt-2" />
                                </div>
                                <div class="col-span-2">
                                    <x-input-label for="external_min_marks" value="Min Pass" />
                                    <x-text-input wire:model="external_min_marks" id="external_min_marks" type="number" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('external_min_marks')" class="mt-2" />
                                </div>
                            </div>

                            <!-- Settings Section -->
                            <div class="mt-6 border-t pt-4 grid grid-cols-3 gap-4">
                                <label for="has_co_wise_marks" class="inline-flex items-center">
                                    <input wire:model="has_co_wise_marks" id="has_co_wise_marks" type="checkbox" class="border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500" name="has_co_wise_marks">
                                    <span class="ml-2 text-sm text-gray-600">Enter CO Wise Marks</span>
                                </label>
                                <label for="is_exam_form_applicable" class="inline-flex items-center">
                                    <input wire:model="is_exam_form_applicable" id="is_exam_form_applicable" type="checkbox" class="border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500" name="is_exam_form_applicable">
                                    <span class="ml-2 text-sm text-gray-600">Requires Exam Form</span>
                                </label>
                                <label for="is_active" class="inline-flex items-center">
                                    <input wire:model="is_active" id="is_active" type="checkbox" class="border-gray-300 text-blue-600 shadow-sm focus:ring-blue-500" name="is_active">
                                    <span class="ml-2 text-sm text-gray-600 font-bold">Is Active?</span>
                                </label>
                            </div>

                            <div class="mt-8 flex justify-end bg-gray-50 -mx-6 -mb-6 p-4 -b-lg border-t">
                                <x-secondary-button wire:click="closeModal">
                                    Cancel
                                </x-secondary-button>

                                <x-primary-button class="ms-3">
                                    {{ __('Save Subject Configurations') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </x-modal>

                    <!-- Delete Confirmation Modal -->
                    <x-modal name="confirm-subject-deletion" :show="$confirmingDeletion" focusable>
                        <div class="p-6">
                            <h2 class="text-lg font-medium text-gray-900">
                                Are you sure you want to delete this Subject?
                            </h2>

                            <p class="mt-1 text-sm text-gray-600">
                                This action cannot be undone. Student marks and timetables tied to this subject will also be affected.
                            </p>

                            <div class="mt-6 flex justify-end">
                                <x-secondary-button wire:click="$set('confirmingDeletion', false)">
                                    Cancel
                                </x-secondary-button>

                                <x-danger-button wire:click="delete" class="ms-3">
                                    Delete Subject
                                </x-danger-button>
                            </div>
                        </div>
                    </x-modal>
                </div>
            </div>
        </div>
    </div>
