<?php

use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;

new #[Layout('layouts.guest')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public string $otp = '';

    public function mount()
    {
        if (Auth::user()->is_mobile1_verified) {
            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
        }

        if (!Session::has('mobile_otp')) {
            $this->sendOtp();
        }
    }

    protected function sendOtp()
    {
        $code = rand(100000, 999999);
        Session::put('mobile_otp', $code);
        
        $user = Auth::user();
        
        // Log the OTP (Mailtrap-like Sandbox experience)
        \Illuminate\Support\Facades\Log::info("--- MOBILE OTP SANDBOX ---");
        \Illuminate\Support\Facades\Log::info("To: " . ($user->mobile1 ?? 'Unknown Number'));
        \Illuminate\Support\Facades\Log::info("Message: Your verification code is: {$code}");
        \Illuminate\Support\Facades\Log::info("--------------------------");
    }

    public function verifyMobile(): void
    {
        $this->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        if ($this->otp == Session::get('mobile_otp')) {
            $user = Auth::user();
            $user->is_mobile1_verified = true;
            $user->mobile1_verified_at = now();
            $user->save();

            Session::forget('mobile_otp');

            $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
        } else {
            $this->addError('otp', 'The provided OTP is incorrect.');
        }
    }

    public function resendOtp(): void
    {
        $this->sendOtp();
        Session::flash('status', 'otp-sent');
    }

    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="max-w-md mx-auto">
    <div class="mb-8 text-center">
        <h1 class="text-3xl font-black text-gray-900 uppercase tracking-tighter">
            Mobile <span class="text-blue-600">Verification</span>
        </h1>
        <p class="text-gray-400 text-xs font-bold uppercase tracking-widest mt-2">Secure your account with OTP</p>
    </div>

    <div class="mb-6 text-sm text-gray-600 text-center">
        {{ __('Great! Your email is verified. Now, please verify your mobile number. We have sent a 6-digit verification code to your registered mobile number.') }}
        
        @if(env('SMS_DRIVER', 'log') === 'log')
            <div class="mt-4 p-4 bg-slate-900 text-white rounded-2xl border border-slate-800 text-xs text-left shadow-2xl">
                <p class="font-black uppercase tracking-widest mb-2 flex items-center gap-2 text-blue-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    SMS SANDBOX ACTIVE
                </p>
                <p class="text-gray-400 mb-3">Just like Mailtrap, your SMS has been sent to the system log for security and testing.</p>
                <div class="bg-slate-800 p-2 rounded-lg font-mono text-[10px] text-blue-300 break-all border border-slate-700">
                    Check: storage/logs/laravel.log
                </div>
                <div class="mt-3 flex items-center justify-between">
                    <span class="text-gray-500 font-bold uppercase tracking-widest text-[9px]">Direct OTP:</span>
                    <span class="font-black text-xl text-blue-500 tracking-widest">{{ Session::get('mobile_otp') }}</span>
                </div>
            </div>
        @endif
    </div>

    @if (session('status') == 'otp-sent')
        <div class="mb-4 font-medium text-sm text-green-600">
            {{ __('A new OTP has been sent to your mobile number.') }}
        </div>
    @endif

    <form wire:submit="verifyMobile">
        <div>
            <x-input-label for="otp" :value="__('Enter 6-Digit OTP')" />
            <x-text-input wire:model="otp" id="otp" class="block mt-1 w-full text-center tracking-[1em] font-black text-2xl" type="text" maxlength="6" required autofocus />
            <x-input-error :messages="$errors->get('otp')" class="mt-2" />
        </div>

        <div class="mt-6 flex items-center justify-between">
            <x-primary-button>
                {{ __('Verify Mobile') }}
            </x-primary-button>

            <button type="button" wire:click="resendOtp" class="text-sm text-gray-600 hover:text-gray-900 focus:outline-none underline">
                {{ __('Resend OTP') }}
            </button>
        </div>
    </form>

    <div class="mt-4 border-t pt-4 text-center">
        <button wire:click="logout" type="button" class="underline text-xs text-gray-500 hover:text-gray-700">
            {{ __('Log Out') }}
        </button>
    </div>
</div>
