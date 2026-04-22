<?php

use App\Models\AuthorizedMachine;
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
    public $mac_address = '';
    public $ip_address = '';
    public $device_name = '';
    public $is_active = true;
    public $machine_id;
    public $isFormOpen = false;
    public $search = '';

    public function create()
    {
        $this->resetForm();
        $this->isFormOpen = true;
    }

    public function resetForm()
    {
        $this->user_id = '';
        $this->mac_address = '';
        $this->ip_address = '';
        $this->device_name = '';
        $this->is_active = true;
        $this->machine_id = null;
    }

    public function save()
    {
        $this->validate([
            'user_id' => 'required|exists:users,id',
            'mac_address' => 'required',
            'device_name' => 'required',
        ]);

        AuthorizedMachine::updateOrCreate(
            ['id' => $this->machine_id],
            [
                'user_id' => $this->user_id,
                'mac_address' => $this->mac_address,
                'ip_address' => $this->ip_address,
                'device_name' => $this->device_name,
                'is_active' => false,
                'approval_status' => 'Pending Approval',
                'created_by' => auth()->id(),
            ]
        );

        session()->flash('message', 'Request sent to Principal for approval.');
        $this->isFormOpen = false;
        $this->resetForm();
    }

    public function edit($id)
    {
        $machine = AuthorizedMachine::findOrFail($id);
        $this->machine_id = $machine->id;
        $this->user_id = $machine->user_id;
        $this->mac_address = $machine->mac_address;
        $this->ip_address = $machine->ip_address;
        $this->device_name = $machine->device_name;
        $this->is_active = $machine->is_active;
        $this->isFormOpen = true;
    }

    public function toggleStatus($id)
    {
        $machine = AuthorizedMachine::findOrFail($id);
        $machine->update([
            'approval_status' => 'Pending Toggle',
            'approval_notes' => 'Admin requested status change to ' . ($machine->is_active ? 'Suspended' : 'Active')
        ]);
        session()->flash('message', 'Status change request sent to Principal.');
    }

    public function delete($id)
    {
        $machine = AuthorizedMachine::findOrFail($id);
        $machine->update(['approval_status' => 'Pending Removal']);
        session()->flash('message', 'Removal request sent to Principal.');
    }

    public function with(): array
    {
        return [
            'users' => User::orderBy('name')->get(),
            'machines' => AuthorizedMachine::with('user')
                ->whereHas('user', function($q) {
                    $q->where('name', 'ilike', "%{$this->search}%");
                })
                ->orWhere('device_name', 'ilike', "%{$this->search}%")
                ->orWhere('mac_address', 'ilike', "%{$this->search}%")
                ->paginate(15),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-black text-2xl text-gray-900 leading-tight tracking-tighter uppercase italic">
            {{ __('Security: Authorized Terminals') }}
        </h2>
    </x-slot>

    <div class="py-12 bg-gray-50/50">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm border border-gray-100">
                <div class="p-8">
                    
                    <div class="flex flex-col md:flex-row justify-between items-center gap-4 mb-10">
                        <div class="relative w-full md:w-96">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search user, device or MAC..." class="pl-10 w-full border-gray-200 focus:ring-blue-500 focus:border-blue-500 shadow-sm transition">
                        </div>
                        <button wire:click="create" class="w-full md:w-auto bg-blue-600 text-white font-bold py-3 px-8 shadow-sm hover:bg-blue-700 transition transform active:scale-95 flex items-center justify-center">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            Authorize New Device
                        </button>
                    </div>

                    @if (session()->has('message'))
                        <div class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                            <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span class="font-bold">{{ session('message') }}</span>
                        </div>
                    @endif

                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-gray-900 text-white">
                                    <th class="px-6 py-4 font-bold uppercase text-xs tracking-widest">User</th>
                                    <th class="px-6 py-4 font-bold uppercase text-xs tracking-widest">Device Details</th>
                                    <th class="px-6 py-4 font-bold uppercase text-xs tracking-widest text-center">Status</th>
                                    <th class="px-6 py-4 font-bold uppercase text-xs tracking-widest text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($machines as $machine)
                                    <tr class="hover:bg-gray-50 transition border-l-4 border-transparent hover:border-red-500">
                                        <td class="px-6 py-6">
                                            <div class="flex items-center">
                                                <div class="h-12 w-12 bg-blue-100 flex items-center justify-center text-blue-600 font-bold">
                                                    {{ substr($machine->user->name, 0, 1) }}
                                                </div>
                                                <div class="ml-4">
                                                    <div class="text-base font-bold text-gray-900">{{ $machine->user->name }}</div>
                                                    <div class="text-xs text-gray-400">{{ $machine->user->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-6">
                                            <div class="flex items-center space-x-2">
                                                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                                </svg>
                                                <span class="text-sm font-bold text-gray-800">{{ $machine->device_name }}</span>
                                            </div>
                                            <div class="mt-2 flex flex-wrap gap-2">
                                                <span class="text-[10px] bg-gray-100 px-2 py-0.5 border border-gray-200 font-mono text-gray-600">
                                                    MAC: {{ $machine->mac_address }}
                                                </span>
                                                @if($machine->ip_address)
                                                    <span class="text-[10px] bg-gray-100 px-2 py-0.5 border border-gray-200 font-mono text-gray-600">
                                                        IP: {{ $machine->ip_address }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-6 py-6 text-center">
                                            @if($machine->approval_status === 'Approved')
                                                <button wire:click="toggleStatus('{{ $machine->id }}')" class="px-4 py-1.5 text-[10px] font-bold uppercase tracking-tighter border-2 transition-all {{ $machine->is_active ? 'bg-green-50 text-green-700 border-green-100 hover:bg-green-100' : 'bg-red-50 text-red-700 border-red-100 hover:bg-red-100' }}">
                                                    {{ $machine->is_active ? 'Authorized' : 'Suspended' }}
                                                </button>
                                            @else
                                                <span class="px-4 py-1.5 text-[10px] font-black uppercase tracking-tighter border-2 bg-yellow-50 text-yellow-700 border-yellow-100 animate-pulse">
                                                    {{ $machine->approval_status }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-6 text-right whitespace-nowrap">
                                            <button wire:click="edit('{{ $machine->id }}')" class="bg-gray-100 hover:bg-gray-200 text-gray-800 p-2 transition mr-2">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.172-1.172a4 4 0 115.656 5.656L12 17l-4 1 1-4 9.707-9.707z"></path>
                                                </svg>
                                            </button>
                                            <button wire:click="delete('{{ $machine->id }}')" wire:confirm="Revoke this device authorization?" class="bg-red-50 hover:bg-red-100 text-red-600 p-2 transition">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-16 text-center text-gray-500 italic bg-gray-50">No authorized machines found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-8">
                        {{ $machines->links() }}
                    </div>

                    <!-- Machine Modal -->
                    <x-modal name="machine-modal" :show="$isFormOpen" maxWidth="lg">
                        <div class="p-10">
                            <h2 class="text-3xl font-bold text-gray-900 mb-2">
                                {{ $machine_id ? 'Update Authorization' : 'Authorize Machine' }}
                            </h2>
                            <p class="text-sm text-gray-500 mb-8 font-medium">Link a physical device to a user account for secure marks entry.</p>

                            <div class="space-y-6">
                                <div>
                                    <x-input-label value="Subject User" />
                                    <select wire:model="user_id" class="w-full border-gray-200 shadow-sm focus:ring-blue-500 focus:border-blue-500 mt-1">
                                        <option value="">-- Choose User --</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                    <x-input-error :messages="$errors->get('user_id')" class="mt-2" />
                                </div>

                                <div>
                                    <x-input-label value="Device Name" />
                                    <x-text-input wire:model="device_name" type="text" class="w-full mt-1 border-gray-200 " placeholder="e.g. Dell Latitude Lab 1" />
                                    <x-input-error :messages="$errors->get('device_name')" class="mt-2" />
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <div>
                                        <x-input-label value="MAC Address" />
                                        <x-text-input wire:model="mac_address" type="text" class="w-full mt-1 border-gray-200 font-mono uppercase" placeholder="XX:XX:XX:XX:XX:XX" />
                                        <x-input-error :messages="$errors->get('mac_address')" class="mt-2" />
                                    </div>
                                    <div>
                                        <x-input-label value="IP Address (Optional)" />
                                        <x-text-input wire:model="ip_address" type="text" class="w-full mt-1 border-gray-200 font-mono" placeholder="192.168.1.1" />
                                        <x-input-error :messages="$errors->get('ip_address')" class="mt-2" />
                                    </div>
                                </div>

                                <div class="flex items-center space-x-3 p-4 bg-gray-50 border border-dashed">
                                    <input type="checkbox" wire:model="is_active" id="is_active" class="text-blue-600 focus:ring-blue-500 border-gray-300">
                                    <label for="is_active" class="text-sm font-bold text-gray-700 cursor-pointer">Immediately activate this device authorization</label>
                                </div>
                            </div>

                            <div class="mt-12 flex justify-end gap-4">
                                <x-secondary-button wire:click="$set('isFormOpen', false)" class="px-10">
                                    Abort
                                </x-secondary-button>
                                <button wire:click="save" class="bg-gray-900 text-white font-bold px-10 py-3 shadow-sm hover:bg-gray-800 transition transform active:scale-95">
                                    Commit Authorization
                                </button>
                            </div>
                        </div>
                    </x-modal>

                </div>
            </div>
        </div>
    </div>
</div>
