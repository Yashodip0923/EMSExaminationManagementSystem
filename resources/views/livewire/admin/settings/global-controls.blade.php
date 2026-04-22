<?php

use App\Models\GlobalSetting;
use App\Models\Role;
use App\Models\Permission;
use App\Models\AuthorizedMachine;
use App\Models\MarksEntrySession;
use App\Models\FeeReceipt;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\DB;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    // Settings Map
    public $maintenance_mode;
    public $maintenance_until;
    public $site_construction_mode;
    public $registration_active;
    public $default_role_id;
    public $show_role_selection;
    public $disable_subject_selection;
    public $disable_course_selection;
    
    // UI Logic
    public $activeTab = 'system'; // system, registration, security, mac, sessions, backups
    public $isCriticalActivityActive = false;
    public $countdownDays = 0;
    public $countdownHours = 0;
    public $countdownMinutes = 0;
    public $countdownSeconds = 0;
    
    public $activeSessions = [];
    public $backupList = [];

    public function mount()
    {
        $this->loadSettings();
        $this->checkCriticalActivity();
        $this->loadSessions();
        $this->loadBackups();
    }

    public function loadBackups()
    {
        $path = storage_path("app/backups");
        if (file_exists($path)) {
            $files = collect(scandir($path))
                ->filter(fn($f) => str_ends_with($f, '.sql'))
                ->map(fn($f) => [
                    'name' => $f,
                    'size' => round(filesize($path . DIRECTORY_SEPARATOR . $f) / 1024, 2) . ' KB',
                    'date' => date('Y-m-d H:i:s', filemtime($path . DIRECTORY_SEPARATOR . $f))
                ])
                ->sortByDesc('date')
                ->values()
                ->toArray();
            $this->backupList = $files;
        }
    }

    public function runBackup()
    {
        \Illuminate\Support\Facades\Artisan::call('system:backup');
        $this->loadBackups();
        session()->flash('message', 'System backup initiated and completed.');
    }

    public function loadSessions()
    {
        if (config('session.driver') === 'database') {
            $this->activeSessions = \DB::table('sessions')
                ->leftJoin('users', 'sessions.user_id', '=', 'users.id')
                ->select('sessions.*', 'users.first_name', 'users.last_name', 'users.email')
                ->orderBy('last_activity', 'desc')
                ->get()
                ->toArray();
        }
    }

    public function logoutUser($sessionId)
    {
        \DB::table('sessions')->where('id', $sessionId)->delete();
        $this->loadSessions();
        session()->flash('message', "Session terminated successfully.");
    }

    public function loadSettings()
    {
        $this->maintenance_mode = GlobalSetting::get('maintenance_mode', 'off');
        $this->maintenance_until = GlobalSetting::get('maintenance_until');

        // Automatically clear maintenance_until & turn off if time has passed
        if ($this->maintenance_mode === 'off' || ($this->maintenance_until && now()->greaterThan($this->maintenance_until))) {
            GlobalSetting::set('maintenance_until', null);
            if ($this->maintenance_mode === 'on') {
                GlobalSetting::set('maintenance_mode', 'off');
                $this->maintenance_mode = 'off';
            }
            $this->maintenance_until = null;
        }

        $this->site_construction_mode = GlobalSetting::get('site_construction_mode', false);
        $this->registration_active = GlobalSetting::get('registration_active', true);
        $this->default_role_id = GlobalSetting::get('default_role_id');
        $this->show_role_selection = GlobalSetting::get('show_role_selection', false);
        $this->disable_subject_selection = GlobalSetting::get('disable_subject_selection', false);
        $this->disable_course_selection = GlobalSetting::get('disable_course_selection', false);
    }

    public function checkCriticalActivity()
    {
        // Check if any marks entry or payments happened in the last 15 minutes
        $marksActive = MarksEntrySession::where('updated_at', '>', now()->subMinutes(15))->exists();
        $feesActive = FeeReceipt::where('created_at', '>', now()->subMinutes(15))->exists();
        
        $this->isCriticalActivityActive = $marksActive || $feesActive;
    }

    public function updateSetting($key, $value, $type = 'string')
    {
        if ($key === 'maintenance_mode' && $value === 'on' && $this->isCriticalActivityActive) {
            session()->flash('error', 'CRITICAL ACTIVITY DETECTED. Maintenance cannot be started while active sessions exist.');
            return;
        }

        if ($key === 'maintenance_mode' && $value === 'off') {
            GlobalSetting::set('maintenance_until', null);
        }

        GlobalSetting::set($key, $value, $type);
        $this->loadSettings();
        session()->flash('message', "Setting '{$key}' updated.");
    }

    public function setTimedMaintenance()
    {
        if ($this->isCriticalActivityActive) {
            session()->flash('error', 'CRITICAL ACTIVITY DETECTED. Cannot start maintenance.');
            return;
        }

        // Must cast to int to prevent Carbon type error
        $days = (int) ($this->countdownDays ?? 0);
        $hours = (int) ($this->countdownHours ?? 0);
        $minutes = (int) ($this->countdownMinutes ?? 0);
        $seconds = (int) ($this->countdownSeconds ?? 0);

        if ($days === 0 && $hours === 0 && $minutes === 0 && $seconds === 0) {
            session()->flash('error', 'Please specify a valid duration.');
            return;
        }

        $until = now()
            ->addDays($days)
            ->addHours($hours)
            ->addMinutes($minutes)
            ->addSeconds($seconds);

        GlobalSetting::set('maintenance_mode', 'on');
        GlobalSetting::set('maintenance_until', $until->toDateTimeString());
        $this->loadSettings();
        session()->flash('message', "Maintenance scheduled successfully.");
    }

    public function addTimeToMaintenance()
    {
        if ($this->maintenance_until) {
            $current = \Carbon\Carbon::parse($this->maintenance_until);
            $new = $current->addMinutes(30);
            GlobalSetting::set('maintenance_until', $new->toDateTimeString());
            $this->loadSettings();
            session()->flash('message', "Maintenance extended by 30 minutes.");
        }
    }

    // MAC Conflict Management
    public function resolveMacConflict($mac)
    {
        // Block all machines with this MAC
        AuthorizedMachine::where('mac_address', $mac)->update(['is_active' => false, 'approval_status' => 'Blocked (Conflict)']);
        session()->flash('message', "Conflicts resolved for MAC: {$mac}. All associated devices blocked.");
    }

    public function removeMacEntries($mac)
    {
        AuthorizedMachine::where('mac_address', $mac)->delete();
        session()->flash('message', "Purged all entries for MAC: {$mac}.");
    }

    public function with(): array
    {
        return [
            'roles' => Role::all(),
            'conflictingMacs' => AuthorizedMachine::select('mac_address', DB::raw('count(*) as count'))
                ->whereNotNull('mac_address')
                ->groupBy('mac_address')
                ->having(DB::raw('count(*)'), '>', 1)
                ->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER (matches marks-entry-terminal) ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">System Settings</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Global Controls &amp; Configuration</p>
            </div>
        </div>
        <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">{{ now()->format('d M Y, h:i A') }}</span>
    </header>



    {{-- ══ MAIN LAYOUT ══ --}}
    <div class="flex gap-0" style="min-height: calc(100vh - 56px);">

        {{-- ── SIDEBAR TABS ── --}}
        <nav class="w-56 flex-shrink-0 bg-white border-r border-gray-200 p-3 space-y-1">
            <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest px-2 pb-2">Settings Menu</p>

            @foreach([
                'system'       => ['icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', 'label' => 'System Status',       'sub' => 'Maintenance & Site Mode'],
                'registration' => ['icon' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',                                   'label' => 'Student Registration', 'sub' => 'Open / Close Registration'],
                'security'     => ['icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z',                    'label' => 'Restrictions',         'sub' => 'Subject & Course Locks'],
                'mac'          => ['icon' => 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',              'label' => 'Device Approvals',     'sub' => 'Duplicate Device Check'],
                'sessions'     => ['icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',           'label' => 'Active Users',         'sub' => 'Who is Online Now'],
                'backups'      => ['icon' => 'M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4',                             'label' => 'Data Backups',         'sub' => 'Save & Restore Data'],
            ] as $tab => $info)
            <button wire:click="$set('activeTab', '{{ $tab }}')"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-left transition-all {{ $activeTab === $tab ? 'bg-blue-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }}">
                <svg class="h-4 w-4 flex-shrink-0 {{ $activeTab === $tab ? 'text-white' : 'text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $info['icon'] }}"/>
                </svg>
                <div class="min-w-0">
                    <p class="text-sm font-bold leading-none truncate">{{ $info['label'] }}</p>
                    <p class="text-xs mt-0.5 truncate {{ $activeTab === $tab ? 'text-blue-100' : 'text-gray-400' }}">{{ $info['sub'] }}</p>
                </div>
            </button>
            @endforeach
        </nav>

        {{-- ── MAIN CONTENT ── --}}
        <main class="flex-1 p-5 space-y-5 overflow-y-auto">

            {{-- ══ FLASH MESSAGES (inside content area only) ══ --}}
            @if(session()->has('message'))
            <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('message') }}
                </div>
                <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
            </div>
            @endif

            @if(session()->has('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    {{ session('error') }}
                </div>
                <button @click="$el.parentElement.remove()" class="text-red-400 hover:text-red-700 ml-4">✕</button>
            </div>
            @endif

            {{-- ┌─ TAB: System Status ─┐ --}}
            @if($activeTab === 'system')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                {{-- Maintenance Mode --}}
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="h-1 {{ $maintenance_mode === 'on' ? 'bg-red-500' : 'bg-gray-200' }}"></div>
                    <div class="p-5 space-y-5">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <h3 class="text-base font-bold text-gray-900">Maintenance Mode</h3>
                            </div>
                            <p class="text-sm text-gray-500">When turned ON, the website shows a "Down for maintenance" message to all visitors. Staff and admins can still log in.</p>
                        </div>

                        {{-- Current Status Badge --}}
                        <div class="flex items-center justify-between bg-gray-50 rounded-lg p-3 border border-gray-100">
                            <div>
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Current Status</p>
                                <p class="text-base font-black {{ $maintenance_mode === 'on' ? 'text-red-600' : 'text-green-600' }} mt-0.5">
                                    {{ $maintenance_mode === 'on' ? '🔴  Site is in Maintenance' : '🟢  Site is Live & Running' }}
                                </p>
                            </div>
                            <button wire:click="updateSetting('maintenance_mode', '{{ $maintenance_mode === 'on' ? 'off' : 'on' }}')"
                                    class="px-5 py-2 rounded-lg font-bold text-sm transition-all {{ $maintenance_mode === 'on' ? 'bg-green-600 hover:bg-green-700 text-white' : 'bg-red-500 hover:bg-red-600 text-white' }}">
                                {{ $maintenance_mode === 'on' ? 'Bring Site Back Online' : 'Put Site in Maintenance' }}
                            </button>
                        </div>

                        {{-- Timed Maintenance --}}
                        <div class="space-y-3 border-t border-gray-100 pt-4">
                            <div>
                                <p class="text-sm font-bold text-gray-700">Schedule Maintenance for a Set Time</p>
                                <p class="text-xs text-gray-400 mt-0.5">Enter how long the site should stay in maintenance (Days : Hours : Minutes : Seconds).</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="text-center">
                                    <input type="number" wire:model="countdownDays" class="w-14 border border-gray-200 rounded-lg text-sm text-center py-2 bg-gray-50 focus:ring-2 focus:ring-blue-100 focus:border-blue-400 outline-none" placeholder="0">
                                    <p class="text-xs text-gray-400 mt-0.5">Days</p>
                                </div>
                                <span class="text-gray-300 font-bold text-lg pb-4">:</span>
                                <div class="text-center">
                                    <input type="number" wire:model="countdownHours" class="w-14 border border-gray-200 rounded-lg text-sm text-center py-2 bg-gray-50 focus:ring-2 focus:ring-blue-100 focus:border-blue-400 outline-none" placeholder="0">
                                    <p class="text-xs text-gray-400 mt-0.5">Hours</p>
                                </div>
                                <span class="text-gray-300 font-bold text-lg pb-4">:</span>
                                <div class="text-center">
                                    <input type="number" wire:model="countdownMinutes" class="w-14 border border-gray-200 rounded-lg text-sm text-center py-2 bg-gray-50 focus:ring-2 focus:ring-blue-100 focus:border-blue-400 outline-none" placeholder="0">
                                    <p class="text-xs text-gray-400 mt-0.5">Mins</p>
                                </div>
                                <span class="text-gray-300 font-bold text-lg pb-4">:</span>
                                <div class="text-center">
                                    <input type="number" wire:model="countdownSeconds" class="w-14 border border-gray-200 rounded-lg text-sm text-center py-2 bg-gray-50 focus:ring-2 focus:ring-blue-100 focus:border-blue-400 outline-none" placeholder="0">
                                    <p class="text-xs text-gray-400 mt-0.5">Secs</p>
                                </div>
                                <button wire:click="setTimedMaintenance"
                                        class="ml-auto px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white rounded-lg text-sm font-bold transition-all">
                                    Start Timer
                                </button>
                            </div>

                            @if($maintenance_until)
                            <div x-data="adminMaintenanceTimer('{{ \Carbon\Carbon::parse($maintenance_until)->toIso8601String() }}')"
                                 class="flex items-center justify-between bg-blue-50 border border-blue-200 rounded-lg p-3">
                                <div>
                                    <p class="text-xs font-bold text-blue-500 uppercase tracking-wider">Maintenance Ends At</p>
                                    <p class="text-sm font-bold text-blue-700">{{ \Carbon\Carbon::parse($maintenance_until)->format('d M Y, h:i A') }}</p>
                                    <p class="text-xs text-blue-400 mt-0.5" x-text="'Time Left: ' + timeLeft"></p>
                                </div>
                                <button wire:click="addTimeToMaintenance"
                                        class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-lg transition-all">
                                    + 30 More Mins
                                </button>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Construction Mode --}}
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="h-1 {{ $site_construction_mode ? 'bg-blue-500' : 'bg-gray-200' }}"></div>
                    <div class="p-5 space-y-4">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                <h3 class="text-base font-bold text-gray-900">Under Construction Mode</h3>
                            </div>
                            <p class="text-sm text-gray-500">When turned ON, visitors see a "Coming Soon" page instead of the actual website. Use this during major updates or redesigns.</p>
                        </div>

                        <div class="flex items-center justify-between bg-gray-50 rounded-lg p-3 border border-gray-100">
                            <div>
                                <p class="text-xs font-bold text-gray-400 uppercase tracking-wider">Status</p>
                                <p class="text-base font-black {{ $site_construction_mode ? 'text-blue-600' : 'text-gray-500' }} mt-0.5">
                                    {{ $site_construction_mode ? '🔵  Showing "Coming Soon" Page' : '⚪  Normal Website Visible' }}
                                </p>
                            </div>
                            <button wire:click="updateSetting('site_construction_mode', {{ $site_construction_mode ? 0 : 1 }}, 'boolean')"
                                    class="relative h-7 w-14 rounded-full transition-all {{ $site_construction_mode ? 'bg-blue-600' : 'bg-gray-200' }}">
                                <span class="absolute top-1 w-5 h-5 bg-white rounded-full shadow transition-all {{ $site_construction_mode ? 'left-8' : 'left-1' }}"></span>
                            </button>
                        </div>

                        <div class="bg-orange-50 border border-orange-100 rounded-lg p-3">
                            <p class="text-sm font-bold text-orange-700">⚠ When to use this?</p>
                            <p class="text-sm text-orange-600 mt-1">Use this when you are making big changes to the website and don't want users to see a broken or incomplete page. The site will come back automatically once you turn it off.</p>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- ┌─ TAB: Student Registration ─┐ --}}
            @if($activeTab === 'registration')
            <div class="space-y-4">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    <div class="h-1 bg-blue-600"></div>
                    <div class="p-5 space-y-5">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Student Registration Settings</h3>
                            <p class="text-sm text-gray-500 mt-1">Control whether new students can create accounts and what role they are assigned when they sign up.</p>
                        </div>

                        {{-- Registration ON/OFF --}}
                        <div class="flex items-center justify-between bg-gray-50 rounded-lg p-4 border border-gray-100">
                            <div>
                                <p class="text-sm font-bold text-gray-700">Allow New Registrations</p>
                                <p class="text-sm text-gray-400 mt-0.5">When OFF, no one can create a new account on the system.</p>
                                <p class="text-sm font-bold mt-1 {{ $registration_active ? 'text-green-600' : 'text-red-500' }}">
                                    {{ $registration_active ? '✅  Registration is Open' : '🚫  Registration is Closed' }}
                                </p>
                            </div>
                            <button wire:click="updateSetting('registration_active', {{ $registration_active ? 0 : 1 }}, 'boolean')"
                                    class="px-5 py-2.5 rounded-lg font-bold text-sm transition-all {{ $registration_active ? 'bg-red-500 hover:bg-red-600 text-white' : 'bg-green-600 hover:bg-green-700 text-white' }}">
                                {{ $registration_active ? 'Close Registration' : 'Open Registration' }}
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 border-t border-gray-100 pt-5">
                            {{-- Default Role --}}
                            <div class="space-y-2">
                                <div>
                                    <p class="text-sm font-bold text-gray-700">Default Role for New Users</p>
                                    <p class="text-sm text-gray-400 mt-0.5">Every new person who registers will automatically be given this role.</p>
                                </div>
                                <select wire:model="default_role_id"
                                        wire:change="updateSetting('default_role_id', $event.target.value)"
                                        class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-900 px-3 py-2.5 focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all">
                                    <option value="">No Default Role</option>
                                    @foreach($roles as $role)
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            {{-- Show Role Selector --}}
                            <div class="space-y-2">
                                <div>
                                    <p class="text-sm font-bold text-gray-700">Let Users Choose Their Role</p>
                                    <p class="text-sm text-gray-400 mt-0.5">When ON, users see a role dropdown during registration. When OFF, they get the default role above automatically.</p>
                                </div>
                                <div class="flex items-center justify-between bg-gray-50 border border-gray-100 rounded-lg px-4 py-3">
                                    <p class="text-sm font-bold {{ $show_role_selection ? 'text-blue-600' : 'text-gray-500' }}">
                                        {{ $show_role_selection ? 'Role Selector is Visible' : 'Role Selector is Hidden' }}
                                    </p>
                                    <button wire:click="updateSetting('show_role_selection', {{ $show_role_selection ? 0 : 1 }}, 'boolean')"
                                            class="relative h-6 w-12 rounded-full transition-all {{ $show_role_selection ? 'bg-blue-600' : 'bg-gray-200' }}">
                                        <span class="absolute top-1 w-4 h-4 bg-white rounded-full shadow transition-all {{ $show_role_selection ? 'left-7' : 'left-1' }}"></span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- ┌─ TAB: Restrictions ─┐ --}}
            @if($activeTab === 'security')
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-blue-600"></div>
                <div class="p-5 space-y-5">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Student Selection Restrictions</h3>
                        <p class="text-sm text-gray-500 mt-1">Use these controls to prevent students from making changes during exam periods.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        {{-- Subject Lock --}}
                        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4 space-y-3">
                            <div>
                                <p class="text-sm font-bold text-gray-800">Lock Subject Selection</p>
                                <p class="text-sm text-gray-500 mt-1">When locked, students cannot add or change their subjects. Turn this ON during exam season to prevent last-minute changes.</p>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold {{ $disable_subject_selection ? 'text-red-600' : 'text-green-600' }}">
                                    {{ $disable_subject_selection ? '🔒 Subjects are Locked' : '🔓 Subjects are Open' }}
                                </span>
                                <button wire:click="updateSetting('disable_subject_selection', {{ $disable_subject_selection ? 0 : 1 }}, 'boolean')"
                                        class="px-4 py-2 rounded-lg text-sm font-bold transition-all {{ $disable_subject_selection ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-red-500 text-white hover:bg-red-600' }}">
                                    {{ $disable_subject_selection ? 'Unlock Subjects' : 'Lock Subjects' }}
                                </button>
                            </div>
                        </div>

                        {{-- Course Lock --}}
                        <div class="bg-gray-50 border border-gray-100 rounded-xl p-4 space-y-3">
                            <div>
                                <p class="text-sm font-bold text-gray-800">Lock Course Selection</p>
                                <p class="text-sm text-gray-500 mt-1">When locked, students cannot change their course/program. Use this after exam schedules are published to avoid enrollment confusion.</p>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-bold {{ $disable_course_selection ? 'text-red-600' : 'text-green-600' }}">
                                    {{ $disable_course_selection ? '🔒 Courses are Locked' : '🔓 Courses are Open' }}
                                </span>
                                <button wire:click="updateSetting('disable_course_selection', {{ $disable_course_selection ? 0 : 1 }}, 'boolean')"
                                        class="px-4 py-2 rounded-lg text-sm font-bold transition-all {{ $disable_course_selection ? 'bg-green-600 text-white hover:bg-green-700' : 'bg-red-500 text-white hover:bg-red-600' }}">
                                    {{ $disable_course_selection ? 'Unlock Courses' : 'Lock Courses' }}
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- ┌─ TAB: Device Approvals ─┐ --}}
            @if($activeTab === 'mac')
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-blue-600"></div>
                <div class="p-5 space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Duplicate Device Check</h3>
                        <p class="text-sm text-gray-500 mt-1">This shows devices that have been registered more than once. This can be a security issue and should be resolved immediately.</p>
                    </div>

                    <div class="space-y-3">
                        @forelse($conflictingMacs as $conflict)
                        <div class="bg-gray-900 rounded-xl p-4 flex flex-col md:flex-row justify-between items-center gap-4 border-l-4 border-red-500">
                            <div>
                                <p class="text-xs font-bold text-red-400 uppercase tracking-wider mb-1">⚠ Duplicate Device Found</p>
                                <h4 class="text-base font-black text-white font-mono">{{ $conflict->mac_address }}</h4>
                                <p class="text-sm text-gray-400 mt-1">This device ID is registered {{ $conflict->count }} times in the system — which is a security risk.</p>
                            </div>
                            <div class="flex gap-3 flex-shrink-0">
                                <button wire:click="resolveMacConflict('{{ $conflict->mac_address }}')"
                                        class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg text-sm font-bold transition-all">
                                    Block All Copies
                                </button>
                                <button wire:click="removeMacEntries('{{ $conflict->mac_address }}')"
                                        class="border border-red-600/40 text-red-400 hover:bg-red-600/10 px-4 py-2 rounded-lg text-sm font-bold transition-all">
                                    Delete from System
                                </button>
                            </div>
                        </div>
                        @empty
                        <div class="py-12 text-center">
                            <div class="mx-auto h-14 w-14 bg-green-50 rounded-full flex items-center justify-center mb-3">
                                <svg class="w-7 h-7 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            </div>
                            <h5 class="text-sm font-bold text-gray-700">All Clear!</h5>
                            <p class="text-sm text-gray-400 mt-1">No duplicate devices found. All registered devices are unique.</p>
                        </div>
                        @endforelse
                    </div>
                </div>
            </div>
            @endif

            {{-- ┌─ TAB: Active Users ─┐ --}}
            @if($activeTab === 'sessions')
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-blue-600"></div>
                <div class="p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Who is Online Right Now</h3>
                            <p class="text-sm text-gray-500 mt-0.5">This shows all users currently logged into the system and when they were last active.</p>
                        </div>
                        <button wire:click="loadSessions"
                                class="flex items-center gap-1.5 px-4 py-2 bg-gray-50 border border-gray-200 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-900 hover:text-white hover:border-gray-900 transition-all">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            Refresh
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="border-b border-gray-100">
                                <tr>
                                    <th class="pb-3 text-left text-xs font-black text-gray-400 uppercase tracking-wider">User</th>
                                    <th class="pb-3 text-left text-xs font-black text-gray-400 uppercase tracking-wider">IP Address</th>
                                    <th class="pb-3 text-left text-xs font-black text-gray-400 uppercase tracking-wider">Last Active</th>
                                    <th class="pb-3 text-right text-xs font-black text-gray-400 uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @forelse($activeSessions as $session)
                                <tr class="group hover:bg-blue-50/30 transition-colors">
                                    <td class="py-3">
                                        @if($session->user_id)
                                        <div class="flex items-center gap-2">
                                            <div class="h-7 w-7 bg-blue-600 rounded-md flex items-center justify-center text-white text-xs font-bold flex-shrink-0">
                                                {{ strtoupper(substr($session->first_name ?? 'G', 0, 1)) }}
                                            </div>
                                            <div>
                                                <p class="text-sm font-bold text-gray-900">{{ $session->first_name }} {{ $session->last_name }}</p>
                                                <p class="text-xs text-gray-400">{{ $session->email }}</p>
                                            </div>
                                        </div>
                                        @else
                                        <span class="text-xs font-bold text-gray-400 bg-gray-100 px-2 py-1 rounded">Guest (Not logged in)</span>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        <span class="text-sm font-mono text-gray-600 bg-gray-50 px-2 py-1 rounded">{{ $session->ip_address }}</span>
                                    </td>
                                    <td class="py-3">
                                        <span class="text-sm text-gray-600">{{ \Carbon\Carbon::createFromTimestamp($session->last_activity)->diffForHumans() }}</span>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button wire:confirm="Are you sure you want to sign out this user?"
                                                wire:click="logoutUser('{{ $session->id }}')"
                                                class="text-sm font-bold text-red-500 hover:text-red-700 opacity-0 group-hover:opacity-100 transition-opacity px-3 py-1.5 hover:bg-red-50 rounded-lg">
                                            Sign Out
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="py-12 text-center text-sm text-gray-400">
                                        No active users found.<br>
                                        <span class="text-xs">Make sure <code class="bg-gray-100 px-1 rounded">SESSION_DRIVER=database</code> is set in your <code class="bg-gray-100 px-1 rounded">.env</code> file.</span>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            {{-- ┌─ TAB: Data Backups ─┐ --}}
            @if($activeTab === 'backups')
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-blue-600"></div>
                <div class="p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-gray-900">Data Backups</h3>
                            <p class="text-sm text-gray-500 mt-0.5">Save a copy of all your exam and student data. These backups can be used to restore the system if something goes wrong.</p>
                        </div>
                        <button wire:click="runBackup" wire:loading.attr="disabled"
                                class="flex items-center gap-2 px-4 py-2.5 bg-gray-900 hover:bg-gray-800 text-white rounded-lg text-sm font-bold transition-all disabled:opacity-50">
                            <svg class="h-3.5 w-3.5" wire:loading.remove wire:target="runBackup" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
                            <span wire:loading.remove wire:target="runBackup">Create Backup Now</span>
                            <span wire:loading wire:target="runBackup">Saving...</span>
                        </button>
                    </div>

                    <div class="space-y-2">
                        @forelse($backupList as $backup)
                        <div class="flex items-center justify-between bg-gray-50 border border-gray-100 rounded-lg p-3">
                            <div class="flex items-center gap-3">
                                <div class="h-8 w-8 bg-blue-50 rounded-lg flex items-center justify-center flex-shrink-0">
                                    <svg class="h-4 w-4 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"/></svg>
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-800">{{ $backup['name'] }}</p>
                                    <div class="flex gap-3 mt-0.5">
                                        <span class="text-xs text-gray-400">{{ $backup['date'] }}</span>
                                        <span class="text-xs font-bold text-blue-500">{{ $backup['size'] }}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="flex gap-2">
                                <button class="text-sm font-bold text-gray-600 border border-gray-200 px-3 py-1.5 rounded-lg hover:bg-gray-100 transition-all">Verify</button>
                                <a href="#" class="text-sm font-bold text-white bg-gray-900 hover:bg-gray-800 px-3 py-1.5 rounded-lg transition-all">Download</a>
                            </div>
                        </div>
                        @empty
                        <div class="py-10 text-center border-2 border-dashed border-gray-100 rounded-xl">
                            <p class="text-sm font-bold text-gray-400">No backups saved yet</p>
                            <p class="text-sm text-gray-400 mt-1">Click "Create Backup Now" to save your first copy.</p>
                        </div>
                        @endforelse
                    </div>

                    <div class="bg-blue-50 border border-blue-100 rounded-lg p-3 flex items-start gap-2">
                        <svg class="h-4 w-4 text-blue-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="text-sm text-blue-700">Backup files are stored in the <strong>storage/app/backups</strong> folder on the server. For extra safety, it is recommended to also copy these files to an external location regularly.</p>
                    </div>
                </div>
            </div>
            @endif

        </main>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('adminMaintenanceTimer', (untilDate) => ({
            timeLeft: '',
            timer: null,
            init() {
                const target = new Date(untilDate).getTime();
                const initialDiff = target - new Date().getTime();
                if (initialDiff <= 0) { this.timeLeft = 'ENDED'; return; }
                this.timer = setInterval(() => {
                    const diff = target - new Date().getTime();
                    if (diff <= 0) { clearInterval(this.timer); this.timeLeft = 'ENDED'; window.location.reload(true); }
                    else {
                        const h = Math.floor((diff % (1000*60*60*24)) / (1000*60*60));
                        const m = Math.floor((diff % (1000*60*60)) / (1000*60));
                        const s = Math.floor((diff % (1000*60)) / 1000);
                        this.timeLeft = `${h}h ${m}m ${s}s remaining`;
                    }
                }, 1000);
            }
        }));
    });
</script>
