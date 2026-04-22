<?php

use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use App\Models\Faq;
use App\Models\SupportTicket;

new class extends Component {
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public $isOpen = false;
    public $currentView = 'home'; // home, faqs, new_ticket
    
    public $faqs = [];
    public $searchFaq = '';

    // Ticket Form
    public $subject = '';
    public $description = '';
    public $category = 'General';
    public $contact_number = '';

    public function mount()
    {
        $this->loadFaqs();
    }

    public function toggleChat()
    {
        $this->isOpen = !$this->isOpen;
        if($this->isOpen){
            $this->currentView = 'home';
        }
    }

    public function updatedSearchFaq()
    {
        $this->loadFaqs();
    }

    public function loadFaqs()
    {
        $this->faqs = Faq::where('is_active', true)
            ->when($this->searchFaq, function($q){
                $q->where('question', 'like', '%'.$this->searchFaq.'%')
                  ->orWhere('category', 'like', '%'.$this->searchFaq.'%');
            })
            ->take(10)->get();
    }

    public function submitTicket()
    {
        if(!auth()->check()) {
            return;
        }

        $this->validate([
            'subject' => 'required|string|max:255',
            'description' => 'required|string',
            'category' => 'required|string',
            'contact_number' => 'nullable|string',
        ]);

        $ticket = SupportTicket::create([
            'id' => \Illuminate\Support\Str::ulid(),
            'ticket_number' => 'TCK-'.strtoupper(substr(uniqid(), -6)),
            'user_id' => auth()->id(),
            'subject' => $this->subject,
            'description' => $this->description,
            'category' => $this->category,
            'contact_number' => $this->contact_number,
            'priority' => 'Medium', // Default priority from bot
            'status' => 'Open',
        ]);

        session()->flash('chatbot_success', 'Ticket #'.$ticket->ticket_number.' generated successfully. Our Helpline Desk will contact you soon!');
        
        $this->currentView = 'home';
        $this->reset(['subject', 'description', 'category', 'contact_number']);
    }

}; ?>

