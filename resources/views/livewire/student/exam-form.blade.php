<?php

use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Razorpay\Api\Api;
use Illuminate\Support\Str;

new #[Layout('layouts.app')] class extends Component
{
    public $amount = 1200; // Demo fee
    public $orderId = null;

    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public function startPayment()
    {
        $api = new Api(env('RAZORPAY_KEY'), env('RAZORPAY_SECRET'));
        
        $receiptId = 'exam_' . Str::random(10);
        
        try {
            $order = $api->order->create([
                'receipt'         => $receiptId,
                'amount'          => $this->amount * 100,
                'currency'        => 'INR',
                'payment_capture' => 1
            ]);

            $this->orderId = $order['id'];
            
            $this->dispatch('initiate-razorpay', [
                'key' => env('RAZORPAY_KEY'),
                'amount' => $this->amount * 100,
                'currency' => 'INR',
                'name' => 'Exam Management System',
                'description' => 'Exam Application Fee',
                'order_id' => $this->orderId,
                'prefill' => [
                    'name' => auth()->user()->first_name . ' ' . auth()->user()->last_name,
                    'email' => auth()->user()->email,
                ],
            ]);

        } catch (\Exception $e) {
            session()->flash('error', 'Payment Error: ' . $e->getMessage());
        }
    }

    #[On('payment-success')]
    public function handleSuccess($data)
    {
        // Here you would typically save the exam application to DB
        session()->flash('success', 'Exam application submitted successfully with Payment ID: ' . $data['paymentId']);
    }
}; ?>

<div class="min-h-screen bg-gray-100 pb-20">
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            {{-- Accent Icon Box --}}
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Exam Application</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Submit your form and pay fees</p>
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

        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative">
            <div class="h-1 bg-blue-600"></div> 
            
            <div class="p-6 space-y-8">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Step 1: Review Your Profile & Subjects</h2>
                    <p class="text-sm text-gray-500 mt-1">Please check the information below. These subjects will appear on your Hall Ticket.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 border-b border-gray-100 pb-8">
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-2">Student Name</p>
                        <p class="text-sm font-bold text-gray-900">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</p>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-2">Course Type</p>
                        <p class="text-sm font-bold text-gray-900 uppercase">Regular Semester</p>
                    </div>
                    <div class="bg-gray-50 rounded-xl p-4 border border-gray-100">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mb-2">Exam Cycle</p>
                        <p class="text-sm font-bold text-gray-900 uppercase">Summer 2026</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Confirm Examination Subjects</p>
                    
                    <div class="overflow-hidden border border-gray-100 rounded-xl">
                        <table class="w-full text-left">
                            <thead class="bg-gray-50 border-b border-gray-100">
                                <tr>
                                    <th class="px-6 py-3 text-[10px] font-bold text-gray-400 uppercase tracking-widest">Subject Name</th>
                                    <th class="px-6 py-3 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-center">Type</th>
                                    <th class="px-6 py-3 text-[10px] font-bold text-gray-400 uppercase tracking-widest text-right">Selected</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <p class="text-sm font-bold text-gray-900">Introduction to Programming</p>
                                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-0.5">IT-101</p>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="bg-gray-200 text-gray-700 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-widest leading-none">Theory</span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end">
                                            <div class="h-5 w-5 rounded bg-blue-600 flex items-center justify-center">
                                                <svg class="h-3 w-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <p class="text-sm font-bold text-gray-900">Communication Skills</p>
                                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-0.5">HS-102</p>
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="bg-gray-200 text-gray-700 px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-widest leading-none">Theory</span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex justify-end">
                                            <div class="h-5 w-5 rounded bg-blue-600 flex items-center justify-center">
                                                <svg class="h-3 w-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="pt-8 border-t border-gray-100 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="text-center md:text-left">
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Final Application Fee</p>
                        <p class="text-2xl font-black text-gray-900 font-mono mt-1">₹{{ number_format($amount, 2) }}</p>
                    </div>

                    <div class="flex flex-col items-center md:items-end gap-3">
                        <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest leading-none">Deadline: 30th May, 2026</p>
                        <button 
                            wire:click="startPayment"
                            wire:loading.attr="disabled"
                            class="bg-gray-900 hover:bg-gray-800 text-white font-bold py-3 px-10 rounded-xl shadow-lg transition-all transform active:scale-95 flex items-center gap-3">
                            <span wire:loading.remove wire:target="startPayment">Proceed to Secure Payment</span>
                            <span wire:loading wire:target="startPayment" class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                Processing...
                            </span>
                        </button>
                    </div>
                </div>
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
                    }
                };
                const rzp = new Razorpay(options);
                rzp.open();
            });
        });
    </script>
    @endpush
</div>
