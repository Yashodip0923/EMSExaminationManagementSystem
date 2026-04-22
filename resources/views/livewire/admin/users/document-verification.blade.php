<?php

use App\Models\UserDocument;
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
    public $statusFilter = 'Pending';
    public $confirmingAction = false;
    public $selectedDocId;
    public $actionType; // 'Verify' or 'Reject'

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function confirmAction($id, $type)
    {
        $this->selectedDocId = $id;
        $this->actionType = $type;
        $this->confirmingAction = true;
    }

    public function processAction()
    {
        $doc = UserDocument::findOrFail($this->selectedDocId);
        
        if ($this->actionType === 'Verify') {
            $doc->update([
                'verification_status' => 'Verified',
                'verified_by' => auth()->id(),
            ]);
            session()->flash('message', 'Document marked as Verified.');
        } else {
            $doc->update([
                'verification_status' => 'Rejected',
                'verified_by' => auth()->id(),
            ]);
            session()->flash('message', 'Document marked as Rejected.');
        }

        $this->confirmingAction = false;
    }

    public function with(): array
    {
        return [
            'documents' => UserDocument::with(['user', 'documentType', 'verifier'])
                ->when($this->statusFilter, function($q) {
                    $q->where('verification_status', $this->statusFilter);
                })
                ->whereHas('user', function($q) {
                    $q->where('name', 'ilike', '%' . $this->search . '%')
                      ->orWhere('email', 'ilike', '%' . $this->search . '%');
                })
                ->orderBy('created_at', 'desc')
                ->paginate(15),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('User Document Verification') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-6 text-gray-900">
                    
                    <div class="flex flex-col md:flex-row justify-between mb-8 gap-4">
                        <div class="flex-1">
                            <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by User Name or Email..." class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm py-2">
                        </div>
                        <div class="w-full md:w-48">
                            <select wire:model.live="statusFilter" class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm py-2">
                                <option value="">All Statuses</option>
                                <option value="Pending">Pending</option>
                                <option value="Verified">Verified</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                        </div>
                    </div>

                    @if (session()->has('message'))
                        <div class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4 mb-6 shadow-sm -r flex items-center" role="alert">
                            <svg class="w-5 h-5 mr-3" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                            </svg>
                            <p class="font-bold">{{ session('message') }}</p>
                        </div>
                    @endif

                    <div class="overflow-hidden border border-gray-100 shadow-sm">
                        <table class="w-full text-left bg-white">
                            <thead class="bg-gray-50 border-b border-gray-200">
                                <tr>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider">User Information</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Document Detail</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Status</th>
                                    <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-wider text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($documents as $doc)
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center">
                                                <div class="h-10 w-10 flex-shrink-0 bg-blue-100 rounded-full flex items-center justify-center text-blue-700 font-bold border border-blue-200">
                                                    {{ strtoupper(substr($doc->user->name, 0, 1)) }}
                                                </div>
                                                <div class="ml-4">
                                                    <div class="text-sm font-bold text-gray-900">{{ $doc->user->name }}</div>
                                                    <div class="text-xs text-gray-500 font-mono">{{ $doc->user->email }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <div class="inline-block text-left">
                                                <span class="text-sm font-bold text-gray-700 px-2 py-0.5 bg-gray-100 border border-gray-200 uppercase tracking-tighter">{{ $doc->documentType->name }}</span>
                                                <div class="mt-1">
                                                    <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank" class="text-blue-600 hover:text-blue-900 text-xs font-bold flex items-center">
                                                        <svg class="w-3.5 h-3.5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                        </svg>
                                                        View Document
                                                    </a>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            @php
                                                $statusClasses = [
                                                    'Pending' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                                                    'Verified' => 'bg-green-100 text-green-800 border-green-200',
                                                    'Rejected' => 'bg-red-100 text-red-800 border-red-200',
                                                ];
                                            @endphp
                                            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border {{ $statusClasses[$doc->verification_status] ?? 'bg-gray-100 text-gray-800' }}">
                                                {{ $doc->verification_status }}
                                            </span>
                                            @if($doc->verifier)
                                                <div class="text-[10px] text-gray-400 mt-1 italic">By: {{ $doc->verifier->name }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-center text-nowrap">
                                            @if($doc->verification_status === 'Pending')
                                                <button wire:click="confirmAction('{{ $doc->id }}', 'Verify')" class="inline-flex items-center px-3 py-1 bg-green-100 text-green-700 hover:bg-green-200 transition-colors text-xs font-bold mr-2 border border-green-200">
                                                    Verify
                                                </button>
                                                <button wire:click="confirmAction('{{ $doc->id }}', 'Reject')" class="inline-flex items-center px-3 py-1 bg-red-100 text-red-700 hover:bg-red-200 transition-colors text-xs font-bold border border-red-200">
                                                    Reject
                                                </button>
                                            @else
                                                <span class="text-xs text-gray-400 italic">No actions available</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-20 text-center text-gray-500 bg-gray-50">
                                            <div class="flex flex-col items-center">
                                                <svg class="w-16 h-16 text-gray-200 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                </svg>
                                                <span class="text-lg font-bold">No documents found with the current filters.</span>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-6">
                        {{ $documents->links() }}
                    </div>

                    <!-- Action Confirmation Modal -->
                    <x-modal name="confirm-doc-action" :show="$confirmingAction" focusable maxWidth="md">
                        <div class="p-8 text-center">
                            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full {{ $this->actionType === 'Verify' ? 'bg-green-100 text-green-600' : 'bg-red-100 text-red-600' }} mb-4">
                                @if($this->actionType === 'Verify')
                                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                    </svg>
                                @else
                                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                @endif
                            </div>
                            
                            <h2 class="text-2xl font-bold text-gray-900 mb-2">
                                Confirm {{ $this->actionType }}
                            </h2>
                            <p class="text-gray-600 mb-8">
                                Are you sure you want to {{ strtolower($this->actionType) }} this document? 
                                <span class="block mt-2 font-bold text-gray-800">This action will be logged.</span>
                            </p>

                            <div class="flex justify-center gap-3">
                                <x-secondary-button wire:click="$set('confirmingAction', false)" class="px-6 py-2.5">
                                    Cancel
                                </x-secondary-button>

                                <button wire:click="processAction" class="inline-flex items-center px-8 py-2.5 {{ $this->actionType === 'Verify' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700' }} text-white font-bold shadow-sm transition-all transform active:scale-95">
                                    Yes, {{ $this->actionType }}
                                </button>
                            </div>
                        </div>
                    </x-modal>
                    
                </div>
            </div>
        </div>
    </div>
</div>