<div class="fixed bottom-6 right-6 z-50 font-sans">
    
    {{-- Floating Action Button --}}
    @if(!$isOpen)
        <button wire:click="toggleChat" class="h-16 w-16 bg-indigo-600 rounded-full text-white shadow-2xl hover:bg-indigo-700 hover:scale-105 active:scale-95 transition-all flex items-center justify-center focus:outline-none focus:ring-4 focus:ring-indigo-300 relative group">
            <svg class="h-8 w-8 !pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path></svg>
            <span class="absolute -top-1 -right-1 flex h-4 w-4">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-4 w-4 bg-red-500"></span>
            </span>
        </button>
    @else
        {{-- Chatbot Panel --}}
        <div class="w-[360px] max-w-[calc(100vw-48px)] bg-white rounded-2xl shadow-2xl overflow-hidden border border-gray-100 flex flex-col h-[550px] transition-all transform origin-bottom-right scale-100">
            
            {{-- Header --}}
            <div class="bg-indigo-600 px-5 py-4 flex items-center justify-between text-white flex-shrink-0">
                <div class="flex items-center gap-3">
                    <div class="h-10 w-10 bg-white rounded-full flex items-center justify-center shadow-inner">
                        <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                        <h4 class="font-bold text-base leading-tight">HelpBot & Desk 💬</h4>
                        <p class="text-[10px] text-indigo-200 uppercase tracking-widest font-black">Online • 24/7 Automation</p>
                    </div>
                </div>
                <button wire:click="toggleChat" class="text-white hover:text-indigo-200 transition bg-indigo-700/50 p-1.5 rounded-full hover:bg-indigo-700">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </button>
            </div>

            {{-- Flash messages in chat --}}
            @if (session()->has('chatbot_success'))
                <div class="bg-green-100 text-green-800 px-4 py-3 text-xs font-bold flex items-start gap-2 border-b border-green-200">
                    <svg class="w-4 h-4 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>{{ session('chatbot_success') }}</span>
                </div>
            @endif

            {{-- Body content based on View --}}
            <div class="flex-1 overflow-y-auto bg-gray-50 flex flex-col relative">

                @if($currentView === 'home')
                    <div class="p-5 flex-1 flex flex-col items-center justify-center text-center space-y-6">
                        <svg class="h-16 w-16 text-gray-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        
                        <div class="w-full space-y-3">
                            <button wire:click="$set('currentView', 'faqs')" class="w-full flex items-center justify-between bg-white border border-gray-200 rounded-xl p-4 shadow-sm hover:shadow hover:border-indigo-300 transition group text-left">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 bg-indigo-50 rounded-full flex justify-center items-center text-indigo-600 font-bold"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg></div>
                                    <div>
                                        <div class="font-bold text-sm text-gray-900 group-hover:text-indigo-700 transition">Search Quick FAQs</div>
                                        <div class="text-xs text-gray-500 font-medium">Common issues & automated help</div>
                                    </div>
                                </div>
                                <svg class="w-5 h-5 text-gray-300 group-hover:text-indigo-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" /></svg>
                            </button>

                            <button wire:click="$set('currentView', 'new_ticket')" class="w-full flex items-center justify-between bg-white border border-gray-200 rounded-xl p-4 shadow-sm hover:shadow hover:border-indigo-300 transition group text-left">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 bg-indigo-50 rounded-full flex justify-center items-center text-indigo-600 font-bold"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg></div>
                                    <div>
                                        <div class="font-bold text-sm text-gray-900 group-hover:text-indigo-700 transition">Contact Human Agent</div>
                                        <div class="text-[11px] text-gray-500 font-medium">Raise an official Helpline Ticket</div>
                                    </div>
                                </div>
                                <svg class="w-5 h-5 text-gray-300 group-hover:text-indigo-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" /></svg>
                            </button>

                            <div class="bg-red-50 border border-red-100 rounded-xl p-4 text-left">
                                <div class="flex items-center gap-2 mb-2">
                                    <div class="h-2 w-2 rounded-full bg-red-500 animate-pulse"></div>
                                    <span class="text-[10px] font-black text-red-600 uppercase tracking-widest">Critical Situation?</span>
                                </div>
                                <p class="text-[11px] text-gray-600 font-medium mb-3">If you have an urgent exam emergency or technical failure, call the Helpline Desk immediately:</p>
                                <div class="flex flex-col gap-2">
                                    <a href="tel:+911234567890" class="flex items-center gap-2 text-xs font-bold text-gray-900 hover:text-red-600 transition">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path></svg>
                                        +91 12345 67890
                                    </a>
                                    <a href="mailto:support@ems.edu" class="flex items-center gap-2 text-xs font-bold text-gray-900 hover:text-red-600 transition">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                        support@ems.edu
                                    </a>
                                </div>
                            </div>
                            
                            @if(auth()->check() && (auth()->user()->hasRole(['Student', 'Teacher'])))
                                <a href="{{ route('student.my-tickets') }}" class="w-full flex items-center justify-center bg-gray-900 text-white rounded-xl py-3 shadow-sm hover:bg-black transition font-bold text-xs uppercase tracking-widest mt-4">
                                    View Past Queries Map
                                </a>
                            @endif
                        </div>
                    </div>
                @endif

                @if($currentView === 'faqs')
                    <div class="flex flex-col h-full">
                        <div class="p-4 bg-white border-b border-gray-100 flex-shrink-0">
                            <div class="flex items-center justify-between mb-3">
                                <button wire:click="$set('currentView', 'home')" class="text-xs font-bold text-gray-500 hover:text-indigo-600 flex items-center gap-1 uppercase tracking-wider">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg> Back
                                </button>
                            </div>
                            <input type="text" wire:model.live.debounce.300ms="searchFaq" class="w-full bg-gray-50 border border-gray-200 text-sm font-medium rounded-lg px-4 py-2 focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 transition" placeholder="Search keywords... (e.g. ATKT)">
                        </div>
                        <div class="flex-1 overflow-y-auto p-4 space-y-4">
                            @forelse($faqs as $faq)
                                <div class="bg-white border text-left border-gray-200 rounded-lg p-4 shadow-sm" x-data="{ expanded: false }">
                                    <div class="flex justify-between items-start gap-4 cursor-pointer" @click="expanded = !expanded">
                                        <div>
                                            <span class="text-[9px] uppercase tracking-widest font-black text-indigo-500 bg-indigo-50 px-1 py-0.5 rounded">{{ $faq->category }}</span>
                                            <h5 class="text-sm font-bold text-gray-900 mt-1" x-bind:class="expanded ? 'text-indigo-600' : ''">{{ $faq->question }}</h5>
                                        </div>
                                        <svg class="h-4 w-4 text-gray-400 flex-shrink-0 transition-transform mt-1" x-bind:class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                                    </div>
                                    <div x-show="expanded" x-collapse x-cloak class="mt-3 text-xs text-gray-600 font-medium leading-relaxed pb-1">
                                        {{ $faq->answer }}
                                    </div>
                                </div>
                            @empty
                                <div class="text-center text-gray-400 py-10 font-bold text-xs uppercase tracking-widest">
                                    No direct answers found.<br> Please contact human agent.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endif

                @if($currentView === 'new_ticket')
                    <div class="flex flex-col h-full">
                        <div class="p-4 bg-white border-b border-gray-100 flex-shrink-0">
                            <button wire:click="$set('currentView', 'home')" class="text-xs font-bold text-gray-500 hover:text-indigo-600 flex items-center gap-1 uppercase tracking-wider">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg> Cancel
                            </button>
                        </div>
                        <div class="flex-1 overflow-y-auto p-5">
                            @if(auth()->check())
                                <form wire:submit.prevent="submitTicket" class="space-y-4">
                                    <div>
                                        <label class="block text-[11px] uppercase tracking-widest font-bold text-gray-500 mb-1 block">Help Category</label>
                                        <select wire:model="category" required class="w-full text-sm font-bold border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-gray-800 shadow-sm">
                                            <option value="General">General Inquiry</option>
                                            <option value="Exam">Examination & Details</option>
                                            <option value="Admissions">Registration / Enrollments</option>
                                            <option value="Technical">Technical Support Error</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] uppercase tracking-widest font-bold text-gray-500 mb-1 block">Query Subject</label>
                                        <input type="text" wire:model="subject" required class="w-full text-sm font-bold border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-gray-900 shadow-sm" placeholder="Brief issue title">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] uppercase tracking-widest font-bold text-gray-500 mb-1 block">Detailed Context</label>
                                        <textarea wire:model="description" required rows="3" class="w-full text-sm font-medium border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-gray-800 shadow-sm p-3" placeholder="Explain the problem or requirement clearly..."></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-[11px] uppercase tracking-widest font-bold text-gray-500 mb-1 block">Your Phone No. (Optional)</label>
                                        <input type="text" wire:model="contact_number" class="w-full text-sm font-bold border-gray-300 rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-gray-900 shadow-sm" placeholder="+91">
                                    </div>
                                    <button type="submit" class="w-full mt-2 bg-indigo-600 hover:bg-indigo-700 text-white font-black uppercase text-xs tracking-widest py-3 rounded-lg shadow-md transition transform active:scale-95 flex items-center justify-center gap-2">
                                        Launch Secure Ticket
                                    </button>
                                </form>
                            @else
                                <div class="text-center py-10 space-y-3 px-4">
                                    <svg class="h-12 w-12 text-gray-300 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                    <div class="text-xs uppercase font-bold text-gray-500 tracking-widest">Authentication Required</div>
                                    <p class="text-[11px] text-gray-400 font-medium">You must be logged into the Exam Portal to create support tickets.</p>
                                    <a href="{{ route('login') }}" class="inline-block mt-2 font-bold text-xs bg-gray-900 text-white uppercase px-4 py-2 rounded">Sign In</a>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
                
            </div>
            
            {{-- Footer info --}}
            <div class="bg-gray-100 py-2 border-t border-gray-200 text-center flex-shrink-0">
                <span class="text-[9px] font-black text-gray-400 uppercase tracking-widest">Official Helpline Desk Gateway</span>
            </div>
        </div>
    @endif
</div>
