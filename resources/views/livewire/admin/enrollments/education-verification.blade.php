<?php

use App\Models\StudentEducation;
use App\Models\User;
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
    public $statusFilter = '0'; // 0 = Unverified, 1 = Verified, '' = All

    public function updatedSearch()
    {
        $this->resetPage();
    }

    public function updatedStatusFilter()
    {
        $this->resetPage();
    }

    public function verifyDocument($id)
    {
        $edu = StudentEducation::findOrFail($id);
        $edu->update(['is_verified' => true]);
        session()->flash('message', 'Document securely verified.');
    }

    public function unlockDocument($id)
    {
        $edu = StudentEducation::findOrFail($id);
        $edu->update(['is_verified' => false]);
        session()->flash('message', 'Document review restored to pending.');
    }

    public function with(): array
    {
        return [
            'educations' => StudentEducation::with(['user', 'qualification'])
                ->when($this->statusFilter !== '', function($q) {
                    $q->where('is_verified', $this->statusFilter === '1');
                })
                ->whereHas('user', function($q) {
                    $q->where('first_name', 'ilike', '%' . $this->search . '%')
                      ->orWhere('last_name', 'ilike', '%' . $this->search . '%')
                      ->orWhere('email', 'ilike', '%' . $this->search . '%');
                })
                ->orderBy('created_at', 'desc')
                ->paginate(15),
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
                <p class="text-white font-bold text-sm leading-none">Review Transcripts</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            {{-- Tools could go here if needed --}}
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
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Lookup student profiles by name or ID..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
                </div>
                <div class="w-full md:w-64">
                    <select wire:model.live="statusFilter" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium transition-all">
                        <option value="">Show All Files</option>
                        <option value="0">Awaiting Verification</option>
                        <option value="1">Checked & Secured</option>
                    </select>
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
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Student Basic Info</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Prior Studies</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Attachments</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Evaluation</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Commands</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($educations as $edu)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 flex-shrink-0 bg-blue-100 rounded-full flex items-center justify-center text-blue-700 font-bold text-sm shadow-sm border border-blue-200">
                                            {{ substr($edu->user->first_name, 0, 1) }}{{ $edu->user->last_name ? substr($edu->user->last_name, 0, 1) : '' }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-gray-900 leading-tight">{{ $edu->user->first_name }} {{ $edu->user->last_name }}</div>
                                            <div class="text-xs text-gray-500 font-medium tracking-wide mt-0.5">{{ $edu->user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-blue-900 leading-tight">{{ $edu->qualification->name }}</div>
                                    <div class="text-xs text-gray-500 mt-1.5 flex flex-col gap-0.5">
                                        <span><b class="text-gray-400">INSTITUTION:</b> {{ $edu->institution_name }} / {{ $edu->board_university }}</span>
                                        <span><b class="text-gray-400">ROLL NO:</b> {{ $edu->seat_no }} | <b class="text-blue-600">SCORE: {{ $edu->grade }}</b></span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($edu->marksheet_path)
                                        <a href="{{ Storage::url($edu->marksheet_path) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-50 text-gray-700 hover:text-blue-700 hover:bg-blue-50 border border-gray-200 rounded-lg text-xs font-bold transition-all shadow-sm">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            View Scan
                                        </a>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded border border-red-100 bg-red-50 text-[10px] uppercase font-bold text-red-600">
                                            Missing File
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($edu->is_verified)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            Secured
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-yellow-100 text-yellow-800">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                            Pending
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 pr-6 text-right whitespace-nowrap">
                                    @if(!$edu->is_verified)
                                        @if($edu->marksheet_path)
                                            <button wire:click="verifyDocument('{{ $edu->id }}')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-gray-900 text-white hover:bg-gray-800 rounded-lg text-xs font-bold transition-all shadow-md mt-1">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                                Mark Valid
                                            </button>
                                        @endif
                                    @else
                                        <button wire:click="unlockDocument('{{ $edu->id }}')" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white text-gray-500 hover:text-red-600 border border-gray-200 hover:border-red-200 hover:bg-red-50 rounded-lg text-xs font-bold transition-all shadow-sm mt-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z" /></svg>
                                            Re-evaluate
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">There are no records requiring your attention right now.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($educations->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $educations->links() }}
                </div>
            @endif
        </div>
    </main>
</div>
