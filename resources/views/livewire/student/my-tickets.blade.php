<?php

use App\Models\SupportTicket;
use App\Models\TicketMessage;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public $tickets = [];
    public $activeTicketId = null;
    public $activeTicket = null;
    public $message = '';

    public function mount()
    {
        $this->loadTickets();
    }

    public function loadTickets()
    {
        $this->tickets = SupportTicket::where('user_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();
            
        // Reload active ticket if open
        if ($this->activeTicketId) {
            $this->selectTicket($this->activeTicketId);
        }
    }

    public function selectTicket($id)
    {
        $this->activeTicketId = $id;
        $this->activeTicket = SupportTicket::with(['agent', 'messages.user'])->findOrFail($id);
    }

    public function sendMessage()
    {
        $this->validate(['message' => 'required|string']);

        TicketMessage::create([
            'id' => \Illuminate\Support\Str::ulid(),
            'support_ticket_id' => $this->activeTicket->id,
            'user_id' => auth()->id(),
            'message' => $this->message,
            'communication_medium' => 'Support Portal Chat', // Default
        ]);

        $this->message = '';
        $this->loadTickets(); // Refresh chat
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('My Support Tracking') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 flex flex-col lg:flex-row gap-6 h-[800px] overflow-hidden">

            {{-- Sidebar List of Tickets --}}
            <div class="w-full lg:w-1/3 bg-white shadow-sm overflow-hidden flex flex-col h-full border border-gray-100">
                <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center gap-2">
                    <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    <h3 class="font-bold text-gray-800 tracking-wider text-sm uppercase">My Tickets</h3>
                </div>
                
                <div class="flex-1 overflow-y-auto w-full p-2 space-y-2">
                    @forelse($tickets as $ticket)
                        <button wire:click="selectTicket('{{ $ticket->id }}')" class="w-full text-left p-4 rounded-lg border focus:outline-none transition-colors {{ $activeTicketId === $ticket->id ? 'border-indigo-400 bg-indigo-50 shadow-sm' : 'border-gray-100 hover:bg-gray-50' }}">
                            <div class="flex justify-between items-start mb-1">
                                <span class="text-xs font-black tracking-widest text-indigo-700">#{{ $ticket->ticket_number }}</span>
                                @php
                                    $sColors = [
                                        'Open' => 'text-red-600',
                                        'In Progress' => 'text-blue-600',
                                        'Resolved' => 'text-green-600',
                                        'Closed' => 'text-gray-400'
                                    ];
                                @endphp
                                <span class="text-[10px] uppercase font-bold {{ $sColors[$ticket->status] ?? 'text-gray-500' }}">{{ $ticket->status }}</span>
                            </div>
                            <div class="font-bold text-sm text-gray-900 line-clamp-1">{{ $ticket->subject }}</div>
                            <div class="text-[11px] text-gray-500 font-medium mt-1">{{ $ticket->created_at->format('d M, Y') }}</div>
                        </button>
                    @empty
                        <div class="text-center p-8 text-sm text-gray-500 font-bold uppercase tracking-widest">
                            No active queries found.
                            <br><small class="text-gray-400 font-medium lowercase">Use the floating HelpBot to create one.</small>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- Main Chat/Resolution Area --}}
            <div class="w-full lg:w-2/3 bg-white shadow-sm flex flex-col h-full border border-gray-100">
                @if($activeTicket)
                    {{-- Header --}}
                    <div class="px-6 py-4 bg-white border-b border-gray-100 flex items-center justify-between z-10">
                        <div>
                            <span class="text-[10px] bg-gray-100 border border-gray-200 uppercase tracking-widest font-black text-gray-600 px-2 py-0.5 rounded mr-2">{{ $activeTicket->category }}</span>
                            <h3 class="font-bold text-gray-900 text-lg inline-block">{{ $activeTicket->subject }}</h3>
                        </div>
                        @if($activeTicket->assigned_to)
                            <div class="flex items-center gap-2 text-right">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest hidden md:inline">Assigned To:</span>
                                <span class="bg-indigo-100 text-indigo-800 text-xs font-bold px-2 py-0.5 rounded shadow-sm border border-indigo-200">📞 {{ optional($activeTicket->agent)->first_name }} (Agent)</span>
                            </div>
                        @else
                            <span class="bg-yellow-100 text-yellow-800 text-[10px] font-bold px-2 py-0.5 rounded shadow-sm border border-yellow-200 uppercase tracking-widest">Waiting for Agent</span>
                        @endif
                    </div>
                    
                    {{-- Messages --}}
                    <div class="flex-1 overflow-y-auto p-6 space-y-6 bg-gray-50">
                        
                        {{-- Root Description --}}
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 h-8 w-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs uppercase shadow-sm border border-blue-200">
                                ME
                            </div>
                            <div class="bg-white border border-gray-200 shadow-sm rounded-lg rounded-tl-none p-4 max-w-[85%]">
                                <div class="mb-2 text-xs text-blue-500 font-bold tracking-wider uppercase">Initial Query Ticket</div>
                                <div class="text-sm font-medium text-gray-800 whitespace-pre-wrap">{{ $activeTicket->description }}</div>
                                <div class="mt-2 text-[10px] text-gray-400 font-bold uppercase tracking-widest">{{ $activeTicket->created_at->format('d M h:i A') }}</div>
                            </div>
                        </div>

                        {{-- Logs --}}
                        @foreach($activeTicket->messages as $msg)
                            @php
                                $isMe = $msg->user_id === auth()->id();
                            @endphp
                            <div class="flex gap-4 {{ $isMe ? '' : 'flex-row-reverse' }}">
                                <div class="flex-shrink-0 h-8 w-8 rounded-full flex items-center justify-center font-bold text-xs uppercase shadow-sm border {{ $isMe ? 'bg-blue-100 text-blue-700 border-blue-200' : 'bg-green-100 text-emerald-800 border-green-200' }}">
                                    {{ $isMe ? 'ME' : 'Dsk' }}
                                </div>
                                <div class="bg-white border text-sm font-medium text-gray-800 border-gray-200 shadow-sm rounded-lg p-4 max-w-[85%] {{ $isMe ? 'rounded-tl-none' : 'rounded-tr-none' }}">
                                    <div class="mb-1 flex items-center justify-between gap-4">
                                        <span class="text-xs {{ $isMe ? 'text-blue-600' : 'text-emerald-700' }} font-bold tracking-wider capitalize">
                                            {{ $isMe ? 'Me' : $msg->user->first_name . ' (Agent via ' . $msg->communication_medium . ')' }}
                                        </span>
                                    </div>
                                    <div class="whitespace-pre-wrap leading-relaxed">{{ $msg->message }}</div>
                                    <div class="mt-2 text-[10px] text-gray-400 font-bold uppercase tracking-widest text-right">{{ $msg->created_at->format('d M h:i A') }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                
                    {{-- Input / Compose --}}
                    @if($activeTicket->status !== 'Closed')
                    <div class="p-4 bg-white border-t border-gray-200 z-10 flex-shrink-0">
                        <form wire:submit.prevent="sendMessage" class="flex gap-3">
                            <textarea wire:model="message" rows="2" class="w-full text-sm font-medium border-gray-300 rounded-lg shadow-sm focus:border-indigo-500 focus:ring focus:ring-indigo-200 transition-shadow p-3 resize-none" placeholder="Type your reply or additional context..." required></textarea>
                            <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg px-6 flex items-center justify-center shadow-md hover:shadow-lg transition transition-transform active:scale-95 group">
                                <svg class="w-6 h-6 transform group-hover:translate-x-1 group-hover:-translate-y-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path></svg>
                            </button>
                        </form>
                    </div>
                    @else
                        <div class="p-6 bg-gray-50 border-t border-gray-200 text-center text-sm font-bold tracking-widest uppercase text-gray-400 flex items-center justify-center gap-2">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path></svg>
                            This query has been permanently closed
                        </div>
                    @endif

                @else
                    <div class="flex-1 flex flex-col items-center justify-center bg-gray-50 border-gray-100 text-gray-400 p-8 text-center space-y-4">
                        <svg class="w-24 h-24 mb-4 text-gray-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z"></path></svg>
                        <h4 class="text-xl font-bold text-gray-600">No Ticket Selected</h4>
                        <p class="text-sm font-medium">Select a ticket from the left sidebar to view interaction logs, communicate with the Helpline Desk, and track resolutions.</p>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>
