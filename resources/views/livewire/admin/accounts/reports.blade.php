<?php

use App\Models\FeeReceipt;
use App\Models\Course;
use App\Models\AcademicYear;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    // Filters
    public $fromDate = '';
    public $toDate = '';
    public $selectedFY = '';
    public $selectedAY = '';
    public $selectedCourse = '';
    public $paymentMode = '';

    public function mount()
    {
        $this->fromDate = now()->startOfMonth()->format('Y-m-d');
        $this->toDate = now()->format('Y-m-d');
    }

    public function getAnalyticsProperty()
    {
        $query = FeeReceipt::with(['registration.studentCourse.courseAcademicYear.course', 'clerk']);

        if ($this->fromDate && $this->toDate) {
            $query->whereBetween('payment_date', [$this->fromDate . ' 00:00:00', $this->toDate . ' 23:59:59']);
        }

        if ($this->selectedFY) {
            $query->where('financial_year', $this->selectedFY);
        }
        
        if ($this->paymentMode) {
            $query->where('payment_mode', $this->paymentMode);
        }

        if ($this->selectedCourse) {
            $query->whereHas('registration.studentCourse.courseAcademicYear', function($q) {
                $q->where('course_id', $this->selectedCourse);
            });
        }

        $receipts = $query->latest('payment_date')->get();

        return [
            'total_amount' => $receipts->sum('amount_paid'),
            'total_count' => $receipts->count(),
            'receipts' => $receipts,
            'today_total' => FeeReceipt::whereDate('payment_date', now())->sum('amount_paid'),
            'pending_count' => \App\Models\StudentExamRegistration::where('payment_status', 'Pending')->count(),
            'mode_summary' => $receipts->groupBy('payment_mode')->map->sum('amount_paid'),
        ];
    }

    public function with(): array
    {
        return [
            'courses' => Course::where('is_active', true)->orderBy('name')->get(),
            'financialYears' => FeeReceipt::select('financial_year')->distinct()->pluck('financial_year'),
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Financial Reports</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Collect and View Payment Data</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button onclick="window.print()" class="flex items-center gap-2 px-4 py-2 bg-gray-800 hover:bg-gray-700 text-gray-300 rounded-lg text-sm font-bold transition-all">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                Print Report
            </button>
        </div>
    </header>

    <main class="p-5 space-y-5">
        
        {{-- Analytics Overview --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            {{-- Total Amount Raised --}}
            <div class="bg-gray-900 rounded-xl p-5 shadow-sm relative overflow-hidden border-t-4 border-blue-600">
                <p class="text-xs font-bold text-blue-400 uppercase tracking-wider mb-2">Total Amount Collected</p>
                <h3 class="text-3xl font-black text-white">₹{{ number_format($this->analytics['total_amount'], 2) }}</h3>
                <p class="text-xs text-gray-400 mt-2 font-bold">{{ $this->analytics['total_count'] }} Total Payments</p>
            </div>

            {{-- Today's Cashflow --}}
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-200 border-t-4 border-green-500">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Today's Collection</p>
                <h3 class="text-3xl font-black text-gray-900">₹{{ number_format($this->analytics['today_total'], 2) }}</h3>
                <div class="flex items-center gap-2 mt-2">
                    <span class="h-2.5 w-2.5 bg-green-500 rounded-full animate-pulse"></span>
                    <span class="text-xs text-green-700 font-bold">Live Updates</span>
                </div>
            </div>

            {{-- Pending Balance / Debts --}}
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-200 border-t-4 border-red-500">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Pending Payments</p>
                <h3 class="text-3xl font-black text-red-600">{{ number_format($this->analytics['pending_count']) }}</h3>
                <p class="text-xs text-gray-400 mt-2 font-bold">Students Pending</p>
            </div>

            {{-- Medium/Mode split --}}
            <div class="bg-white rounded-xl p-5 shadow-sm border border-gray-200 border-t-4 border-gray-300">
                <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Payment Methods</p>
                <div class="mt-2 space-y-1.5 overflow-y-auto max-h-[80px]">
                    @foreach($this->analytics['mode_summary'] as $mode => $amount)
                        <div class="flex justify-between items-center text-sm">
                            <span class="font-bold text-gray-500">{{ $mode }}</span>
                            <span class="font-black text-gray-900">₹{{ number_format($amount, 0) }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Filters Control Panel --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="bg-gray-50 px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h3 class="text-sm font-bold text-gray-900 uppercase">Report Filters</h3>
            </div>
            <div class="p-5">
                <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">From Date</label>
                        <input type="date" wire:model.live="fromDate" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">To Date</label>
                        <input type="date" wire:model.live="toDate" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">Financial Year</label>
                        <select wire:model.live="selectedFY" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">All Financial Years</option>
                            @foreach($financialYears as $fy)
                                <option value="{{ $fy }}">{{ $fy }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">Course / Department</label>
                        <select wire:model.live="selectedCourse" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">All Courses</option>
                            @foreach($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 mb-1.5">Payment Mode</label>
                        <select wire:model.live="paymentMode" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500">
                            <option value="">All Methods</option>
                            <option value="Cash">Cash</option>
                            <option value="Online">Online</option>
                            <option value="Cheque">Cheque</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        {{-- Payment History Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="p-4 border-b border-gray-100 flex justify-between items-center bg-gray-50">
                <h3 class="text-sm font-bold text-gray-900 uppercase">Payment History</h3>
                <span class="text-xs font-bold text-gray-500 bg-gray-200 px-2 py-1 rounded-md">{{ $this->analytics['receipts']->count() }} results found</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-white border-b border-gray-100">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Receipt No</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Student Details</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-400 uppercase tracking-wider">Date & Time</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-400 uppercase tracking-wider">Payment Method</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-400 uppercase tracking-wider">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($this->analytics['receipts'] as $receipt)
                            <tr class="hover:bg-gray-50 transition-colors group">
                                <td class="px-5 py-4">
                                    <span class="text-xs font-bold text-blue-700 bg-blue-50 border border-blue-100 px-2.5 py-1 rounded">
                                        {{ $receipt->receipt_no }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-bold text-gray-900 leading-tight">
                                        {{ $receipt->registration->studentCourse->user->first_name }} {{ $receipt->registration->studentCourse->user->last_name }}
                                    </p>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        {{ $receipt->registration->studentCourse->enrollment_no }}
                                    </p>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="text-sm font-bold text-gray-700">{{ $receipt->payment_date->format('d M Y') }}</p>
                                    <p class="text-xs text-gray-500 mt-0.5">{{ $receipt->payment_date->format('h:i A') }}</p>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @php
                                        $pmColor = match($receipt->payment_mode) {
                                            'Cash' => 'bg-yellow-50 text-yellow-700 border-yellow-200',
                                            'Online' => 'bg-green-50 text-green-700 border-green-200',
                                            'Cheque' => 'bg-purple-50 text-purple-700 border-purple-200',
                                            default => 'bg-gray-50 text-gray-700 border-gray-200'
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full border {{ $pmColor }}">
                                        {{ $receipt->payment_mode }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <p class="text-sm font-bold text-gray-900">₹{{ number_format($receipt->amount_paid, 2) }}</p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-16 text-center text-sm font-bold text-gray-400">
                                    <div class="flex flex-col items-center">
                                        <div class="h-12 w-12 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-6 w-6 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                            </svg>
                                        </div>
                                        <p>No financial records found based on your filters.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
