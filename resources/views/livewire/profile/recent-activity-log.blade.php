<?php

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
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

    public function getLogsProperty()
    {
        return ActivityLog::where('causer_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 font-bold tracking-tight">
            {{ __('Recent Security Activity') }}
        </h2>
        <p class="mt-1 text-sm text-gray-600">
            {{ __('View your recent account activity to ensure your account remains secure.') }}
        </p>
    </header>

    <div class="mt-6 flow-root">
        <div class="-my-5 divide-y divide-gray-100">
            @forelse ($this->logs as $log)
                <div class="py-4">
                    <div class="flex items-center space-x-4">
                        <div class="flex-shrink-0">
                            <span class="inline-flex items-center justify-center h-8 w-8 {{ $log->description === 'created' ? 'bg-green-100 text-green-600' : ($log->description === 'deleted' ? 'bg-red-100 text-red-600' : 'bg-blue-100 text-blue-600') }}">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                </svg>
                            </span>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 truncate uppercase tracking-wide">
                                {{ ucfirst($log->description) }} {{ str_replace('_', ' ', class_basename($log->subject_type)) }}
                            </p>
                            <p class="text-xs text-gray-500 font-medium">
                                {{ $log->ip_address }} • {{ $log->created_at->diffForHumans() }}
                            </p>
                        </div>
                        <div>
                             <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-black bg-gray-100 text-gray-800 uppercase tracking-widest">
                                {{ $log->log_name }}
                             </span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-10 text-center">
                    <p class="text-sm text-gray-500 font-medium">{{ __('No recent activity found.') }}</p>
                </div>
            @endforelse
        </div>
    </div>
</section>
