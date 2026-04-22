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

    public $ticketId;
    public $ticket;
    
    public $message = '';
    public $communication_medium = 'Support Portal Chat';
    public $status = '';

    public function mount($ticketId)
    {
        $this->ticketId = $ticketId;
        $this->loadTicket();
        $this->status = $this->ticket->status;
    }

    public function loadTicket()
    {
        $this->ticket = SupportTicket::with(['user', 'agent', 'messages.user'])->findOrFail($this->ticketId);
    }

    public function addMessage()
    {
        $this->validate([
            'message' => 'required|string',
            'communication_medium' => 'required|string',
            'status' => 'required|string|in:Open,In Progress,Resolved,Closed'
        ]);

        TicketMessage::create([
            'id' => \Illuminate\Support\Str::ulid(),
            'support_ticket_id' => $this->ticket->id,
            'user_id' => auth()->id(),
            'message' => $this->message,
            'communication_medium' => $this->communication_medium,
        ]);

        // Update ticket status or agent assignment
        if ($this->ticket->status !== $this->status) {
            $this->ticket->status = $this->status;
        }
        
        // Auto-assign to current agent if not assigned
        if (!$this->ticket->assigned_to && auth()->user()->hasRole('Helpline Desk')) {
            $this->ticket->assigned_to = auth()->id();
        }
        
        $this->ticket->save();

        session()->flash('success', 'Support logged successfully.');
        $this->message = '';
        $this->communication_medium = 'Support Portal Chat'; // Reset to default chat
        $this->loadTicket();
    }
}; ?>

