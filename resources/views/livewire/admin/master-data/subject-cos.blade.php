<?php

use App\Models\SubjectCo;
use App\Models\Subject;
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
    public $subject_co_id;
    public $subject_id = '';
    public $co_code;
    public $description;
    public $is_active = true;

    protected function rules()
    {
        return [
            'subject_id' => 'required|exists:subjects,id',
            'co_code' => 'required|string|max:50',
            'description' => 'required|string',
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
        $co = SubjectCo::findOrFail($id);
        $this->subject_co_id = $id;
        $this->subject_id = $co->subject_id;
        $this->co_code = $co->co_code;
        $this->description = $co->description;
        $this->is_active = $co->is_active;

        $this->isOpen = true;
    }

    public function store()
    {
        $this->validate();

        SubjectCo::updateOrCreate(['id' => $this->subject_co_id], [
            'subject_id' => $this->subject_id,
            'co_code' => $this->co_code,
            'description' => $this->description,
            'is_active' => $this->is_active,
        ]);

        session()->flash('message', $this->subject_co_id ? 'Course Outcome Updated Successfully.' : 'Course Outcome Created Successfully.');

        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->subject_co_id = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        SubjectCo::findOrFail($this->subject_co_id)->delete();
        session()->flash('message', 'Course Outcome Deleted Successfully.');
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
        $this->reset(['subject_co_id', 'subject_id', 'co_code', 'description', 'is_active']);
    }

    public function with(): array
    {
        return [
            'cos' => SubjectCo::with('subject')
                ->where('co_code', 'ilike', '%' . $this->search . '%')
                ->orWhereHas('subject', function ($query) {
                    $query->where('name', 'ilike', '%' . $this->search . '%')
                          ->orWhere('code', 'ilike', '%' . $this->search . '%');
                })
                ->orderBy('subject_id')
                ->orderBy('co_code', 'asc')
                ->paginate(10),
            'subjects' => Subject::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Master Data: Course Outcomes (COs)') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-6 text-gray-900">
                    <div class="flex justify-between items-center mb-6">
                        <div class="w-1/3">
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by CO Code or Subject..." class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                        </div>
                        <button wire:click="create" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            Add New Course Outcome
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
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Subject</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs w-24">CO Code</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs">Description</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs w-24">Status</th>
                                    <th class="bg-gray-100 sticky top-0 border-b border-gray-200 px-6 py-3 text-gray-600 font-bold tracking-wider uppercase text-xs w-32">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($cos as $co)
                                    <tr>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">
                                            <span class="font-bold text-gray-800">{{ $co->subject->name ?? 'N/A' }}</span>
                                            <span class="text-xs text-gray-500 block font-mono">{{ $co->subject->code ?? '' }}</span>
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 font-bold text-blue-700">{{ $co->co_code }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-sm text-gray-700">{{ $co->description }}</td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4">
                                            @if($co->is_active)
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Active</span>
                                            @else
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Inactive</span>
                                            @endif
                                        </td>
                                        <td class="border-dashed border-t border-gray-200 px-6 py-4 text-nowrap">
                                            <button wire:click="edit('{{ $co->id }}')" class="text-blue-600 hover:text-blue-900 mr-3">Edit</button>
                                            <button wire:click="confirmDelete('{{ $co->id }}')" class="text-red-600 hover:text-red-900">Delete</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="border-dashed border-t border-gray-200 px-6 py-4 text-center text-gray-500">No Course Outcomes found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-4">
                        {{ $cos->links() }}
                    </div>

                    <!-- Create/Edit Modal -->
                    <x-modal name="add-co" :show="$isOpen" focusable maxWidth="2xl">
                        <form wire:submit="store" class="p-6">
                            <h2 class="text-lg font-medium text-gray-900 mb-4 border-b pb-2">
                                {{ $subject_co_id ? 'Edit Course Outcome' : 'Create Course Outcome' }}
                            </h2>

                            <div class="mt-4">
                                <x-input-label for="subject_id" value="Select Subject" />
                                <div class="mt-1">
                                    <select wire:model="subject_id" id="subject_id" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" required>
                                        <option value="">-- Choose Subject --</option>
                                        @foreach($subjects as $subject)
                                            <option value="{{ $subject->id }}">[{{ $subject->code }}] {{ $subject->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <x-input-error :messages="$errors->get('subject_id')" class="mt-2" />
                            </div>

                            <div class="mt-4">
                                <x-input-label for="co_code" value="CO Code" />
                                <x-text-input wire:model="co_code" id="co_code" type="text" class="mt-1 block w-full uppercase" placeholder="e.g., CO1, CO2" required />
                                <p class="text-xs text-gray-500 mt-1">Short identifier used when entering CO-wise marks.</p>
                                <x-input-error :messages="$errors->get('co_code')" class="mt-2" />
                            </div>

                            <div class="mt-4">
                                <x-input-label for="description" value="Description" />
                                <textarea wire:model="description" id="description" rows="3" class="mt-1 block w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm" placeholder="e.g., Understand the basic principles of algorithms..."></textarea>
                                <x-input-error :messages="$errors->get('description')" class="mt-2" />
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
                                    {{ __('Save Outcome') }}
                                </x-primary-button>
                            </div>
                        </form>
                    </x-modal>

                    <!-- Delete Confirmation Modal -->
                    <x-modal name="confirm-co-deletion" :show="$confirmingDeletion" focusable>
                        <div class="p-6">
                            <h2 class="text-lg font-medium text-gray-900">
                                Are you sure you want to delete this Course Outcome?
                            </h2>

                            <p class="mt-1 text-sm text-gray-600">
                                This action cannot be undone. If marks have been entered against this CO, it may cause data inconsistencies.
                            </p>

                            <div class="mt-6 flex justify-end">
                                <x-secondary-button wire:click="$set('confirmingDeletion', false)">
                                    Cancel
                                </x-secondary-button>

                                <x-danger-button wire:click="delete" class="ms-3">
                                    Delete Course Outcome
                                </x-danger-button>
                            </div>
                        </div>
                    </x-modal>
                </div>
            </div>
        </div>
    </div>
