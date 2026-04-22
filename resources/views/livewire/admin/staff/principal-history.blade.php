<?php

use App\Models\AcademicYear;
use App\Models\PrincipalHistory;
use App\Models\User;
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

    public $user_id = '';
    public $academic_year_id = '';
    public $start_date = '';
    public $end_date = '';
    public $is_active = true;
    public $history_id;
    public $isFormOpen = false;

    public function create()
    {
        $this->resetForm();
        $this->isFormOpen = true;
    }

    public function resetForm()
    {
        $this->user_id = '';
        $this->academic_year_id = '';
        $this->start_date = '';
        $this->end_date = '';
        $this->is_active = true;
        $this->history_id = null;
    }

    public function save()
    {
        $this->validate([
            'user_id' => 'required|exists:users,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'start_date' => 'required|date',
        ]);

        PrincipalHistory::updateOrCreate(
            ['id' => $this->history_id],
            [
                'user_id' => $this->user_id,
                'academic_year_id' => $this->academic_year_id,
                'start_date' => $this->start_date,
                'end_date' => $this->end_date ?: null,
                'is_active' => $this->is_active,
                'assigned_by' => auth()->id(),
            ]
        );

        session()->flash('message', $this->history_id ? 'History Updated!' : 'Principal Assigned!');
        $this->isFormOpen = false;
        $this->resetForm();
    }

    public function edit($id)
    {
        $history = PrincipalHistory::findOrFail($id);
        $this->history_id = $history->id;
        $this->user_id = $history->user_id;
        $this->academic_year_id = $history->academic_year_id;
        $this->start_date = $history->start_date;
        $this->end_date = $history->end_date;
        $this->is_active = $history->is_active;
        $this->isFormOpen = true;
    }

    public function delete($id)
    {
        PrincipalHistory::findOrFail($id)->delete();
        session()->flash('message', 'Principal History Entry Deleted.');
    }

    public function with(): array
    {
        return [
            'users' => User::orderBy('name')->get(),
            'academicYears' => AcademicYear::orderBy('start_date', 'desc')->get(),
            'histories' => PrincipalHistory::with(['user', 'academicYear', 'assigner'])
                ->orderBy('start_date', 'desc')
                ->paginate(15),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Staff Management: Principal History') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-6 text-gray-900 text-center">
                    
                    <div class="mb-8 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-gray-700 uppercase tracking-widest">Historical Principal Records</h3>
                        <button wire:click="create" class="bg-black text-white font-bold py-2 px-6 shadow hover:bg-gray-800 transition transform active:scale-95">
                            Assign New Principal
                        </button>
                    </div>

                    @if (session()->has('message'))
                        <div class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            {{ session('message') }}
                        </div>
                    @endif

                    <div class="overflow-x-auto border">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th class="px-6 py-4 font-bold uppercase text-xs">Principal Name</th>
                                    <th class="px-6 py-4 font-bold uppercase text-xs">Academic Year</th>
                                    <th class="px-6 py-4 font-bold uppercase text-xs">Tenure</th>
                                    <th class="px-6 py-4 font-bold uppercase text-xs text-center">Status</th>
                                    <th class="px-6 py-4 font-bold uppercase text-xs text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @forelse($histories as $history)
                                    <tr class="hover:bg-gray-50 transition">
                                        <td class="px-6 py-4 font-bold text-gray-900">{{ $history->user->name }}</td>
                                        <td class="px-6 py-4 font-medium text-gray-600">{{ $history->academicYear->title }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-500">
                                            {{ $history->start_date }} 
                                            <span class="mx-2 font-bold text-gray-400">→</span> 
                                            {{ $history->end_date ?: 'Present' }}
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-2 py-1 text-[10px] font-bold uppercase border {{ $history->is_active ? 'bg-green-50 text-green-700 border-green-200' : 'bg-gray-100 text-gray-600 border-gray-200' }}">
                                                {{ $history->is_active ? 'Active' : 'Past' }}
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <button wire:click="edit('{{ $history->id }}')" class="text-blue-600 hover:underline font-bold mr-4">Edit</button>
                                            <button wire:click="delete('{{ $history->id }}')" wire:confirm="Remove this history record?" class="text-red-600 hover:underline font-bold">Delete</button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-8 text-center text-gray-400 italic">No records found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $histories->links() }}
                    </div>

                    <!-- Modal -->
                    <x-modal name="history-modal" :show="$isFormOpen" maxWidth="md">
                        <div class="p-8">
                            <h2 class="text-xl font-bold mb-6">Principal Assignment</h2>

                            <div class="space-y-4 text-left">
                                <div>
                                    <x-input-label value="User (Principal)" />
                                    <select wire:model="user_id" class="w-full border-gray-300 shadow-sm">
                                        <option value="">-- Select --</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('user_id')" />
                                </div>

                                <div>
                                    <x-input-label value="Academic Year" />
                                    <select wire:model="academic_year_id" class="w-full border-gray-300 shadow-sm">
                                        <option value="">-- Select --</option>
                                        @foreach($academicYears as $ay)
                                            <option value="{{ $ay->id }}">{{ $ay->title }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('academic_year_id')" />
                                </div>

                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <x-input-label value="Start Date" />
                                        <x-text-input wire:model="start_date" type="date" class="w-full" />
                                        <x-input-error :messages="$errors->get('start_date')" />
                                    </div>
                                    <div>
                                        <x-input-label value="End Date (Optional)" />
                                        <x-text-input wire:model="end_date" type="date" class="w-full" />
                                    </div>
                                </div>

                                <div class="flex items-center space-x-2 mt-4">
                                    <input type="checkbox" wire:model="is_active" id="is_active_h" class="border-gray-300">
                                    <label for="is_active_h" class="text-sm font-bold text-gray-700">Currently in Office</label>
                                </div>
                            </div>

                            <div class="mt-8 flex justify-end gap-2">
                                <x-secondary-button wire:click="$set('isFormOpen', false)">Close</x-secondary-button>
                                <button wire:click="save" class="bg-black text-white font-bold px-6 py-2 shadow transition active:scale-95">Save Record</button>
                            </div>
                        </div>
                    </x-modal>

                </div>
            </div>
        </div>
    </div>
</div>
