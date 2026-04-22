<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;

new class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public $password = '';
    public $confirmingLogout = false;

    /**
     * Confirm that the user would like to log out from other browser sessions.
     */
    public function confirmLogout(): void
    {
        $this->password = '';
        $this->dispatch('confirming-logout-other-browser-sessions');
        $this->confirmingLogout = true;
    }

    /**
     * Log out from other browser sessions.
     */
    public function logoutOtherBrowserSessions(): void
    {
        if (! Hash::check($this->password, Auth::user()->password)) {
            throw ValidationException::withMessages([
                'password' => [__('This password does not match our records.')],
            ]);
        }

        Auth::guard()->logoutOtherDevices($this->password);

        $this->deleteOtherSessionRecords();

        $this->confirmingLogout = false;
        $this->password = '';

        $this->dispatch('logged-out');
    }

    /**
     * Delete the other browser session records from storage.
     */
    protected function deleteOtherSessionRecords(): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', Auth::user()->getAuthIdentifier())
            ->where('id', '<>', request()->session()->getId())
            ->delete();
    }

    /**
     * Get the current sessions.
     */
    public function getSessionsProperty()
    {
        if (config('session.driver') !== 'database') {
            return collect();
        }

        return DB::connection(config('session.connection'))->table(config('session.table', 'sessions'))
            ->where('user_id', Auth::user()->getAuthIdentifier())
            ->orderBy('last_activity', 'desc')
            ->get()
            ->map(function ($session) {
                return (object) [
                    'agent' => $this->createAgent($session),
                    'ip_address' => $session->ip_address,
                    'is_current_device' => $session->id === request()->session()->getId(),
                    'last_active' => \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans(),
                ];
            });
    }

    /**
     * Create a new agent instance from the given session.
     */
    protected function createAgent($session)
    {
        // Simple fallback since we don't have jenssegers/agent
        $ua = $session->user_agent;
        $platform = 'Unknown';
        $browser = 'Unknown';

        if (preg_match('/Windows/i', $ua)) $platform = 'Windows';
        elseif (preg_match('/Macintosh/i', $ua)) $platform = 'macOS';
        elseif (preg_match('/Linux/i', $ua)) $platform = 'Linux';
        elseif (preg_match('/iPhone|iPad/i', $ua)) $platform = 'iOS';
        elseif (preg_match('/Android/i', $ua)) $platform = 'Android';

        if (preg_match('/Chrome/i', $ua)) $browser = 'Chrome';
        elseif (preg_match('/Firefox/i', $ua)) $browser = 'Firefox';
        elseif (preg_match('/Safari/i', $ua)) $browser = 'Safari';
        elseif (preg_match('/Edge/i', $ua)) $browser = 'Edge';
        elseif (preg_match('/Opera/i', $ua)) $browser = 'Opera';

        return (object) [
            'isDesktop' => !preg_match('/Mobile|Android|iPhone|iPad/i', $ua),
            'platform' => $platform,
            'browser' => $browser,
        ];
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 font-bold tracking-tight">
            {{ __('Browser Sessions') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Manage and log out your active sessions on other browsers and devices.') }}
        </p>
    </header>

    <div class="mt-5 space-y-6">
        <div class="text-sm text-gray-600">
            {{ __('If necessary, you may log out of all of your other browser sessions across all of your devices. Some of your recent sessions are listed below; however, this list may not be exhaustive. If you feel your account has been compromised, you should also update your password.') }}
        </div>

        @if (count($this->sessions) > 0)
            <div class="mt-5 space-y-4">
                @foreach ($this->sessions as $session)
                    <div class="flex items-center p-4 bg-gray-50 border border-gray-200">
                        <div>
                            @if ($session->agent->isDesktop)
                                <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                </svg>
                            @else
                                <svg class="w-8 h-8 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                </svg>
                            @endif
                        </div>

                        <div class="ms-3 flex-1">
                            <div class="text-sm text-gray-600 font-bold">
                                {{ $session->agent->platform ? $session->agent->platform : __('Unknown') }} - {{ $session->agent->browser ? $session->agent->browser : __('Unknown') }}
                            </div>

                            <div>
                                <div class="text-xs text-gray-500 font-medium">
                                    {{ $session->ip_address }},
                                    @if ($session->is_current_device)
                                        <span class="text-green-500 font-black uppercase tracking-widest text-[9px]">{{ __('This device') }}</span>
                                    @else
                                        {{ __('Last active') }} {{ $session->last_active }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="flex items-center mt-5">
            <x-primary-button wire:click="confirmLogout" class="bg-indigo-600 hover:bg-indigo-700">
                {{ __('Log Out Other Browser Sessions') }}
            </x-primary-button>

            <x-action-message class="ms-3" on="logged-out">
                {{ __('Done.') }}
            </x-action-message>
        </div>

        {{-- Log Out Other Devices Confirmation Modal --}}
        <div x-data="{ open: @entangle('confirmingLogout') }" x-show="open" class="fixed inset-0 z-50 overflow-y-auto" style="display: none;">
            <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="open" @click="open = false" class="fixed inset-0 transition-opacity bg-gray-500 bg-opacity-75"></div>

                <div x-show="open" class="inline-block overflow-hidden text-left align-bottom transition-all transform bg-white shadow-xl sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="px-4 pt-5 pb-4 bg-white sm:p-6 sm:pb-4">
                        <h3 class="text-lg font-bold text-gray-900 uppercase tracking-tight">{{ __('Log Out Other Browser Sessions') }}</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            {{ __('Please enter your password to confirm you would like to log out of your other browser sessions across all of your devices.') }}
                        </p>

                        <div class="mt-4" x-data="{}" x-on:confirming-logout-other-browser-sessions.window="setTimeout(() => $refs.password.focus(), 250)">
                            <x-text-input type="password" class="block w-full mt-1"
                                        placeholder="{{ __('Password') }}"
                                        x-ref="password"
                                        wire:model="password"
                                        wire:keydown.enter="logoutOtherBrowserSessions" />

                            <x-input-error for="password" class="mt-2" :messages="$errors->get('password')" />
                        </div>
                    </div>

                    <div class="px-4 py-3 bg-gray-50 sm:px-6 sm:flex sm:flex-row-reverse">
                        <x-primary-button wire:click="logoutOtherBrowserSessions" class="ms-3 bg-red-600 hover:bg-red-700">
                            {{ __('Log Out Other Browser Sessions') }}
                        </x-primary-button>

                        <x-secondary-button @click="open = false">
                            {{ __('Cancel') }}
                        </x-secondary-button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