<div>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.support.tickets') }}" wire:navigate class="text-gray-400 hover:text-gray-900 transition">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Resolve Ticket #') }}{{ $ticket->ticket_number }}
            </h2>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 flex flex-col lg:flex-row gap-6">

            {{-- Main Communication Panel --}}
            <div class="flex-1 space-y-6">
                
                @if (session()->has('success'))
                    <div class="bg-green-600 text-white px-6 py-3 shadow-sm font-bold text-sm flex items-center gap-2">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                        {{ session('success') }}
                    </div>
                @endif

                <div class="bg-white overflow-hidden shadow-sm">
                    <div class="p-6 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-indigo-600 uppercase tracking-widest mb-1 block">{{ $ticket->category }} ISSUE</span>
                            <h3 class="text-xl font-bold text-gray-900">{{ $ticket->subject }}</h3>
                        </div>
                        <span class="px-3 py-1 bg-yellow-100 text-yellow-800 rounded-full text-xs font-bold border border-yellow-200">
                            {{ $ticket->status }}
                        </span>
                    </div>

                    <div class="p-6 bg-white space-y-6 max-h-[500px] overflow-y-auto">
                        {{-- Original Ticket Description --}}
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 h-10 w-10 bg-indigo-100 rounded-full flex items-center justify-center font-bold text-indigo-700">
                                {{ strtoupper(substr($ticket->user->first_name, 0, 1)) }}
                            </div>
                            <div class="bg-gray-50 border border-gray-100 rounded-lg rounded-tl-none p-4 flex-1">
                                <div class="flex justify-between items-start mb-2">
                                    <span class="font-bold text-sm text-gray-900">{{ $ticket->user->first_name }} {{ $ticket->user->last_name }} <span class="text-xs text-gray-400 font-normal ml-1">(Student/Reporter)</span></span>
                                    <span class="text-xs text-gray-400 font-bold">{{ $ticket->created_at->format('d M, Y H:i') }}</span>
                                </div>
                                <p class="text-sm text-gray-700 whitespace-pre-wrap">{{ $ticket->description }}</p>
                            </div>
                        </div>

                        {{-- Replies/Logs --}}
                        @foreach($ticket->messages as $msg)
                            @php
                                $isStaff = $msg->user->hasRole('Helpline Desk') || $msg->user->hasRole('Exam Committee') || $msg->user->hasPermissionTo('manage-support-tickets');
                            @endphp
                            <div class="flex gap-4 {{ $isStaff ? 'flex-row-reverse' : '' }}">
                                <div class="flex-shrink-0 h-10 w-10 rounded-full flex items-center justify-center font-bold text-sm shadow-sm border {{ $isStaff ? 'bg-emerald-100 text-emerald-800 border-emerald-200' : 'bg-indigo-100 text-indigo-700 border-indigo-200' }}">
                                    {{ strtoupper(substr($msg->user->first_name, 0, 1)) }}{{ strtoupper(substr($msg->user->last_name ?? '', 0, 1)) }}
                                </div>
                                <div class="{{ $isStaff ? 'bg-emerald-50 border border-emerald-100 rounded-tr-none' : 'bg-gray-50 border border-gray-100 rounded-tl-none' }} rounded-lg p-4 flex-1">
                                    <div class="flex justify-between items-start mb-2">
                                        <span class="font-bold text-sm text-gray-900 {{ $isStaff && auth()->id() === $msg->user_id ? 'text-emerald-700' : '' }}">
                                            {{ $isStaff ? 'Helpline/Staff: ' : '' }}{{ $msg->user->first_name }} {{ $msg->user->last_name }}
                                        </span>
                                        <span class="text-xs text-gray-400 font-bold whitespace-nowrap ml-2">{{ $msg->created_at->format('d M, h:i A') }}</span>
                                    </div>
                                    <div class="mb-3">
                                        <span class="inline-block px-2 py-0.5 bg-white border border-gray-200 text-[10px] font-bold text-gray-500 uppercase rounded shadow-sm">
                                            VIA: {{ $msg->communication_medium }}
                                        </span>
                                    </div>
                                    <p class="text-sm text-gray-800 whitespace-pre-wrap font-medium leading-relaxed">{{ $msg->message }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Reply Box --}}
                    @if($ticket->status !== 'Closed')
                        <div class="px-6 py-5 bg-gray-50 border-t border-gray-200">
                            <form wire:submit.prevent="addMessage" class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Log Communication & Reply</label>
                                    <textarea wire:model="message" rows="4" class="w-full border-gray-300 shadow-sm focus:border-emerald-500 focus:ring-emerald-500 transition font-medium text-sm p-3" placeholder="Type response or log a manual interaction detail here..."></textarea>
                                    @error('message') <span class="text-red-500 text-xs mt-1 block font-bold">{{ $message }}</span> @enderror
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Interaction Medium</label>
                                        <select wire:model="communication_medium" class="w-full border-gray-300 font-bold text-sm text-gray-700 focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                                            <option value="Support Portal Chat">Portal Internal Chat (Sent to user)</option>
                                            <option value="Phone Call">Phone Call</option>
                                            <option value="Video Call (G-Meet/Zoom)">Video Call (G-Meet/Zoom)</option>
                                            <option value="One to One Meeting">One-to-One Physical Meeting</option>
                                            <option value="Email">External Email</option>
                                            <option value="Physical Letter">Physical Letter / Post</option>
                                            <option value="Automated Chatbot System">Bot Resolution</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-1">Update Ticket Status</label>
                                        <select wire:model="status" class="w-full border-gray-300 font-bold text-sm text-gray-700 focus:border-emerald-500 focus:ring-emerald-500 shadow-sm">
                                            <option value="Open">Open</option>
                                            <option value="In Progress">In Progress</option>
                                            <option value="Resolved">Resolved</option>
                                            <option value="Closed">Closed</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="flex justify-end pt-2">
                                    <button type="submit" class="inline-flex items-center px-6 py-2 bg-gray-900 border border-transparent font-bold text-xs text-white uppercase tracking-widest hover:bg-black active:bg-gray-900 focus:outline-none focus:border-gray-900 focus:ring ring-gray-300 disabled:opacity-25 transition ease-in-out duration-150 shadow-md">
                                        Append Log & Update
                                    </button>
                                </div>
                            </form>
                        </div>
                    @else
                        <div class="px-6 py-5 bg-gray-100 border-t border-gray-200 text-center">
                            <svg class="h-6 w-6 text-gray-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            <p class="text-sm font-bold text-gray-500 uppercase tracking-widest">This ticket is permanently closed.</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Sidebar Meta Info --}}
            <div class="w-full lg:w-1/3 space-y-6">
                <div class="bg-white shadow-sm overflow-hidden text-sm">
                    <div class="px-6 py-4 bg-gray-800 text-white font-bold uppercase tracking-wider text-xs flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Ticket Intelligence
                    </div>
                    <div class="p-6 space-y-4 font-medium text-gray-800">
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-gray-400 mb-0.5">Priority Escalation level</span>
                            @php
                                $pColorsInfo = ['Critical' => 'text-red-600', 'High' => 'text-orange-500', 'Medium' => 'text-blue-500', 'Low' => 'text-gray-500'];
                            @endphp
                            <span class="font-black text-lg {{ $pColorsInfo[$ticket->priority] ?? 'text-gray-900' }}">{{ $ticket->priority }}</span>
                        </div>
                        <hr class="border-gray-100">
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-gray-400 mb-0.5">Contact Number Attached</span>
                            <span class="font-bold">{{ $ticket->contact_number ?? 'Not Provided' }}</span>
                        </div>
                        <hr class="border-gray-100">
                        <div>
                            <span class="block text-[10px] uppercase font-bold text-gray-400 mb-0.5">Assigned Agent</span>
                            @if($ticket->assigned_to)
                                <div class="font-bold text-indigo-700 flex items-center gap-1.5 mt-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                    {{ $ticket->agent->first_name }} {{ $ticket->agent->last_name }}
                                </div>
                            @else
                                <span class="font-bold text-red-500 italic">Unassigned awaiting pickup</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
