<?php

use App\Models\AcademicYear;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use Illuminate\Validation\Rule;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    use WithPagination;

    public $search = '';
    public $isOpen = false;
    public $confirmingDeletion = false;

    // Form fields
    public $year_id;
    public $title;
    public $start_date;
    public $end_date;
    public $is_active = true;

    protected function rules()
    {
        return [
            'title' => ['required', 'string', 'max:255', Rule::unique('academic_years')->ignore($this->year_id)],
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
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
        $this->dispatch('open-modal', 'add-academic-year');
    }

    public function edit($id)
    {
        $year = AcademicYear::findOrFail($id);
        $this->year_id = $id;
        $this->title = $year->title;
        $this->start_date = $year->start_date;
        $this->end_date = $year->end_date;
        $this->is_active = $year->is_active;

        $this->isOpen = true;
        $this->dispatch('open-modal', 'add-academic-year');
    }

    public function store()
    {
        $this->validate();

        AcademicYear::updateOrCreate(['id' => $this->year_id], [
            'title' => $this->title,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'is_active' => $this->is_active,
        ]);

        session()->flash('message', $this->year_id ? 'Academic Year updated successfully.' : 'Academic Year created successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->year_id = $id;
        $this->confirmingDeletion = true;
        $this->dispatch('open-modal', 'confirm-academic-year-deletion');
    }

    public function delete()
    {
        AcademicYear::findOrFail($this->year_id)->delete();
        session()->flash('message', 'Academic Year removed successfully.');
        $this->confirmingDeletion = false;
        $this->dispatch('close-modal', 'confirm-academic-year-deletion');
        $this->resetForm();
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->confirmingDeletion = false;
        $this->dispatch('close-modal', 'add-academic-year');
        $this->dispatch('close-modal', 'confirm-academic-year-deletion');
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['year_id', 'title', 'start_date', 'end_date', 'is_active']);
    }

    public function with(): array
    {
        return [
            'years' => AcademicYear::where('title', 'ilike', '%' . $this->search . '%')
                ->orderBy('start_date', 'desc')
                ->paginate(10),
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
                <p class="text-white font-bold text-sm leading-none">Manage Academic Years</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="create" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Academic Year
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search Academic Years..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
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
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Academic Year</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Start & End Date</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($years as $year)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">{{ $year->title }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="flex flex-col">
                                            <span class="text-xs text-gray-500 font-bold uppercase">Starts</span>
                                            <span class="text-sm font-medium text-gray-900">{{ \Carbon\Carbon::parse($year->start_date)->format('M d, Y') }}</span>
                                        </div>
                                        <div class="px-2 text-gray-300">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="text-xs text-gray-500 font-bold uppercase">Ends</span>
                                            <span class="text-sm font-medium text-gray-900">{{ \Carbon\Carbon::parse($year->end_date)->format('M d, Y') }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($year->is_active)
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
                                <td class="px-5 py-4 text-right space-x-2 whitespace-nowrap">
                                    <button wire:click="edit('{{ $year->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button wire:click="confirmDelete('{{ $year->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No academic years found.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            @if($years->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $years->links() }}
                </div>
            @endif
        </div>

        {{-- Create/Edit Modal --}}
        <x-modal name="add-academic-year" :show="$isOpen" maxWidth="md">
            <div class="relative overflow-hidden">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ $year_id ? 'Edit Academic Year' : 'Add Academic Year' }}
                        </h2>
                    </div>
                </div>

                <form wire:submit="store" class="p-6 space-y-6">
                    <div>
                        <x-input-label for="title" value="Year Title (e.g., 2026-2027)" />
                        <x-text-input wire:model="title" id="title" type="text" class="mt-1 block w-full border-gray-200 bg-gray-50 text-sm font-medium" placeholder="E.g. 2026-2027" required />
                        <x-input-error :messages="$errors->get('title')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="start_date" value="Start Date" />
                            <x-text-input wire:model="start_date" id="start_date" type="date" class="mt-1 block w-full border-gray-200 bg-gray-50 text-sm font-medium" required />
                            <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="end_date" value="End Date" />
                            <x-text-input wire:model="end_date" id="end_date" type="date" class="mt-1 block w-full border-gray-200 bg-gray-50 text-sm font-medium" required />
                            <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200">
                        <input wire:model="is_active" id="is_active" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="is_active" class="ml-2 block text-sm font-bold text-gray-900">
                            Is this Academic Year Active?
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
        <x-modal name="confirm-academic-year-deletion" :show="$confirmingDeletion" maxWidth="sm">
            <div class="p-6">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Delete Academic Year</h3>
                    <p class="text-sm text-gray-500 font-medium mb-6">Are you sure you want to delete this year? This action cannot be undone.</p>
                </div>
                
                <div class="flex justify-center gap-3 w-full">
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
