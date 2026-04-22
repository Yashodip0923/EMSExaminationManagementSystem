<?php

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\AuthorizedMachine;
use App\Models\SystemFreeze;
use App\Models\MarksEntryLock;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    public $activeTab = 'governance'; // governance, mac_approvals, results
    public $freezeTarget = null; // user_id, role_id, or permission_id
    public $freezeType = 'User';
    public $reason = '';

    // MAC Approval fields
    public $selectedMachine = null;
    public $approvalNotes = '';

    public function mount()
    {
        // Check if user is Principal or Admin
        if (!auth()->user()->hasRole('Principal') && !auth()->user()->isAdmin()) {
            abort(403);
        }
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
    }

    public function freezeToggle($type, $id)
    {
        $this->freezeType = $type;
        $this->freezeTarget = $id;
        $this->reason = '';
    }

    public function saveFreeze()
    {
        $this->validate(['reason' => 'required|min:5']);

        SystemFreeze::updateOrCreate(
            ['freeze_type' => $this->freezeType, 'target_id' => $this->freezeTarget],
            [
                'id' => \Illuminate\Support\Str::ulid(),
                'is_frozen' => true,
                'freeze_reason' => $this->reason,
                'action_by' => auth()->id(),
            ]
        );

        session()->flash('message', "Account restricted successfully.");
        $this->freezeTarget = null;
    }

    public function unfreeze($id)
    {
        SystemFreeze::where('id', $id)->delete();
        session()->flash('message', "Account restriction removed successfully.");
    }

    // MAC Approval Actions
    public function approveMac($id)
    {
        $machine = AuthorizedMachine::findOrFail($id);
        
        $newActiveStatus = $machine->is_active;
        if($machine->approval_status === 'Pending Approval') $newActiveStatus = true;
        if($machine->approval_status === 'Pending Toggle') $newActiveStatus = !$machine->is_active;
        if($machine->approval_status === 'Pending Removal') {
            $machine->delete();
            session()->flash('message', "Device authorization removed.");
            return;
        }

        $machine->update([
            'is_active' => $newActiveStatus,
            'approval_status' => 'Approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_notes' => $this->approvalNotes
        ]);

        session()->flash('message', "Device access approved.");
        $this->approvalNotes = '';
    }

    public function rejectMac($id)
    {
        $machine = AuthorizedMachine::findOrFail($id);
        $machine->update([
            'approval_status' => 'Rejected',
            'approval_notes' => $this->approvalNotes ?: 'Request declined by administrator.'
        ]);
        session()->flash('message', "Device access request declined.");
        $this->approvalNotes = '';
    }

    public function with(): array
    {
        return [
            'users' => User::with('roles')->orderBy('first_name')->paginate(10, ['*'], 'usersPage'),
            'roles' => Role::all(),
            'freezes' => SystemFreeze::with('principal')->latest()->get(),
            'pendingMachines' => AuthorizedMachine::with('user', 'creator')
                ->where('approval_status', '!=', 'Approved')
                ->where('approval_status', '!=', 'Rejected')
                ->get(),
            'lockedMarks' => MarksEntryLock::with(['examiner', 'hod'])->latest()->take(5)->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Principal Console</p>
                <p class="text-xs text-gray-400 mt-0.5">Global Administration Overview</p>
            </div>
        </div>
        <div class="flex items-center gap-1 bg-gray-800 p-1 rounded-lg border border-gray-700">
            <button wire:click="setTab('governance')" class="px-4 py-1.5 rounded-md text-xs font-bold transition-colors {{ $activeTab === 'governance' ? 'bg-gray-700 text-white shadow-sm' : 'text-gray-400 hover:text-white' }}">User Governance</button>
            <button wire:click="setTab('mac_approvals')" class="relative px-4 py-1.5 rounded-md text-xs font-bold transition-colors {{ $activeTab === 'mac_approvals' ? 'bg-gray-700 text-white shadow-sm' : 'text-gray-400 hover:text-white' }}">
                Device Approvals 
                @if(count($pendingMachines) > 0)
                    <span class="absolute -top-1 -right-1 flex h-4 w-4">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-4 w-4 bg-red-500 text-[10px] text-white font-bold items-center justify-center shadow-sm">{{ count($pendingMachines) }}</span>
                    </span>
                @endif
            </button>
            <button wire:click="setTab('results')" class="px-4 py-1.5 rounded-md text-xs font-bold transition-colors {{ $activeTab === 'results' ? 'bg-gray-700 text-white shadow-sm' : 'text-gray-400 hover:text-white' }}">Exam Results</button>
        </div>
    </header>

    <main class="p-5 space-y-5">
        
        @if (session()->has('message'))
        <div class="bg-blue-50 border border-blue-200 text-blue-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-blue-400 hover:text-blue-700 ml-4">✕</button>
        </div>
        @endif

        @if($activeTab === 'governance')
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
                {{-- User Matrix --}}
                <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
                    <div class="bg-gray-50 px-5 py-4 border-b border-gray-100 flex justify-between items-center shrink-0">
                        <h3 class="font-bold text-gray-800 text-sm">System Users & Access</h3>
                    </div>
                    <div class="overflow-x-auto flex-1">
                        <table class="min-w-full divide-y divide-gray-100">
                            <thead class="bg-white">
                                <tr class="text-xs font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                                    <th class="px-5 py-3 text-left pl-6">User Name</th>
                                    <th class="px-5 py-3 text-left">Assigned Roles</th>
                                    <th class="px-5 py-3 text-right pr-6">Access Control</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                @foreach($users as $user)
                                    <tr class="hover:bg-gray-50 transition-colors border-b border-gray-50">
                                        <td class="px-5 py-4 pl-6">
                                            <div class="text-sm font-bold text-gray-900 leading-tight">{{ $user->first_name }} {{ $user->last_name }}</div>
                                            <div class="text-xs text-gray-500 font-medium mt-0.5">{{ $user->email }}</div>
                                        </td>
                                        <td class="px-5 py-4">
                                            <div class="flex flex-wrap gap-1.5">
                                                @forelse($user->roles as $role)
                                                    <span class="bg-blue-50 text-blue-700 px-2.5 py-1 rounded text-[11px] font-bold border border-blue-100">{{ $role->name }}</span>
                                                @empty
                                                    <span class="text-xs text-gray-400 font-medium italic">No roles assigned</span>
                                                @endforelse
                                            </div>
                                        </td>
                                        <td class="px-5 py-4 pr-6 text-right">
                                            @if($freezeTarget == $user->id && $freezeType == 'User')
                                                <div class="flex flex-col gap-2 max-w-[240px] ml-auto">
                                                    <input type="text" wire:model="reason" placeholder="Reason for restricting access..." class="w-full text-xs border-gray-300 rounded-md py-1.5 shadow-sm focus:border-red-500 focus:ring-red-500">
                                                    <div class="flex gap-2 justify-end">
                                                        <button wire:click="$set('freezeTarget', null)" class="bg-white border border-gray-300 text-gray-700 rounded px-3 py-1 font-bold text-xs hover:bg-gray-50 transition-colors">Cancel</button>
                                                        <button wire:click="saveFreeze" class="bg-red-600 border border-transparent text-white rounded px-3 py-1 font-bold text-xs hover:bg-red-700 transition-colors shadow-sm">Confirm</button>
                                                    </div>
                                                </div>
                                            @else
                                                <button wire:click="freezeToggle('User', '{{ $user->id }}')" class="inline-flex items-center px-3 py-1.5 bg-white text-red-600 border border-red-200 rounded text-xs font-bold hover:bg-red-50 transition-all shadow-sm">
                                                    Restrict User
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="px-5 py-3 border-t border-gray-100 bg-gray-50 shrink-0">
                        {{ $users->links() }}
                    </div>
                </div>

                {{-- Active Sanctions Log --}}
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col relative">
                    <div class="h-1 bg-red-500"></div>
                    <div class="px-5 py-4 border-b border-gray-100 bg-gray-50">
                        <h3 class="font-bold text-gray-800 text-sm">Active Restrictions & Freezes</h3>
                    </div>
                    
                    <div class="flex-1 overflow-y-auto p-5 space-y-4 max-h-[400px]">
                        @forelse($freezes as $freeze)
                            <div class="relative pl-4 border-l-2 border-red-500 py-1">
                                <div class="flex justify-between items-start mb-1.5">
                                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full bg-red-100 text-red-700 border border-red-200">
                                        {{ $freeze->freeze_type }} Restricted
                                    </span>
                                    <button wire:click="unfreeze('{{ $freeze->id }}')" class="text-xs font-bold text-blue-600 hover:text-blue-800 hover:underline transition-colors">Remove</button>
                                </div>
                                <p class="text-xs font-medium text-gray-600 mb-2">Target ID: <span class="font-bold text-gray-900">{{ substr($freeze->target_id, 0, 15) }}...</span></p>
                                <div class="text-sm font-medium text-gray-700 bg-gray-50 p-2.5 rounded border border-gray-200">
                                    "{{ $freeze->freeze_reason }}"
                                </div>
                                <div class="mt-2 text-[11px] text-gray-500 font-medium flex items-center gap-1.5">
                                    <svg class="h-3.5 w-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    Restricted by {{ optional($freeze->principal)->last_name ?? 'Admin' }} • {{ $freeze->created_at->diffForHumans() }}
                                </div>
                            </div>
                        @empty
                            <div class="py-12 text-center text-gray-400">
                                <svg class="h-10 w-10 mx-auto mb-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <p class="text-sm font-bold">No active restrictions found.</p>
                            </div>
                        @endforelse
                    </div>

                    <div class="p-5 border-t border-gray-100 bg-white">
                        <h4 class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-3">Global Role Freezes</h4>
                        <div class="flex flex-wrap gap-2">
                            @foreach($roles as $role)
                                <button wire:click="freezeToggle('Role', '{{ $role->id }}')" class="px-3 py-1.5 bg-white border border-gray-200 rounded text-xs font-bold text-gray-700 hover:bg-red-50 hover:text-red-700 hover:border-red-200 transition-colors shadow-sm">
                                    Restrict {{ $role->name }}s
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif

        @if($activeTab === 'mac_approvals')
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-blue-600"></div>
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-bold text-gray-800 text-sm">Security Device Authorizations</h3>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-white">
                            <tr class="text-xs font-bold text-gray-500 uppercase tracking-wider border-b border-gray-100">
                                <th class="px-6 py-4 text-left pl-6">User Context</th>
                                <th class="px-6 py-4 text-left">Device Details</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-left">Request Notes</th>
                                <th class="px-6 py-4 text-right pr-6">Manage Access</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($pendingMachines as $machine)
                                <tr class="hover:bg-gray-50 transition-colors border-b border-gray-50">
                                    <td class="px-6 py-5 pl-6">
                                        <div class="text-sm font-bold text-gray-900 leading-tight">{{ $machine->user->first_name }} {{ $machine->user->last_name }}</div>
                                        <div class="text-xs text-gray-500 font-medium mt-0.5">{{ $machine->user->email }}</div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="text-sm font-bold text-gray-800 mb-1">{{ $machine->device_name }}</div>
                                        <div class="text-xs text-gray-500 font-mono bg-gray-100 px-2 py-0.5 rounded inline-block">{{ $machine->mac_address }}</div>
                                    </td>
                                    <td class="px-6 py-5 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold {{ $machine->approval_status === 'Pending Approval' ? 'bg-green-100 text-green-700 border border-green-200' : 'bg-orange-100 text-orange-700 border border-orange-200' }}">
                                            {{ $machine->approval_status }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-5">
                                        <div class="text-sm font-medium text-gray-700 max-w-[200px]">{{ $machine->approval_notes ?: 'No additional notes provided.' }}</div>
                                        <div class="text-[11px] text-gray-400 font-bold mt-1.5">Requested by: {{ $machine->creator->first_name }}</div>
                                    </td>
                                    <td class="px-6 py-5 pr-6 text-right">
                                        <div class="flex flex-col gap-2 max-w-[240px] ml-auto">
                                            <input type="text" wire:model="approvalNotes" class="w-full text-xs border-gray-300 rounded-md py-1.5 shadow-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Add optional comments...">
                                            <div class="flex justify-end gap-2">
                                                <button wire:click="rejectMac('{{ $machine->id }}')" class="bg-white text-red-600 border border-gray-300 rounded px-3 py-1.5 font-bold text-xs hover:bg-red-50 hover:border-red-200 transition-all shadow-sm">Decline</button>
                                                <button wire:click="approveMac('{{ $machine->id }}')" class="bg-gray-900 text-white rounded px-4 py-1.5 font-bold text-xs hover:bg-gray-800 transition-all shadow-sm">Authorize</button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="py-16 text-center text-gray-400 font-bold text-sm bg-gray-50/30">No pending device requests in the queue.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if($activeTab === 'results')
             <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-green-500"></div>
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                     <div>
                        <h3 class="text-sm font-bold text-gray-900">Academic Result Monitoring</h3>
                     </div>
                     <span class="text-xs font-bold text-green-700 bg-green-100 px-3 py-1 rounded-full border border-green-200">Real-time Overview Active</span>
                </div>

                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
                        @forelse($lockedMarks as $lock)
                            <div class="bg-white rounded-xl border border-gray-200 p-5 flex flex-col hover:border-blue-400 hover:shadow-md transition-all group">
                                <div class="flex justify-between items-start mb-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 bg-blue-50 rounded-full flex items-center justify-center text-blue-600 font-bold text-base shadow-sm border border-blue-100">
                                            {{ substr($lock->hod_approval_status, 0, 1) }}
                                        </div>
                                        <div>
                                            <h4 class="font-bold text-gray-900 text-sm leading-tight">Subject: {{ substr($lock->subject_id, 0, 8) }}...</h4>
                                            <span class="text-xs text-gray-500 font-medium">ID: {{ substr($lock->id, 0, 8) }}</span>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded border shadow-sm text-[10px] font-bold uppercase tracking-wider {{ $lock->hod_approval_status === 'Approved' ? 'bg-green-50 text-green-700 border-green-200' : 'bg-orange-50 text-orange-700 border-orange-200' }}">
                                        {{ $lock->hod_approval_status }}
                                    </span>
                                </div>
                                
                                <div class="mt-auto space-y-2 p-3 bg-gray-50 rounded-lg border border-gray-100">
                                    <div class="text-xs font-medium text-gray-600 flex justify-between">
                                        <span>Examiner:</span>
                                        <span class="font-bold text-gray-900">{{ $lock->examiner->first_name }} {{ $lock->examiner->last_name }}</span>
                                    </div>
                                    @if($lock->hod)
                                        <div class="text-xs font-medium text-gray-600 flex justify-between">
                                            <span>Department Head:</span>
                                            <span class="font-bold text-gray-900">{{ $lock->hod->first_name }} {{ $lock->hod->last_name }}</span>
                                        </div>
                                    @endif
                                </div>
                                <button class="mt-4 w-full py-2 bg-white border border-gray-300 text-gray-700 rounded-lg text-xs font-bold hover:bg-gray-50 hover:text-gray-900 transition-all shadow-sm">View Full Ledger</button>
                            </div>
                        @empty
                             <div class="col-span-full py-16 text-center text-gray-400">
                                 <svg class="h-12 w-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                 <span class="text-sm font-bold">No academic results have been locked yet.</span>
                             </div>
                        @endforelse
                    </div>
                </div>
             </div>
        @endif

    </main>
</div>
