<?php

use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Models\User;
use App\Models\AuthorizedMachine;
use App\Services\OtpService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

new class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    public $otp = '';
    public $message = '';
    public $returnTo = '';
    public $isLoading = false;

    public function mount($return_to = null)
    {
        $this->returnTo = $return_to ? str_replace('|', '/', $return_to) : route('dashboard');
        $this->sendNewOtp(app(OtpService::class));
    }

    public function sendNewOtp(OtpService $otpService)
    {
        $user = Auth::user();
        if (!$user) return redirect()->route('login');
        
        $otpService->sendOtp($user, 'marks_entry');
        $this->message = 'A new 6-digit verification code has been sent to your registered email or mobile number.';
    }

    public function verify(OtpService $otpService)
    {
        $user = Auth::user();
        if ($otpService->verifyOtp($user, $this->otp, 'marks_entry')) {
            session(['mfa_verified' => true, 'mfa_verified_at' => now()]);

            $cookieToken = request()->cookie('ems_device_token');
            
            if (!$cookieToken) {
                $cookieToken = Str::uuid()->toString() . '-' . Str::random(60);
                Cookie::queue('ems_device_token', $cookieToken, 525600); // 1 Year
            }

            AuthorizedMachine::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'browser_token' => $cookieToken,
                ],
                [
                    'ip_address' => request()->ip(),
                    'device_name' => 'Browser (' . Str::limit(request()->userAgent(), 50) . ')',
                    'is_active' => true,
                    'approval_status' => 'approved',
                    'approved_at' => now(),
                    'approved_by' => $user->id,
                ]
            );

            return redirect()->to($this->returnTo);
        } else {
            $this->addError('otp', 'Invalid or expired verification code.');
        }
    }
}; ?>

<div class="min-h-screen w-full flex items-center justify-center bg-gray-100 p-6">
    <div class="max-w-md w-full bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
        <div class="h-2 w-full bg-blue-600"></div>
        <div class="p-8">
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-blue-50 text-blue-600 border border-blue-100 rounded-full mb-4 shadow-sm">
                    <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <h2 class="text-2xl font-bold text-gray-900">Extra Security Verification</h2>
                <p class="text-sm text-gray-500 mt-2 font-medium">Please enter the passcode to verify your identity before accessing sensitive sections.</p>
            </div>

            @if($message)
                <div class="mb-6 bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex gap-2">
                    <svg class="h-5 w-5 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    <span>{{ $message }}</span>
                </div>
            @endif

            <form wire:submit="verify" class="space-y-6">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">6-Digit Verification Code</label>
                    <input wire:model="otp" type="text" maxlength="6" 
                        class="w-full text-center text-3xl font-bold tracking-widest py-4 rounded-lg border-gray-300 focus:border-blue-500 focus:ring-blue-500 text-gray-900 bg-gray-50 transition-all placeholder-gray-300 shadow-sm" 
                        placeholder="••••••" />
                    @error('otp') 
                        <div class="mt-2 text-sm font-bold text-red-600 flex items-center gap-1.5">
                            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" /></svg>
                            {{ $message }}
                        </div>
                    @enderror
                </div>

                <button type="submit" class="w-full py-3 bg-gray-900 hover:bg-gray-800 text-white font-bold rounded-lg transition-all shadow-md">
                    Verify & Continue
                </button>
            </form>

            <div class="mt-6 text-center">
                <button wire:click="sendNewOtp" class="text-sm font-bold text-blue-600 hover:text-blue-800 transition-colors">
                    Resend Verification Code
                </button>
            </div>
            
            <div class="mt-8 pt-6 border-t border-gray-100 flex items-center justify-center gap-2 text-xs font-bold text-green-600">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                Secure connection active
            </div>
        </div>
    </div>
</div>
