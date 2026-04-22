<?php

use App\Models\FinancialYear;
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
    public $fy_id;
    public $title;
    public $start_date;
    public $end_date;
    public $is_active = true;

    protected function rules()
    {
        return [
            'title' => 'required|string|max:20|unique:financial_years,title,' . $this->fy_id,
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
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
        $fy = FinancialYear::findOrFail($id);
        $this->fy_id = $id;
        $this->title = $fy->title;
        $this->start_date = $fy->start_date;
        $this->end_date = $fy->end_date;
        $this->is_active = $fy->is_active;

        $this->isOpen = true;
    }

    public function store()
    {
        $this->validate();

        FinancialYear::updateOrCreate(['id' => $this->fy_id], [
            'title' => $this->title,
            'start_date' => $this->start_date,
            'end_date' => $this->end_date,
            'is_active' => $this->is_active,
            'created_by' => auth()->id(),
        ]);

        session()->flash('message', $this->fy_id ? 'Financial Year Updated Successfully.' : 'Financial Year Created Successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->fy_id = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        $fy = FinancialYear::findOrFail($this->fy_id);
        $fy->delete();
        
        session()->flash('message', 'Financial Year Deleted Successfully.');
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
        $this->reset(['fy_id', 'title', 'start_date', 'end_date', 'is_active']);
    }

    public function with(): array
    {
        return [
            'financialYears' => FinancialYear::where('title', 'ilike', '%' . $this->search . '%')
                ->orderBy('start_date', 'desc')
                ->paginate(10),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data: Financial Years') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-6">
                        <div class="w-1/3">
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search Financial Years (Title)..." class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                        </div>
                        <button wire:click="create" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Add New Financial Year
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
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Title</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Start Date</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">End Date</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Status</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($financialYears as $fy)
                                    <tr>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-bold text-gray-800">{{ $fy->title }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-nowrap">{{ $fy->start_date ? \Carbon\Carbon::parse($fy->start_date)->format('d M, Y') : '-' }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-nowrap">{{ $fy->end_date ? \Carbon\Carbon::parse($fy->end_date)->format('d M, Y') : '-' }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">
                                            @if($fy->is_active)
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                            @else
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 whitespace-nowrap">
                                            <button wire:click="edit('{{ $fy->id }}')" class="text-blue-600 hover:text-blue-900 mr-3">Edit</button>
                                            <button wire:click="confirmDelete('{{ $fy->id }}')" class="text-red-600 hover:text-red-900">Delete</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="border-dashed border-t border-gray-200 px-6 py-4 text-center text-gray-500">No Financial Years found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        {{ $financialYears->links() }}
                    </div>

                    <!-- Create/Edit Modal -->
                    <x-modal name="add-fy" :show="$isOpen" focusable>
                        <form wire:submit="store" class="p-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">
                                {{ $fy_id ? 'Edit Financial Year' : 'Create Financial Year' }}
                            </h2>

                            <div class="mt-4">
                                <x-input-label for="title" value="Financial Year Title" />
                                <x-text-input wire:model="title" id="title" type="text" class="mt-1 block w-full" placeholder="e.g., 2024-2025" required />
                                <x-input-error :messages="$errors->get('title')" class="mt-2" />
                            </div>

                            <div class="grid grid-cols-2 gap-4 mt-4">
                                <div>
                                    <x-input-label for="start_date" value="Start Date" />
                                    <x-text-input wire:model="start_date" id="start_date" type="date" class="mt-1 block w-full" />
                                    <x-input-error :messages="$errors->get('start_date')" class="mt-2" />
                                </div>
                                <div>
                                    <x-input-label for="end_date" value="End Date" />
                                    <x-text-input wire:model="end_date" id="end_date" type="date" class="mt-1 block w-full" />
                                    <x-input-error :messages="$errors->get('end_date')" class="mt-2" />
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
                                    {{ __('Save Financial Year') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </x-modal>

                    <!-- Delete Confirmation Modal -->
                    <x-modal name="confirm-fy-deletion" :show="$confirmingDeletion" focusable>
                        <div class="p-6">
                            <h2 class="text-lg font-medium text-gray-900">
                                Are you sure you want to delete this Financial Year?
                            </h2>

                            <p class="mt-1 text-sm text-gray-600">
                                This might affect financial reports and fee structures tied to this year.
                            </p>

                            <div class="mt-6 flex justify-end">
                                <x-secondary-button wire:click="$set('confirmingDeletion', false)">
                                    Cancel
                                </x-secondary-button>

                                <x-danger-button wire:click="delete" class="ms-3">
                                    Delete Financial Year
                                </x-danger-button>
                            </div>
                        </div>
                    </x-modal>
                </div>
            </div>
        </div>
    </div>
