<?php

use App\Models\Grade;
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
    public $isOpen = false;
    public $confirmingDeletion = false;

    // Form fields
    public $grade_id;
    public $grade_system_id = '';
    public $grade;
    public $grade_point;
    public $min_percentage = 0;
    public $max_percentage = 0;
    public $performance;
    public $is_active = true;

    protected function rules()
    {
        return [
            'grade_system_id' => 'required|exists:grade_systems,id',
            'grade' => 'required|string|max:5',
            'grade_point' => 'required|numeric|min:0|max:10',
            'min_percentage' => 'required|numeric|min:0|max:100',
            'max_percentage' => 'required|numeric|min:0|max:100',
            'performance' => 'nullable|string|max:100',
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
        $grade = Grade::findOrFail($id);
        $this->grade_id = $id;
        $this->grade_system_id = $grade->grade_system_id;
        $this->grade = $grade->grade;
        $this->grade_point = $grade->grade_point;
        $this->min_percentage = $grade->min_percentage;
        $this->max_percentage = $grade->max_percentage;
        $this->performance = $grade->performance;
        $this->is_active = $grade->is_active;

        $this->isOpen = true;
    }

    public function store()
    {
        $this->validate();

        Grade::updateOrCreate(['id' => $this->grade_id], [
            'grade_system_id' => $this->grade_system_id,
            'grade' => $this->grade,
            'grade_point' => $this->grade_point,
            'min_percentage' => $this->min_percentage,
            'max_percentage' => $this->max_percentage,
            'performance' => $this->performance,
            'is_active' => $this->is_active,
        ]);

        session()->flash('message', $this->grade_id ? 'Grade updated successfully.' : 'Grade created successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->grade_id = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        $grade = Grade::findOrFail($this->grade_id);
        $grade->delete();
        
        session()->flash('message', 'Grade configuration deleted.');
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
        $this->reset(['grade_id', 'grade_system_id', 'grade', 'grade_point', 'min_percentage', 'max_percentage', 'performance', 'is_active']);
    }

    public function with(): array
    {
        return [
            'grades' => Grade::with('gradeSystem')
                ->where(function($query) {
                    $query->where('grade', 'ilike', '%' . $this->search . '%')
                          ->orWhereHas('gradeSystem', function($q) {
                              $q->where('name', 'ilike', '%' . $this->search . '%');
                          });
                })
                ->orderBy('grade_system_id')
                ->orderBy('grade_point', 'desc')
                ->paginate(10),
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Manage Grading Rules</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="create" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Grade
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search grades by code or grading system category..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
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
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Grade Code</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Point System</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Classification Group</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Threshold (%)</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($grades as $grade)
                            <tr class="hover:bg-blue-50/30 transition-colors group border-b border-gray-50/50">
                                <td class="px-5 py-4 pl-6">
                                    <span class="text-xl font-black text-gray-900 leading-none">
                                        {{ $grade->grade }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="px-3 py-1 bg-blue-50 text-blue-700 font-black inline-block text-sm border-2 border-blue-100 rounded">
                                        {{ $grade->grade_point }} <span class="text-[10px] text-blue-400 font-bold uppercase tracking-widest leading-none ml-1 relative -top-0.5">PTS</span>
                                    </div>
                                    <div class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">{{ $grade->performance ?? 'N/A' }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-xs font-bold text-emerald-800 bg-emerald-50 px-2 py-1 rounded inline-block border border-emerald-100 uppercase tracking-widest">{{ $grade->gradeSystem->name }}</div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <div class="text-sm font-bold text-gray-600 bg-gray-50/50 px-3 py-1 rounded-full border border-gray-100 shadow-inner inline-flex">
                                        {{ $grade->min_percentage }}% <span class="mx-2 text-gray-300">-</span> {{ $grade->max_percentage }}%
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($grade->is_active)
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
                                    <button wire:click="edit('{{ $grade->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button wire:click="confirmDelete('{{ $grade->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No grading rules defined yet.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($grades->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $grades->links() }}
                </div>
            @endif
        </div>

        {{-- Create/Edit Modal --}}
        <x-modal name="add-grade" :show="$isOpen" maxWidth="lg">
            <div class="relative overflow-hidden">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            {{ $grade_id ? 'Tweak Grade Rule' : 'New Grading Threshold' }}
                        </h2>
                    </div>
                </div>

                <form wire:submit="store" class="p-6 space-y-6 bg-white">
                    <div class="col-span-1 md:col-span-2">
                        <x-input-label for="grade_system_id" value="Select Point System Parent" />
                        <select wire:model="grade_system_id" id="grade_system_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                            <option value="">-- Associate with a Category --</option>
                            @foreach($gradeSystems as $gs)
                                <option value="{{ $gs->id }}">{{ $gs->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('grade_system_id')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="grade" value="Letter / Symbol" />
                            <x-text-input wire:model="grade" id="grade" type="text" class="mt-1 block w-full bg-white text-sm font-medium uppercase" placeholder="O, A+, B" required />
                            <x-input-error :messages="$errors->get('grade')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="grade_point" value="Score / Worth" />
                            <x-text-input wire:model="grade_point" id="grade_point" type="number" step="0.01" class="mt-1 block w-full bg-white text-sm font-medium" placeholder="E.g. 10.0" required />
                            <x-input-error :messages="$errors->get('grade_point')" class="mt-2" />
                        </div>
                    </div>

                    <div class="bg-gray-50 border border-gray-200 rounded-xl p-4 shadow-inner space-y-4">
                        <label class="block text-[10px] font-bold text-gray-500 uppercase tracking-widest text-center">Score Threshold Matrix (Out of 100%)</label>
                        <div class="grid grid-cols-2 gap-4 items-center">
                            <div>
                                <x-input-label for="min_percentage" value="Lower Bound (>)" />
                                <x-text-input wire:model="min_percentage" id="min_percentage" type="number" step="0.01" class="mt-1 block w-full text-center text-sm font-bold bg-white text-blue-800 border-blue-200 focus:border-blue-500" required />
                                <x-input-error :messages="$errors->get('min_percentage')" class="mt-2 text-center" />
                            </div>
                            <div>
                                <x-input-label for="max_percentage" value="Upper Limit (<)" />
                                <x-text-input wire:model="max_percentage" id="max_percentage" type="number" step="0.01" class="mt-1 block w-full text-center text-sm font-bold bg-white text-blue-800 border-blue-200 focus:border-blue-500" required />
                                <x-input-error :messages="$errors->get('max_percentage')" class="mt-2 text-center" />
                            </div>
                        </div>
                    </div>

                    <div>
                        <x-input-label for="performance" value="Remarks (Printed Note)" />
                        <x-text-input wire:model="performance" id="performance" type="text" class="mt-1 block w-full bg-gray-50 text-sm font-medium text-gray-700" placeholder="E.g. Outstanding, Satisfactory..." />
                        <x-input-error :messages="$errors->get('performance')" class="mt-2" />
                    </div>

                    <div class="flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200 shadow-sm">
                        <input wire:model="is_active" id="is_active" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="is_active" class="ml-2 block text-sm font-bold text-gray-900">
                            Apply this rule instantly across calculations
                        </label>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md">
                            Confirm Rules
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="confirm-grade-deletion" :show="$confirmingDeletion" maxWidth="sm">
            <div class="p-6">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Abolish Grade</h3>
                    <p class="text-sm text-gray-500 font-medium mb-6">Are you sure you want to discard this threshold? Result computation might break for this category.</p>
                </div>
                
                <div class="flex justify-center gap-3 w-full">
                    <button wire:click="closeModal" class="flex-1 px-4 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        Abort
                    </button>
                    <button wire:click="delete" class="flex-1 px-4 py-2.5 bg-red-600 text-white rounded-lg text-sm font-bold hover:bg-red-700 transition-colors shadow-md">
                        Delete Fast
                    </button>
                </div>
            </div>
        </x-modal>

    </main>
</div>
