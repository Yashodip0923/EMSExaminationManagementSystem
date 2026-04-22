<div class="min-h-screen bg-gray-100 pb-20">
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            {{-- Accent Icon Box --}}
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Fees & Receipts</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Track payments and download receipts</p>
            </div>
        </div>
    </header>

    <main class="p-5 max-w-5xl mx-auto space-y-5">
        
        {{-- Flash Messages --}}
        @if (session()->has('success'))
            <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-xl flex items-center gap-2 shadow-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                {{ session('success') }}
            </div>
        @endif

        @if (session()->has('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 text-sm font-medium p-3 rounded-xl flex items-center gap-2 shadow-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- Overview Stats --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden p-6 relative">
                <div class="h-1 w-full bg-blue-600 absolute top-0 left-0"></div>
                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-2">Total Successfully Paid</p>
                <div class="flex items-center justify-between">
                    <h3 class="text-2xl font-black text-gray-900 font-mono">₹{{ number_format($paidReceipts->sum('amount_paid'), 2) }}</h3>
                    <div class="h-10 w-10 bg-blue-50 rounded-lg flex items-center justify-center text-blue-600">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                </div>
            </div>

            @php 
                $totalPending = $pendingRegistrations->sum('calculated_fee') + $pendingAdmissions->sum('admission_fee');
            @endphp

            @if($totalPending > 0)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden p-6 relative">
                    <div class="h-1 w-full bg-red-500 absolute top-0 left-0"></div>
                    <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest leading-none mb-2">Pending Dues Detected</p>
                    <div class="flex items-center justify-between">
                        <h3 class="text-2xl font-black text-gray-900 font-mono">₹{{ number_format($totalPending, 2) }}</h3>
                        <div class="h-10 w-10 bg-red-50 rounded-lg flex items-center justify-center text-red-600 animate-pulse">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        </div>
                    </div>
                </div>
            @else
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden p-6 relative">
                    <div class="h-1 w-full bg-green-500 absolute top-0 left-0"></div>
                    <p class="text-[10px] font-bold text-green-500 uppercase tracking-widest leading-none mb-2">Account Clearance</p>
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-bold text-gray-900">All fees are current and paid.</h3>
                        <div class="h-10 w-10 bg-green-50 rounded-lg flex items-center justify-center text-green-600">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Pending Payments Section --}}
        @if(count($pendingAdmissions) > 0 || count($pendingRegistrations) > 0)
        <div class="space-y-4">
            <h2 class="text-base font-bold text-gray-900">Step 1: Outstanding Fees</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                @foreach($pendingAdmissions as $adm)
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative p-5 space-y-4">
                        <div class="h-1 w-full bg-blue-600 absolute top-0 left-0"></div>
                        <div class="flex justify-between items-start">
                            <div class="flex-1 pr-4">
                                <p class="text-[10px] font-black text-blue-600 uppercase tracking-widest leading-none mb-2 italic">Admission Fee (FY 2026-27)</p>
                                <h4 class="text-sm font-bold text-gray-900 leading-tight uppercase">{{ $adm->courseAcademicYear->course->name }}</h4>
                            </div>
                            <p class="text-xl font-black text-gray-900 font-mono italic">₹{{ number_format($adm->admission_fee, 2) }}</p>
                        </div>
                        <button 
                            wire:click="initiatePayment('{{ $adm->id }}', {{ $adm->admission_fee }}, 'course')"
                            wire:loading.attr="disabled"
                            class="w-full py-3 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-black text-[10px] uppercase tracking-widest transition-all transform active:scale-95 shadow-md flex items-center justify-center gap-3">
                            <span wire:loading.remove wire:target="initiatePayment('{{ $adm->id }}', {{ $adm->admission_fee }}, 'course')">Pay Admission Fee</span>
                            <span wire:loading wire:target="initiatePayment('{{ $adm->id }}', {{ $adm->admission_fee }}, 'course')" class="flex items-center gap-2">
                                <svg class="animate-spin h-3 w-3 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                SECURING...
                            </span>
                        </button>
                    </div>
                @endforeach

                @foreach($pendingRegistrations as $reg)
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative p-5 space-y-4">
                        <div class="h-1 w-full bg-red-500 absolute top-0 left-0"></div>
                        <div class="flex justify-between items-start">
                            <div class="flex-1 pr-4">
                                <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest leading-none mb-2 italic">Exam registration - {{ $reg->courseExamDetail->semester->name }}</p>
                                <h4 class="text-sm font-bold text-gray-900 leading-tight uppercase">{{ $reg->studentCourse->courseAcademicYear->course->name }}</h4>
                            </div>
                            <p class="text-xl font-black text-gray-900 font-mono italic">₹{{ number_format($reg->calculated_fee, 2) }}</p>
                        </div>
                        <button 
                            wire:click="initiatePayment('{{ $reg->id }}', {{ $reg->calculated_fee }}, 'exam')"
                            wire:loading.attr="disabled"
                            class="w-full py-3 bg-gray-900 hover:bg-gray-800 text-white rounded-xl font-black text-[10px] uppercase tracking-widest transition-all transform active:scale-95 shadow-md flex items-center justify-center gap-3">
                            <span wire:loading.remove wire:target="initiatePayment('{{ $reg->id }}', {{ $reg->calculated_fee }}, 'exam')">Pay Examination Fee</span>
                            <span wire:loading wire:target="initiatePayment('{{ $reg->id }}', {{ $reg->calculated_fee }}, 'exam')" class="flex items-center gap-2">
                                <svg class="animate-spin h-3 w-3 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                SECURING...
                            </span>
                        </button>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Payment History / Receipts --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 w-full bg-blue-600"></div>
            <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                <div>
                    <p class="text-sm font-bold text-gray-900">Payment History & Receipts</p>
                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-0.5">Records of all your previous transactions</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-100 border-b border-gray-100">
                        <tr>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Receipt Detail</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest">Payment category</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-center">Amount</th>
                            <th class="px-6 py-4 text-[10px] font-black text-gray-400 uppercase tracking-widest text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($paidReceipts as $receipt)
                            <tr class="hover:bg-blue-50/30 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 bg-gray-900 rounded-lg flex items-center justify-center text-white text-[10px] font-black italic">FY</div>
                                        <div>
                                            <p class="text-xs font-black text-gray-900 uppercase">#{{ $receipt->receipt_no }}</p>
                                            <p class="text-[10px] text-blue-600 font-bold uppercase tracking-widest mt-0.5">{{ \Carbon\Carbon::parse($receipt->payment_date)->format('d M, Y') }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    @if($receipt->registration)
                                        <div class="space-y-1">
                                            <p class="text-xs font-bold text-gray-900 uppercase">{{ $receipt->registration->studentCourse->courseAcademicYear->course->short_name }} | {{ $receipt->registration->courseExamDetail->semester->name }}</p>
                                            <p class="text-[9px] text-gray-400 font-black uppercase tracking-widest">Type: Examination Fee</p>
                                        </div>
                                    @else
                                        <div class="space-y-1">
                                            <p class="text-xs font-bold text-gray-900 uppercase">{{ $receipt->studentCourse->courseAcademicYear->course->name }}</p>
                                            <p class="text-[9px] text-blue-600 font-black uppercase tracking-widest">Type: Admission Fee</p>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-center">
                                    <span class="text-sm font-black text-gray-900 font-mono italic">₹{{ number_format($receipt->amount_paid, 2) }}</span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <a href="{{ route('student.receipt.pdf', $receipt->id) }}" class="bg-gray-100 hover:bg-gray-900 hover:text-white text-gray-900 h-9 px-4 rounded-lg text-[10px] font-black uppercase tracking-widest transition-all border border-gray-200 inline-flex items-center">
                                        RECEIPT PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-12 text-center">
                                    <svg class="h-10 w-10 text-gray-200 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">No transaction records found</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    @push('scripts')
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        document.addEventListener('livewire:initialized', () => {
            @this.on('initiate-razorpay', (event) => {
                const options = {
                    ...event[0],
                    handler: function (response) {
                        @this.dispatch('payment-success', {
                            paymentId: response.razorpay_payment_id,
                            orderId: response.razorpay_order_id,
                            signature: response.razorpay_signature
                        });
                    },
                    modal: {
                        ondismiss: function() {
                            console.log('Checkout form closed');
                        }
                    }
                };
                const rzp = new Razorpay(options);
                rzp.open();
            });
        });
    </script>
    @endpush
</div>
