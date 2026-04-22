<?php

use App\Models\Program;
use App\Models\Stream;
use App\Models\Level;
use App\Models\Department;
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
    public $program_id;
    public $short_name;
    public $name;
    public $stream_id = '';
    public $level_id = '';
    public $department_id = '';
    public $is_active = true;

    protected function rules()
    {
        return [
            'short_name' => 'required|string|max:255',
            'name' => 'required|string|max:255',
            'stream_id' => 'required|exists:streams,id',
            'level_id' => 'required|exists:levels,id',
            'department_id' => 'required|exists:departments,id',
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
        $this->dispatch('open-modal', 'add-program');
    }

    public function edit($id)
    {
        $program = Program::findOrFail($id);
        $this->program_id = $id;
        $this->short_name = $program->short_name;
        $this->name = $program->name;
        $this->stream_id = $program->stream_id;
        $this->level_id = $program->level_id;
        $this->department_id = $program->department_id;
        $this->is_active = $program->is_active;

        $this->isOpen = true;
        $this->dispatch('open-modal', 'add-program');
    }

    public function store()
    {
        $this->validate();

        Program::updateOrCreate(['id' => $this->program_id], [
            'short_name' => $this->short_name,
            'name' => $this->name,
            'stream_id' => $this->stream_id,
            'level_id' => $this->level_id,
            'department_id' => $this->department_id,
            'is_active' => $this->is_active,
        ]);

        session()->flash('message', $this->program_id ? 'Program updated successfully.' : 'Program created successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->program_id = $id;
        $this->confirmingDeletion = true;
        $this->dispatch('open-modal', 'confirm-program-deletion');
    }

    public function delete()
    {
        Program::findOrFail($this->program_id)->delete();
        session()->flash('message', 'Program deleted successfully.');
        $this->confirmingDeletion = false;
        $this->dispatch('close-modal', 'confirm-program-deletion');
        $this->resetForm();
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->confirmingDeletion = false;
        $this->dispatch('close-modal', 'add-program');
        $this->dispatch('close-modal', 'confirm-program-deletion');
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['program_id', 'short_name', 'name', 'stream_id', 'level_id', 'department_id', 'is_active']);
    }

    public function with(): array
    {
        return [
            'programs' => Program::with(['stream', 'level', 'department'])
                ->where('name', 'ilike', '%' . $this->search . '%')
                ->orWhere('short_name', 'ilike', '%' . $this->search . '%')
                ->orderBy('short_name', 'asc')
                ->paginate(10),
            'streams' => Stream::where('is_active', true)->orderBy('name')->get(),
            'levels' => Level::where('is_active', true)->orderBy('short_name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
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
                <p class="text-white font-bold text-sm leading-none">Manage Programs</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="create" class="flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                Add Program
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search Programs..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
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
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Code / Short Name</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Full Program Name</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Classification</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($programs as $program)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2 py-1 rounded border border-blue-100 uppercase tracking-widest">{{ $program->short_name }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">{{ $program->name }}</div>
                                    <div class="text-xs text-gray-500 mt-1">{{ $program->department->name ?? 'No Department' }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] bg-white border border-gray-200 text-gray-600 px-2 py-1 shadow-sm font-bold uppercase">{{ $program->stream->name ?? 'N/A' }}</span>
                                        <span class="text-[10px] bg-gray-100 border border-gray-200 text-gray-600 px-2 py-1 shadow-sm font-bold uppercase">{{ $program->level->short_name ?? 'N/A' }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($program->is_active)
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
                                    <button wire:click="edit('{{ $program->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                        Edit
                                    </button>
                                    <button wire:click="confirmDelete('{{ $program->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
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
                                        <p class="text-sm font-bold text-gray-400">No programs found.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($programs->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $programs->links() }}
                </div>
            @endif
        </div>

        {{-- Create/Edit Modal --}}
        <x-modal name="add-program" :show="$isOpen" maxWidth="xl">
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
                            {{ $program_id ? 'Edit Program' : 'Add Program' }}
                        </h2>
                    </div>
                </div>

                <form wire:submit="store" class="p-6 space-y-6">
                    <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 space-y-4 shadow-sm">
                        <h3 class="text-xs font-bold text-blue-700 uppercase tracking-wider mb-2">Naming Details</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <x-input-label for="short_name" value="Short Code or Abbreviation" />
                                <x-text-input wire:model="short_name" id="short_name" type="text" class="mt-1 block w-full bg-white text-sm font-medium" placeholder="E.g. BTech" required />
                                <x-input-error :messages="$errors->get('short_name')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="name" value="Full Program Name" />
                                <x-text-input wire:model="name" id="name" type="text" class="mt-1 block w-full bg-white text-sm font-medium" placeholder="Bachelor of Technology" required />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="col-span-1 md:col-span-2">
                            <x-input-label for="department_id" value="Department" />
                            <select wire:model="department_id" id="department_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                                <option value="">-- Select Department --</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }} {{ $department->code ? "({$department->code})" : '' }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
                        </div>

                        <div>
                            <x-input-label for="stream_id" value="Stream Designation" />
                            <select wire:model="stream_id" id="stream_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                                <option value="">-- Choose Priority --</option>
                                @foreach($streams as $stream)
                                    <option value="{{ $stream->id }}">{{ $stream->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('stream_id')" class="mt-2" />
                        </div>
                        
                        <div>
                            <x-input-label for="level_id" value="Academic Level" />
                            <select wire:model="level_id" id="level_id" class="mt-1 w-full border-gray-200 rounded-lg text-sm font-medium bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all shadow-sm" required>
                                <option value="">-- Select Level --</option>
                                @foreach($levels as $level)
                                    <option value="{{ $level->id }}">{{ $level->short_name }} ({{ $level->full_name }})</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('level_id')" class="mt-2" />
                        </div>
                    </div>

                    <div class="flex items-center bg-gray-50 p-3 rounded-lg border border-gray-200 shadow-sm">
                        <input wire:model="is_active" id="is_active" type="checkbox" class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                        <label for="is_active" class="ml-2 block text-sm font-bold text-gray-900">
                            Set status to Active globally
                        </label>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <button type="button" wire:click="closeModal" class="px-5 py-2.5 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-colors shadow-md">
                            Save Program
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>

        {{-- Delete Confirmation Modal --}}
        <x-modal name="confirm-program-deletion" :show="$confirmingDeletion" maxWidth="sm">
            <div class="p-6">
                <div class="flex flex-col items-center text-center">
                    <div class="h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mb-4">
                        <svg class="h-8 w-8 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">Delete Program</h3>
                    <p class="text-sm text-gray-500 font-medium mb-6">Are you sure you want to permanently delete this program? Courses mapped here could be impacted.</p>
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
