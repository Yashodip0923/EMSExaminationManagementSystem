<?php

use App\Models\Semester;
use App\Models\Course;
use App\Models\AcademicYear;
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

    // Form fields
    public $semester_id;
    public $course_id = '';
    public $academic_year_id = '';
    public $name;
    public $semester_number;
    public $total_credits;
    public $previous_semester_id = null;
    public $is_active = true;

    protected function rules()
    {
        return [
            'course_id' => 'required|exists:courses,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'name' => 'required|string|max:255',
            'semester_number' => 'required|integer|min:1',
            'total_credits' => 'required|numeric|min:0',
            'previous_semester_id' => 'nullable|exists:semesters,id',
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
    }

    public function edit($id)
    {
        $semester = Semester::findOrFail($id);
        $this->semester_id = $id;
        $this->course_id = $semester->course_id;
        $this->academic_year_id = $semester->academic_year_id;
        $this->name = $semester->name;
        $this->semester_number = $semester->semester_number;
        $this->total_credits = $semester->total_credits;
        $this->previous_semester_id = $semester->previous_semester_id;
        $this->is_active = $semester->is_active;

        $this->isOpen = true;
    }

    public function store()
    {
        $this->validate();

        Semester::updateOrCreate(['id' => $this->semester_id], [
            'course_id' => $this->course_id,
            'academic_year_id' => $this->academic_year_id,
            'name' => $this->name,
            'semester_number' => $this->semester_number,
            'total_credits' => $this->total_credits,
            'previous_semester_id' => $this->previous_semester_id ?: null,
            'is_active' => $this->is_active,
        ]);

        session()->flash('message', $this->semester_id ? 'Semester Updated Successfully.' : 'Semester Created Successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->semester_id = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        Semester::findOrFail($this->semester_id)->delete();
        session()->flash('message', 'Semester Deleted Successfully.');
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
        $this->reset(['semester_id', 'course_id', 'academic_year_id', 'name', 'semester_number', 'total_credits', 'previous_semester_id', 'is_active']);
    }

    public function with(): array
    {
        return [
            'semesters' => Semester::with(['course.program', 'academicYear', 'previousSemester'])
                ->where('name', 'ilike', '%' . $this->search . '%')
                ->orWhereHas('course', function ($query) {
                    $query->where('name', 'ilike', '%' . $this->search . '%')
                          ->orWhere('short_name', 'ilike', '%' . $this->search . '%');
                })
                ->orderBy('academic_year_id')
                ->orderBy('course_id')
                ->orderBy('semester_number')
                ->paginate(10),
            'courses' => Course::where('is_active', true)->orderBy('short_name')->get(),
            'academicYears' => AcademicYear::where('is_active', true)->orderBy('start_date', 'desc')->get(),
            'previousSemesters' => Semester::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data: Semesters') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-6">
                        <div class="w-1/3">
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search Semesters by Name or Course..." class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                        </div>
                        <button wire:click="create" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Add New Semester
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
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Name</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Sem #</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Course (Program)</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Academic Year</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Credits</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Status</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($semesters as $semester)
                                    <tr>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-bold text-gray-800">{{ $semester->name }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">{{ $semester->semester_number }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">
                                            {{ $semester->course->short_name ?? 'N/A' }} 
                                            <span class="text-xs text-gray-500 block">{{ $semester->course->program->short_name ?? '' }}</span>
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">{{ $semester->academicYear->name ?? 'N/A' }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">{{ $semester->total_credits }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">
                                            @if($semester->is_active)
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                            @else
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-nowrap">
                                            <button wire:click="edit('{{ $semester->id }}')" class="text-blue-600 hover:text-blue-900 mr-3">Edit</button>
                                            <button wire:click="confirmDelete('{{ $semester->id }}')" class="text-red-600 hover:text-red-900">Delete</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="border-dashed border-t border-gray-200 px-6 py-4 text-center text-gray-500">No semesters found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        {{ $semesters->links() }}
                    </div>

                    <!-- Create/Edit Modal -->
                    <x-modal name="add-semester" :show="$isOpen" focusable>
                        <form wire:submit="store" class="p-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">
                                {{ $semester_id ? 'Edit Semester' : 'Create Semester' }}
                            </h2>

                            <div class="grid grid-cols-2 gap-4 mt-4">
                                <div>
                                    <x-input-label for="name" value="Semester Name" />
                                    <x-text-input wire:model="name" id="name" type="text" class="mt-1 block w-full" placeholder="e.g., Semester 1 (2024-25)" required />
                                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="semester_number" value="Trimester/Semester Number" />
                                    <x-text-input wire:model="semester_number" id="semester_number" type="number" min="1" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('semester_number')" class="mt-2" />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mt-4">
                                <div>
                                    <x-input-label for="course_id" value="Course" />
                                    <select wire:model="course_id" id="course_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" required>
                                        <option value="">-- Select Course --</option>
                                        @foreach($courses as $course)
                                            <option value="{{ $course->id }}">{{ $course->short_name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('course_id')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="academic_year_id" value="Academic Year" />
                                    <select wire:model="academic_year_id" id="academic_year_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" required>
                                        <option value="">-- Select Academic Year --</option>
                                        @foreach($academicYears as $year)
                                            <option value="{{ $year->id }}">{{ $year->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('academic_year_id')" class="mt-2" />
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mt-4">
                                <div>
                                    <x-input-label for="total_credits" value="Total Credits Required" />
                                    <x-text-input wire:model="total_credits" id="total_credits" type="number" step="0.5" class="mt-1 block w-full" required />
                                    <x-input-error :messages="$errors->get('total_credits')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="previous_semester_id" value="Previous Semester (Optional)" />
                                    <select wire:model="previous_semester_id" id="previous_semester_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                                        <option value="">-- None (First Semester) --</option>
                                        @foreach($previousSemesters as $prev)
                                            <!-- Do not show the current semester as its own previous semester during edit -->
                                            @if($prev->id !== $semester_id)
                                                <option value="{{ $prev->id }}">{{ $prev->name }}</option>
                                            @endif
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('previous_semester_id')" class="mt-2" />
                                </div>
                            </div>

                            <div class="mt-6">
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
                                    {{ __('Save Semester') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </x-modal>

                    <!-- Delete Confirmation Modal -->
                    <x-modal name="confirm-semester-deletion" :show="$confirmingDeletion" focusable>
                        <div class="p-6">
                            <h2 class="text-lg font-medium text-gray-900">
                                Are you sure you want to delete this Semester?
                            </h2>

                            <p class="mt-1 text-sm text-gray-600">
                                This action cannot be undone. Subjects attached to this semester may be affected.
                            </p>

                            <div class="mt-6 flex justify-end">
                                <x-secondary-button wire:click="$set('confirmingDeletion', false)">
                                    Cancel
                                </x-secondary-button>

                                <x-danger-button wire:click="delete" class="ms-3">
                                    Delete Semester
                                </x-danger-button>
                            </div>
                        </div>
                    </x-modal>
                </div>
            </div>
        </div>
    </div>
