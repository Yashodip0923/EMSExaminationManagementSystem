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

    public $serviceType = 'photocopy';
    public $photocopyFee = 250;
    public $revaluationFee = 500;
    public $selectedSubject = '';

    public function startPayment()
    {
        // Logic for Razorpay initiation
        $this->dispatch('initiate-razorpay', [
            'amount' => ($this->serviceType == 'photocopy' ? $this->photocopyFee : $this->revaluationFee) * 100,
            'description' => 'Re-evaluation/Photocopy Request'
        ]);
    }
}; ?>

<div class="min-h-screen bg-gray-100 pb-20">
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            {{-- Accent Icon Box --}}
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Re-evaluations</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Request copy of papers or marks re-counting</p>
            </div>
        </div>
    </header>

    <main class="p-5 max-w-5xl mx-auto space-y-6">
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative">
            <div class="h-1 bg-blue-600"></div> 
            <div class="p-6 md:p-8">
                <div class="mb-8 border-l-4 border-gray-900 pl-4">
                    <h3 class="text-sm font-bold text-gray-900 leading-none">Service Request Form</h3>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-2 font-mono">EMS-REV-REQ-2026</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-start">
                    <div class="space-y-5">
                        <div class="space-y-2">
                            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-1">Service category</label>
                            <select wire:model.live="serviceType" class="w-full border-gray-100 bg-gray-50/50 rounded-xl font-bold py-3 px-4 focus:ring-blue-500 border-2 text-xs">
                                <option value="photocopy">Photocopy (₹{{ $photocopyFee }})</option>
                                <option value="revaluation">Revaluation (₹{{ $revaluationFee }})</option>
                            </select>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-1">Select Subject</label>
                            <select wire:model="selectedSubject" class="w-full border-gray-100 bg-gray-50/50 rounded-xl font-bold py-3 px-4 focus:ring-blue-500 border-2 text-xs">
                                <option value="">CHOOSE FROM LIST</option>
                                <option value="1">Introduction to Programming (IT-101)</option>
                                <option value="2">Data Structures (IT-202)</option>
                                <option value="3">Digital Electronics (IT-301)</option>
                            </select>
                        </div>
                    </div>

                    <div class="bg-blue-50 group hover:bg-blue-100 rounded-xl p-8 border border-blue-100 transition-colors flex flex-col justify-between min-h-[160px] relative overflow-hidden">
                        <div class="absolute -top-10 -right-10 h-32 w-32 bg-blue-600/10 rounded-full blur-3xl"></div>
                        <div class="relative">
                            <p class="text-[10px] font-bold text-blue-400 uppercase tracking-widest leading-none mb-1 italic">Total Application Fee</p>
                            <div class="flex items-baseline gap-1 mt-2">
                                <span class="text-xl font-black text-blue-600">₹</span>
                                <h5 class="text-4xl font-black text-blue-600 tracking-tighter">{{ $serviceType == 'photocopy' ? $photocopyFee : $revaluationFee }}</h5>
                            </div>
                        </div>
                        <div class="relative mt-4 flex items-center gap-2">
                            <div class="h-1.5 w-1.5 bg-blue-400 rounded-full animate-pulse"></div>
                            <p class="text-[10px] text-blue-900 font-bold uppercase tracking-widest">Processing Time: 10 working days</p>
                        </div>
                    </div>
                </div>

                <div class="mt-10 flex flex-col md:flex-row items-center justify-between gap-6 pt-8 border-t border-gray-100">
                    <div class="flex items-center gap-2">
                        <svg class="h-4 w-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <p class="text-[10px] font-black text-gray-500 uppercase tracking-widest">Application Deadline: 15 April 2026</p>
                    </div>
                    <button wire:click="startPayment" class="bg-gray-900 hover:bg-gray-800 text-white font-bold py-3.5 px-12 rounded-xl shadow-lg transition-all transform active:scale-95 text-[10px] uppercase tracking-widest">
                        Submit & Proceed to Payment
                    </button>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden min-h-[300px] flex flex-col">
            <div class="px-6 h-14 flex items-center justify-between border-b border-gray-100 bg-gray-50/50">
                <p class="text-[10px] font-black text-gray-900 uppercase tracking-widest leading-none">Past Re-evaluation Records</p>
            </div>
            <div class="flex-1 flex flex-col items-center justify-center p-12 text-center">
                <div class="h-16 w-16 bg-gray-50 rounded-2xl flex items-center justify-center border border-gray-100 mb-6 group hover:bg-white transition-colors">
                    <svg class="h-8 w-8 text-gray-200 group-hover:text-blue-100 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>
                </div>
                <h4 class="text-sm font-bold text-gray-900 uppercase tracking-tight">Archive Empty</h4>
                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-2 max-w-xs mx-auto">No previous re-evaluation or photocopy requests found for this academic session.</p>
            </div>
        </div>
    </main>
</div>
