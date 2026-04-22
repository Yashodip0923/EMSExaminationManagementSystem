<?php

use App\Models\State;
use App\Models\Country;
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
    public $state_id;
    public $country_id = '';
    public $name;
    public $is_active = true;

    protected function rules()
    {
        return [
            'country_id' => 'required|exists:countries,id',
            'name' => 'required|string|max:100',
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
        $state = State::findOrFail($id);
        $this->state_id = $id;
        $this->country_id = $state->country_id;
        $this->name = $state->name;
        $this->is_active = $state->is_active;

        $this->isOpen = true;
    }

    public function store()
    {
        $this->validate();

        State::updateOrCreate(['id' => $this->state_id], [
            'country_id' => $this->country_id,
            'name' => $this->name,
            'is_active' => $this->is_active,
        ]);

        session()->flash('message', $this->state_id ? 'State Updated Successfully.' : 'State Created Successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->state_id = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        $state = State::findOrFail($this->state_id);
        $state->delete();
        
        session()->flash('message', 'State Deleted Successfully.');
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
        $this->reset(['state_id', 'country_id', 'name', 'is_active']);
    }

    public function with(): array
    {
        return [
            'states' => State::with('country')
                ->where('name', 'ilike', '%' . $this->search . '%')
                ->orWhereHas('country', function($query) {
                    $query->where('name', 'ilike', '%' . $this->search . '%');
                })
                ->orderBy('country_id')
                ->orderBy('name', 'asc')
                ->paginate(10),
            'countries' => Country::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data: States') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-6">
                        <div class="w-1/3">
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search States or Countries..." class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                        </div>
                        <button wire:click="create" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Add New State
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
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">State Name</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Country</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Status</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($states as $state)
                                    <tr>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-bold text-gray-800">{{ $state->name }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-semibold text-gray-700">{{ $state->country->name }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">
                                            @if($state->is_active)
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                            @else
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-nowrap">
                                            <button wire:click="edit('{{ $state->id }}')" class="text-blue-600 hover:text-blue-900 mr-3">Edit</button>
                                            <button wire:click="confirmDelete('{{ $state->id }}')" class="text-red-600 hover:text-red-900">Delete</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="border-dashed border-t border-gray-200 px-6 py-4 text-center text-gray-500">No States found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        {{ $states->links() }}
                    </div>

                    <!-- Create/Edit Modal -->
                    <x-modal name="add-state" :show="$isOpen" focusable>
                        <form wire:submit="store" class="p-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">
                                {{ $state_id ? 'Edit State' : 'Create State' }}
                            </h2>

                            <div class="mt-4">
                                <x-input-label for="country_id" value="Country" />
                                <select wire:model="country_id" id="country_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" required>
                                    <option value="">-- Select Country --</option>
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}">{{ $country->name }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('country_id')" class="mt-2" />
                            </div>

                            <div class="mt-4">
                                <x-input-label for="name" value="State Name" />
                                <x-text-input wire:model="name" id="name" type="text" class="mt-1 block w-full" placeholder="e.g., Maharashtra, California" required />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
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
                                    {{ __('Save State') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </x-modal>

                    <!-- Delete Confirmation Modal -->
                    <x-modal name="confirm-state-deletion" :show="$confirmingDeletion" focusable>
                        <div class="p-6">
                            <h2 class="text-lg font-medium text-gray-900">
                                Are you sure you want to delete this State?
                            </h2>

                            <p class="mt-1 text-sm text-gray-600">
                                This action will also affect related Districts.
                            </p>

                            <div class="mt-6 flex justify-end">
                                <x-secondary-button wire:click="$set('confirmingDeletion', false)">
                                    Cancel
                                </x-secondary-button>

                                <x-danger-button wire:click="delete" class="ms-3">
                                    Delete State
                                </x-danger-button>
                            </div>
                        </div>
                    </x-modal>
                </div>
            </div>
        </div>
    </div>
