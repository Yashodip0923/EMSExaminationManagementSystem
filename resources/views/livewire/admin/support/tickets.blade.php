<?php

use App\Models\SupportTicket;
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
    public $filter_status = 'Open';
    public $filter_category = '';

    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterStatus() { $this->resetPage(); }
    public function updatedFilterCategory() { $this->resetPage(); }

    public function escalateToCommittee($id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $ticket->update([
            'category' => 'Exam',
            'priority' => 'High',
            'status' => 'In Progress'
        ]);
        
        \App\Models\TicketMessage::create([
            'id' => \Illuminate\Support\Str::ulid(),
            'support_ticket_id' => $ticket->id,
            'user_id' => auth()->id(),
            'message' => 'SYSTEM ALERT: Ticket has been escalated to Exam Committee and priority increased to High.',
            'communication_medium' => 'System Transfer',
        ]);

        session()->flash('message', 'Ticket escalated automatically.');
    }

    public function with(): array
    {
        return [
            'tickets' => SupportTicket::with(['user', 'agent'])
                ->when($this->search, function ($query) {
                    $query->where('ticket_number', 'ilike', '%' . $this->search . '%')
                          ->orWhere('subject', 'ilike', '%' . $this->search . '%')
                          ->orWhereHas('user', function($q) {
                              $q->where('first_name', 'ilike', '%' . $this->search . '%')
                                ->orWhere('last_name', 'ilike', '%' . $this->search . '%');
                          });
                })
                ->when($this->filter_status, function ($query) {
                    if ($this->filter_status !== 'All') {
                        $query->where('status', $this->filter_status);
                    }
                })
                ->when($this->filter_category, function ($query) {
                    $query->where('category', $this->filter_category);
                })
                ->orderByRaw("CASE status 
                    WHEN 'Open' THEN 1 
                    WHEN 'In Progress' THEN 2 
                    WHEN 'Resolved' THEN 3 
                    WHEN 'Closed' THEN 4 
                    ELSE 5 END")
                ->orderByRaw("CASE priority 
                    WHEN 'Critical' THEN 1 
                    WHEN 'High' THEN 2 
                    WHEN 'Medium' THEN 3 
                    WHEN 'Low' THEN 4 
                    ELSE 5 END")
                ->orderBy('created_at', 'desc')
                ->paginate(15)
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Manage Support Tickets</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">View and respond to issues submitted by users</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider hidden md:block">{{ now()->format('d M Y, h:i A') }}</span>
        </div>
    </header>

    <main class="p-5 space-y-4">

        @if (session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        {{-- Main Content Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            {{-- Filters Bar --}}
            <div class="p-4 border-b border-gray-100 flex flex-col md:flex-row gap-4 justify-between bg-gray-50">
                <div class="relative w-full md:max-w-md">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text"
                           placeholder="Search tickets by subject, ID, or user name..."
                           class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-100 focus:border-blue-400 outline-none transition-all">
                </div>
                
                <div class="flex flex-wrap gap-3 items-center">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-gray-500">Category:</span>
                        <select wire:model.live="filter_category" class="border-gray-200 rounded-lg text-sm py-1.5 focus:border-blue-500 focus:ring-blue-500 bg-white">
                            <option value="">All Categories</option>
                            <option value="General">General</option>
                            <option value="Exam">Exam Details</option>
                            <option value="Admissions">Admissions</option>
                            <option value="Technical">Technical</option>
                        </select>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-gray-500">Status:</span>
                        <select wire:model.live="filter_status" class="border-gray-200 rounded-lg text-sm py-1.5 focus:border-blue-500 focus:ring-blue-500 bg-white">
                            <option value="All">All Statuses</option>
                            <option value="Open">Open</option>
                            <option value="In Progress">In Progress</option>
                            <option value="Resolved">Resolved</option>
                            <option value="Closed">Closed</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-black text-gray-400 uppercase tracking-wider">Ticket ID & Subject</th>
                            <th class="px-5 py-3 text-left text-xs font-black text-gray-400 uppercase tracking-wider">Submitted By</th>
                            <th class="px-5 py-3 text-center text-xs font-black text-gray-400 uppercase tracking-wider">Category & Priority</th>
                            <th class="px-5 py-3 text-center text-xs font-black text-gray-400 uppercase tracking-wider">Status & Timeline</th>
                            <th class="px-5 py-3 text-right text-xs font-black text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($tickets as $ticket)
                            <tr class="hover:bg-blue-50/30 transition">
                                <td class="px-5 py-4">
                                    <div class="flex flex-col">
                                        <a href="{{ route('admin.support.ticket-view', $ticket->id) }}" wire:navigate class="text-xs font-bold text-blue-600 hover:underline">
                                            #{{ $ticket->ticket_number }}
                                        </a>
                                        <span class="text-sm font-bold text-gray-900 mt-1">
                                            {{ $ticket->subject }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="text-sm font-bold text-gray-900">{{ optional($ticket->user)->first_name }} {{ optional($ticket->user)->last_name }}</div>
                                    <div class="text-xs text-gray-500 mt-0.5">{{ optional($ticket->user)->email ?? 'Unknown User' }}</div>
                                    @if($ticket->contact_number)
                                        <div class="text-xs text-gray-500 mt-1 flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                            {{ $ticket->contact_number }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    <div class="text-xs font-bold text-gray-500 mb-1.5">{{ $ticket->category }}</div>
                                    @php
                                        $pColors = [
                                            'Critical' => 'bg-red-100 text-red-700',
                                            'High' => 'bg-orange-100 text-orange-700',
                                            'Medium' => 'bg-blue-100 text-blue-700',
                                            'Low' => 'bg-gray-100 text-gray-600'
                                        ];
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $pColors[$ticket->priority] ?? 'bg-gray-100' }}">
                                        {{ $ticket->priority }} Priority
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-center">
                                    @php
                                        $sColors = [
                                            'Open' => 'text-red-700 bg-red-50 border-red-200',
                                            'In Progress' => 'text-blue-700 bg-blue-50 border-blue-200',
                                            'Resolved' => 'text-green-700 bg-green-50 border-green-200',
                                            'Closed' => 'text-gray-500 bg-gray-50 border-gray-200'
                                        ];
                                    @endphp
                                    <div class="inline-flex items-center px-3 py-1 rounded-lg border {{ $sColors[$ticket->status] ?? 'text-gray-900 bg-gray-50' }}">
                                        <span class="text-xs font-bold">{{ $ticket->status }}</span>
                                    </div>
                                    <div class="text-xs text-gray-500 mt-1.5">{{ $ticket->created_at->diffForHumans() }}</div>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap text-right space-x-2">
                                    @if($ticket->category !== 'Exam' && $ticket->status !== 'Closed')
                                        <button wire:click="escalateToCommittee('{{ $ticket->id }}')" title="Escalate to Exam Committee"
                                                class="px-3 py-1.5 bg-red-50 text-red-700 border border-red-200 rounded-lg text-sm font-bold transition-all hover:bg-red-600 hover:text-white">
                                            Escalate
                                        </button>
                                    @endif
                                    <a href="{{ route('admin.support.ticket-view', $ticket->id) }}" wire:navigate
                                       class="px-3 py-1.5 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg text-sm font-bold transition-all hover:bg-blue-600 hover:text-white inline-block">
                                        View Ticket
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No tickets found.</p>
                                        <p class="text-xs text-gray-400 mt-1">There are no support requests matching your current filters.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-gray-100 flex justify-end bg-gray-50">
                {{ $tickets->links() }}
            </div>
        </div>
    </main>
</div>
