<?php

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

    //
}; ?>

<div class="min-h-screen bg-gray-100 pb-20">
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            {{-- Accent Icon Box --}}
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Results & ATKT</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Academic Performance & Backlog tracking</p>
            </div>
        </div>
    </header>

    <main class="p-5 max-w-5xl mx-auto space-y-6">
        {{-- Stats Row --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden p-6 relative">
                <div class="h-1 w-full bg-blue-600 absolute top-0 left-0"></div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-2">Overall CGPA</p>
                <h3 class="text-3xl font-black text-gray-900 font-mono">8.92</h3>
            </div>
            
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden p-6 relative">
                <div class="h-1 w-full bg-blue-600 absolute top-0 left-0"></div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-2">Credits Earned</p>
                <div class="flex items-center gap-2">
                    <h3 class="text-3xl font-black text-gray-900 font-mono">132</h3>
                    <p class="text-sm font-bold text-gray-400 mt-2">/ 144 Total</p>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden p-6 relative">
                <div class="h-1 w-full bg-red-500 absolute top-0 left-0"></div>
                <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest leading-none mb-2">Pending Backlogs (ATKT)</p>
                <h3 class="text-3xl font-black text-red-600 font-mono">01</h3>
            </div>
        </div>

        {{-- List Section --}}
        <div class="space-y-4">
            <div class="flex items-center justify-between px-1">
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Semester-wise Performance History</p>
            </div>
            
            {{-- Result Card (PASS) --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative group">
                <div class="h-full w-1 bg-green-500 absolute left-0 top-0"></div>
                <div class="p-5 md:p-6 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="text-center md:text-left min-w-[120px]">
                        <span class="bg-green-50 text-green-700 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-widest border border-green-100">Semester VI</span>
                        <h4 class="text-2xl font-black text-gray-900 mt-2 uppercase tracking-tight">PASS</h4>
                    </div>

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 flex-1 border-y md:border-y-0 md:border-x border-gray-100 py-4 md:py-0 md:px-8">
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">GPA</p>
                            <p class="text-sm font-black text-gray-900 font-mono">9.45 / 10</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Date</p>
                            <p class="text-sm font-bold text-gray-900">MAR 2026</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Seat No</p>
                            <p class="text-sm font-bold text-gray-900 font-mono">S26IT0045</p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Attempt</p>
                            <p class="text-sm font-bold text-gray-900">01 (Main)</p>
                        </div>
                    </div>

                    <button class="bg-gray-900 hover:bg-gray-800 text-white px-6 py-2.5 rounded-xl text-xs font-bold shadow-md transition-all transform active:scale-95 flex items-center gap-2">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                        Marksheet
                    </button>
                </div>
            </div>

            {{-- Backlog Card (ATKT) --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative group">
                <div class="h-full w-1 bg-red-500 absolute left-0 top-0"></div>
                <div class="p-5 md:p-6 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="text-center md:text-left min-w-[120px]">
                        <span class="bg-red-50 text-red-700 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-widest border border-red-100">Semester V</span>
                        <h4 class="text-2xl font-black text-red-600 mt-2 uppercase tracking-tight">ATKT</h4>
                    </div>

                    <div class="flex-1 bg-red-50/30 rounded-xl p-4 border border-red-100/50">
                        <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest leading-none mb-1">Unsuccessful Subject</p>
                        <p class="text-sm font-bold text-gray-900">Network Security & Cryptography (IT-502)</p>
                    </div>

                    <button class="bg-red-600 hover:bg-red-700 text-white px-6 py-2.5 rounded-xl text-xs font-bold shadow-md transition-all transform active:scale-95 flex items-center gap-2">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                        Apply Re-exam
                    </button>
                </div>
            </div>
        </div>
    </main>
</div>
