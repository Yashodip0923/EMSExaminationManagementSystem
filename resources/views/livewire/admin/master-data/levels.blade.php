<?php

use App\Models\Level;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use Illuminate\Validation\Rule;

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
    public $level_id;
    public $short_name;
    public $full_name;
    public $is_active = true;

    protected function rules()
    {
        return [
            'short_name' => ['required', 'string', 'max:255', Rule::unique('levels')->ignore($this->level_id)],
            'full_name' => 'required|string|max:255',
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
        $level = Level::findOrFail($id);
        $this->level_id = $id;
        $this->short_name = $level->short_name;
        $this->full_name = $level->full_name;
        $this->is_active = $level->is_active;

        $this->isOpen = true;
    }

    public function store()
    {
        $this->validate();

        Level::updateOrCreate(['id' => $this->level_id], [
            'short_name' => $this->short_name,
            'full_name' => $this->full_name,
            'is_active' => $this->is_active,
        ]);

        session()->flash('message', $this->level_id ? 'Level Updated Successfully.' : 'Level Created Successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->level_id = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        Level::findOrFail($this->level_id)->delete();
        session()->flash('message', 'Level Deleted Successfully.');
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
        $this->reset(['level_id', 'short_name', 'full_name', 'is_active']);
    }

    public function with(): array
    {
        return [
            'levels' => Level::where('short_name', 'ilike', '%' . $this->search . '%')
                ->orWhere('full_name', 'ilike', '%' . $this->search . '%')
                ->orderBy('short_name', 'asc')
                ->paginate(10),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data: Levels') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-6">
                        <div class="w-1/3">
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search Levels..." class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                        </div>
                        <button wire:click="create" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Add New Level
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
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Short Name</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Full Name</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Status</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($levels as $level)
                                    <tr>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-bold text-gray-800">{{ $level->short_name }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">{{ $level->full_name }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">
                                            @if($level->is_active)
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                            @else
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-nowrap">
                                            <button wire:click="edit('{{ $level->id }}')" class="text-blue-600 hover:text-blue-900 mr-3">Edit</button>
                                            <button wire:click="confirmDelete('{{ $level->id }}')" class="text-red-600 hover:text-red-900">Delete</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="border-dashed border-t border-gray-200 px-6 py-4 text-center text-gray-500">No levels found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        {{ $levels->links() }}
                    </div>

                    <!-- Create/Edit Modal -->
                    <x-modal name="add-level" :show="$isOpen" focusable>
                        <form wire:submit="store" class="p-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">
                                {{ $level_id ? 'Edit Level' : 'Create Level' }}
                            </h2>

                            <div class="mt-4">
                                <x-input-label for="short_name" value="Short Name" />
                                <x-text-input wire:model="short_name" id="short_name" type="text" class="mt-1 block w-full" placeholder="e.g., UG, PG, Diploma" required />
                                <x-input-error :messages="$errors->get('short_name')" class="mt-2" />
                            </div>

                            <div class="mt-4">
                                <x-input-label for="full_name" value="Full Name" />
                                <x-text-input wire:model="full_name" id="full_name" type="text" class="mt-1 block w-full" placeholder="e.g., Under Graduate, Post Graduate" required />
                                <x-input-error :messages="$errors->get('full_name')" class="mt-2" />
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
                                    {{ __('Save Level') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </x-modal>

                    <!-- Delete Confirmation Modal -->
                    <x-modal name="confirm-level-deletion" :show="$confirmingDeletion" focusable>
                        <div class="p-6">
                            <h2 class="text-lg font-medium text-gray-900">
                                Are you sure you want to delete this Level?
                            </h2>

                            <p class="mt-1 text-sm text-gray-600">
                                This action cannot be undone.
                            </p>

                            <div class="mt-6 flex justify-end">
                                <x-secondary-button wire:click="$set('confirmingDeletion', false)">
                                    Cancel
                                </x-secondary-button>

                                <x-danger-button wire:click="delete" class="ms-3">
                                    Delete Level
                                </x-danger-button>
                            </div>
                        </div>
                    </x-modal>
                </div>
            </div>
        </div>
    </div>
