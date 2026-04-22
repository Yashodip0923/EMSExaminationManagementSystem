<?php

use App\Models\StudentExamRegistration;
use App\Models\FeeReceipt;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\DB;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    public $search = '';
    public $showPayModal = false;
    public $selectedReg = null;
    
    // Form fields
    public $amount = 0;
    public $mode = 'Cash';
    public $reference = '';

    public function getPendingRegistrationsProperty()
    {
        return StudentExamRegistration::with(['studentCourse.user', 'courseExamDetail.exam'])
            ->where('payment_status', 'Pending')
            ->whereHas('studentCourse.user', function($q) {
                $q->where('first_name', 'ilike', "%{$this->search}%")
                  ->orWhere('last_name', 'ilike', "%{$this->search}%");
            })
            ->latest()
            ->get();
    }

    public function selectStudent($id)
    {
        $this->selectedReg = StudentExamRegistration::with('studentCourse.user')->findOrFail($id);
        $this->amount = 1500; // Default exam fee
        $this->showPayModal = true;
    }

    public function collectPayment()
    {
        $this->validate([
            'amount' => 'required|numeric|min:1',
            'mode' => 'required',
            'reference' => 'nullable|string'
        ]);

        $fy = $this->getCurrentFY();
        $serial = (FeeReceipt::where('financial_year', $fy)->max('serial_no') ?? 0) + 1;
        $receiptNo = "FY" . str_replace('-', '', $fy) . "-" . str_pad($serial, 4, '0', STR_PAD_LEFT);

        DB::transaction(function() use ($receiptNo, $fy, $serial) {
            FeeReceipt::create([
                'id' => \Illuminate\Support\Str::ulid(),
                'receipt_no' => $receiptNo,
                'student_exam_registration_id' => $this->selectedReg->id,
                'amount_paid' => $this->amount,
                'payment_mode' => $this->mode,
                'transaction_reference' => $this->reference,
                'financial_year' => $fy,
                'serial_no' => $serial,
                'clerk_id' => auth()->id(),
                'payment_date' => now(),
            ]);

            $this->selectedReg->update(['payment_status' => 'Paid']);
        });

        $this->showPayModal = false;
        $this->reset(['selectedReg', 'amount', 'reference']);
        session()->flash('message', "Payment recorded successfully. Receipt #: $receiptNo");
    }

    private function getCurrentFY()
    {
        $now = now();
        $year = $now->year;
        $month = $now->month;
        
        if ($month >= 4) {
            return $year . "-" . substr($year + 1, -2);
        } else {
            return ($year - 1) . "-" . substr($year, -2);
        }
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Collect Fees</p>
                <div class="flex flex-wrap items-center gap-2 mt-0.5">
                    <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold">Process Payments from Students</p>
                    <span class="text-[9px] font-bold text-blue-200 bg-blue-900/50 px-2 py-0.5 rounded-full border border-blue-800">
                        FY {{ $this->getCurrentFY() }}
                    </span>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.accounts.reports') }}" wire:navigate class="flex items-center gap-2 px-4 py-2 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg text-sm font-bold transition-all border border-gray-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                View Financial Reports
            </a>
        </div>
    </header>

    <main class="p-5 space-y-6">

        @if (session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        {{-- Search Bar --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="relative w-full md:max-w-xl">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-5 w-5 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" />
                    </svg>
                </div>
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search by student name..." class="w-full pl-11 py-3 border border-gray-200 rounded-lg text-sm bg-gray-50 focus:ring-blue-500 focus:border-blue-500 font-medium">
            </div>
        </div>

        {{-- Pending Students Grid --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse($this->pendingRegistrations as $reg)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col group hover:shadow-md transition-all">
                    
                    {{-- Student Header --}}
                    <div class="p-5 border-b border-gray-100 flex items-center gap-4">
                        <div class="h-12 w-12 bg-blue-100 text-blue-700 rounded-xl flex items-center justify-center font-black text-xl flex-shrink-0 border border-blue-200">
                            {{ strtoupper(substr($reg->studentCourse->user->first_name, 0, 1)) }}
                        </div>
                        <div>
                            <h3 class="font-bold text-gray-900 text-base leading-tight">
                                {{ $reg->studentCourse->user->first_name }} {{ $reg->studentCourse->user->last_name }}
                            </h3>
                            <p class="text-xs text-gray-500 mt-1 font-medium bg-gray-100 px-2 py-0.5 rounded-md inline-block">
                                ID: {{ $reg->studentCourse->enrollment_no }}
                            </p>
                        </div>
                    </div>
                    
                    {{-- Details Section --}}
                    <div class="p-5 flex-grow bg-gray-50/50 space-y-4">
                        <div class="bg-white p-3 rounded-lg border border-gray-100 flex justify-between items-center shadow-sm">
                            <span class="text-xs font-bold text-gray-500">Exam Name</span>
                            <span class="text-sm font-bold text-gray-800">{{ $reg->courseExamDetail->exam->name }}</span>
                        </div>
                        <div class="bg-red-50 p-4 rounded-lg border border-red-100 flex justify-between items-center shadow-sm">
                            <span class="text-xs font-bold text-red-600 uppercase tracking-wide">Amount Due</span>
                            <span class="text-2xl font-black text-red-700">₹ 1,500</span>
                        </div>
                    </div>

                    {{-- Action Button --}}
                    <div class="p-4 bg-white border-t border-gray-100">
                        <button wire:click="selectStudent('{{ $reg->id }}')" class="w-full flex items-center justify-center gap-2 bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg font-bold text-sm transition-all shadow-sm">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            Collect Payment
                        </button>
                    </div>
                </div>
            @empty
                <div class="col-span-full py-20 text-center bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col items-center">
                    <div class="p-4 bg-gray-50 rounded-full mb-4 border border-gray-100">
                        <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <p class="text-lg font-bold text-gray-700">All caught up!</p>
                    <p class="text-sm text-gray-500 mt-1">There are no pending payments for this search criteria.</p>
                </div>
            @endforelse
        </div>

        {{-- Payment Processing Modal --}}
        @if($showPayModal)
            <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-sm z-[60] flex items-center justify-center p-4">
                <div class="bg-white rounded-2xl w-full max-w-xl shadow-2xl relative overflow-hidden flex flex-col max-h-[90vh]">
                    {{-- Header Stripe --}}
                    <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                    
                    <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                        <div class="flex items-center gap-3">
                            <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 leading-tight">Process Payment</h3>
                                <p class="text-xs text-gray-500 mt-0.5">Transaction ID: {{ Str::upper(Str::random(8)) }}</p>
                            </div>
                        </div>
                        <button wire:click="$set('showPayModal', false)" class="text-gray-400 hover:text-gray-600 transition-colors p-2 rounded-full hover:bg-gray-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="collectPayment" class="p-6 overflow-y-auto space-y-6 flex-grow">
                        
                        {{-- Student Summary --}}
                        <div class="bg-gray-50 border border-gray-200 rounded-xl p-5">
                            <p class="text-xs font-bold text-gray-500 mb-2 uppercase tracking-wide">Student Name</p>
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-lg text-gray-900">
                                    {{ $selectedReg->studentCourse->user->first_name }} {{ $selectedReg->studentCourse->user->last_name }}
                                </span>
                                <span class="bg-white border border-gray-200 text-gray-600 px-3 py-1 rounded-md text-sm font-medium shadow-sm">
                                    ID: {{ $selectedReg->studentCourse->enrollment_no }}
                                </span>
                            </div>
                            <div class="mt-4 pt-4 border-t border-gray-200 flex justify-between items-center">
                                <span class="text-sm font-medium text-gray-600">{{ $selectedReg->courseExamDetail->exam->name }}</span>
                                <span class="text-sm font-bold text-gray-900">Exam Fee</span>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            {{-- Amount Field --}}
                            <div class="md:col-span-2">
                                <label class="block text-sm font-bold text-gray-700 mb-1.5">Amount to Collect (₹)</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                        <span class="text-gray-500 font-bold sm:text-lg">₹</span>
                                    </div>
                                    <input type="number" wire:model="amount" class="w-full pl-10 pr-4 py-3 text-lg font-black text-blue-700 bg-blue-50 border border-blue-200 rounded-xl focus:ring-blue-500 focus:border-blue-500 shadow-inner" required>
                                </div>
                                <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                            </div>

                            {{-- Payment Mode --}}
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5">Payment Method</label>
                                <select wire:model="mode" class="w-full border-gray-200 py-3 rounded-xl bg-gray-50 focus:ring-blue-500 focus:border-blue-500 font-bold text-gray-700 text-sm">
                                    <option value="Cash">Cash Transaction</option>
                                    <option value="Online">Online / UPI</option>
                                    <option value="Cheque">Bank Cheque</option>
                                    <option value="Bank Transfer">Direct Bank Transfer</option>
                                </select>
                                <x-input-error :messages="$errors->get('mode')" class="mt-2" />
                            </div>

                            {{-- Reference --}}
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-1.5">Reference Number / Notes</label>
                                <input type="text" wire:model="reference" placeholder="e.g. Check No. or UPI Ref." class="w-full border-gray-200 py-3 rounded-xl bg-gray-50 focus:ring-blue-500 focus:border-blue-500 text-sm">
                                <x-input-error :messages="$errors->get('reference')" class="mt-2" />
                            </div>
                        </div>

                        {{-- Footer Action --}}
                        <div class="pt-6 border-t border-gray-100 flex flex-col sm:flex-row gap-3">
                            <button type="button" wire:click="$set('showPayModal', false)" class="sm:flex-1 py-3 px-4 bg-white border border-gray-300 rounded-xl text-gray-700 font-bold hover:bg-gray-50 transition-colors">
                                Cancel
                            </button>
                            <button type="submit" class="sm:flex-[2] py-3 px-4 bg-gray-900 text-white rounded-xl font-bold hover:bg-gray-800 transition-colors shadow-md flex items-center justify-center gap-2">
                                <svg class="w-5 h-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                Confirm & Record Payment
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </main>
</div>
