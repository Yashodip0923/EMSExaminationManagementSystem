<?php

use App\Models\Course;
use App\Models\ProgramOutcome;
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
    public $course_filter = '';
    public $courses = [];

    // Form fields
    public $isModalOpen = false;
    public $isConfirmDeleteOpen = false;
    public $editingId = null;
    
    public $course_id = '';
    public $po_no = '';
    public $description = '';
    public $is_active = true;

    protected function rules()
    {
        return [
            'course_id' => 'required|exists:courses,id',
            'po_no' => 'required|string|max:50',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
        ];
    }

    public function mount()
    {
        $this->courses = Course::where('is_active', true)->orderBy('name')->get();
    }

    public function updatedSearch() { $this->resetPage(); }
    public function updatedCourseFilter() { $this->resetPage(); }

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
        $this->course_id = '';
        $this->po_no = '';
        $this->description = '';
        $this->is_active = true;
    }

    public function save()
    {
        $this->validate();

        if ($this->editingId) {
            $po = ProgramOutcome::findOrFail($this->editingId);
            $po->update([
                'course_id' => $this->course_id,
                'po_no' => $this->po_no,
                'description' => $this->description,
                'is_active' => $this->is_active,
            ]);
            session()->flash('message', 'Program Outcome updated successfully.');
        } else {
            ProgramOutcome::create([
                'id' => Str::ulid(),
                'course_id' => $this->course_id,
                'po_no' => $this->po_no,
                'description' => $this->description,
                'is_active' => $this->is_active,
                'created_by' => auth()->id(),
            ]);
            session()->flash('message', 'Program Outcome created successfully.');
        }

        $this->closeModal();
    }

    public function edit($id)
    {
        $this->resetValidation();
        $po = ProgramOutcome::findOrFail($id);
        $this->editingId = $id;
        $this->course_id = $po->course_id;
        $this->po_no = $po->po_no;
        $this->description = $po->description;
        $this->is_active = $po->is_active;

        $this->isModalOpen = true;
    }

    public function confirmDelete($id)
    {
        $this->editingId = $id;
        $this->isConfirmDeleteOpen = true;
    }

    public function delete()
    {
        $po = ProgramOutcome::findOrFail($this->editingId);
        $po->delete();

        $this->isConfirmDeleteOpen = false;
        $this->editingId = null;
        session()->flash('message', 'Program Outcome deleted successfully.');
    }

    public function with(): array
    {
        return [
            'programOutcomes' => ProgramOutcome::with('course.program')
                ->when($this->search, function ($query) {
                    $query->where('po_no', 'like', '%' . $this->search . '%')
                          ->orWhere('description', 'like', '%' . $this->search . '%');
                })
                ->when($this->course_filter, function ($query) {
                    $query->where('course_id', $this->course_filter);
                })
                ->orderBy('course_id')->orderBy('po_no')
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Manage Program Outcomes</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="openModal" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Outcome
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by PO number or description..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
                </div>
                <div class="w-full md:w-1/3">
                    <select wire:model.live="course_filter" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium transition-all">
                        <option value="">-- All Courses --</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->name }}</option>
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
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">PO Number</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Course Mapping</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-1/3">Description</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($programOutcomes as $po)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <span class="text-sm font-bold text-blue-700 bg-blue-50 px-2 py-1 rounded border border-blue-100 uppercase tracking-wider">{{ $po->po_no }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">{{ optional($po->course)->name ?? 'No Course' }}</div>
                                    <div class="text-xs text-gray-500 mt-1 uppercase">{{ optional(optional($po->course)->program)->name ?? 'No Program' }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-medium text-gray-600 line-clamp-2" title="{{ $po->description }}">
                                        {{ $po->description ?: 'No description provided' }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($po->is_active)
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
                                    <button wire:click="edit('{{ $po->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button wire:click="confirmDelete('{{ $po->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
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
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No program outcomes match your search.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($programOutcomes->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $programOutcomes->links() }}
                </div>
            @endif
        </div>

        {{-- Create/Edit Modal --}}
        <x-modal name="add-program-outcome" :show="$isModalOpen" maxWidth="xl">
            <div class="relative overflow-hidden">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ $editingId ? 'Edit Program Outcome' : 'Add Program Outcome' }}
                        </h2>
                    </div>
                </div>

                <form wire:submit="save" class="p-6 space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="col-span-1 md:col-span-2">
                            <x-input-label for="course_id" value="Course Mapping" />
                            <select wire:model="course_id" id="course_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                                <option value="">-- Assign a Course --</option>
                                @foreach($courses as $course)
                                    <option value="{{ $course->id }}">{{ $course->name }} ({{ optional($course->program)->name }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('course_id')" class="mt-2" />
                        </div>

                        <div class="col-span-1 md:col-span-2">
                            <x-input-label for="po_no" value="PO Number (E.g. PO1, PO2)" />
                            <x-text-input wire:model="po_no" id="po_no" type="text" class="mt-1 block w-full bg-white text-sm font-medium" placeholder="E.g. PO1" required />
                            <x-input-error :messages="$errors->get('po_no')" class="mt-2" />
                        </div>
                        
                        <div class="col-span-1 md:col-span-2">
                            <x-input-label for="description" value="Details / Description" />
                            <textarea wire:model="description" id="description" rows="3" class="mt-1 block w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" placeholder="Define the outcome expected..."></textarea>
                            <x-input-error :messages="$errors->get('description')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200 shadow-sm">
                        <input wire:model="is_active" id="is_active" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="is_active" class="ml-2 block text-sm font-bold text-gray-900">
                            Set as Active Phase
                        </label>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md">
                            Save Outcome
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="confirm-po-deletion" :show="$isConfirmDeleteOpen" maxWidth="sm">
            <div class="p-6">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Remove Outcome</h3>
                    <p class="text-sm text-gray-500 font-medium mb-6">Are you sure you want to completely delete this Program Outcome item?</p>
                </div>
                
                <div class="flex justify-center gap-3 w-full">
                    <button wire:click="$set('isConfirmDeleteOpen', false)" class="flex-1 px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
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
