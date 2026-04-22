<?php

use App\Models\MarksEntryLock;
use App\Models\MarksEntryAuditLog;
use App\Models\StudentExamMark;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    public $view = 'pending'; // pending, audit, modify
    public $selectedLock = null;
    public $modifiedMarks = [];
    public $remarks = '';

    public function mount()
    {
        if (!auth()->user()->hasPermissionTo('manage-marks-entry')) {
            abort(403);
        }
    }

    public function selectLock($id, $mode = 'audit')
    {
        $this->selectedLock = MarksEntryLock::with(['examiner', 'auditLogs.user'])->findOrFail($id);
        $this->view = $mode;
        
        if ($mode === 'modify') {
            $this->modifiedMarks = [
                ['student_id' => 'S-BRAVO-001', 'name' => 'Alexander Pierce', 'marks' => '45'],
                ['student_id' => 'S-BRAVO-002', 'name' => 'Sarah Connor', 'marks' => '38'],
            ];
        }
    }

    public function approve()
    {
        $this->selectedLock->update([
            'hod_approval_status' => 'Approved',
            'hod_id' => auth()->id(),
            'hod_approved_at' => now(),
        ]);

        MarksEntryAuditLog::create([
            'id' => \Illuminate\Support\Str::ulid(),
            'user_id' => auth()->id(),
            'course_exam_detail_id' => $this->selectedLock->course_exam_detail_id,
            'subject_id' => $this->selectedLock->subject_id,
            'action' => 'Approved',
            'remarks' => 'Approved by Head of Department.',
        ]);

        session()->flash('message', 'Marks verified and approved successfully.');
        $this->backToList();
    }

    public function sendBack()
    {
        $this->validate(['remarks' => 'required|min:5']);

        $this->selectedLock->update([
            'hod_approval_status' => 'Sent Back',
            'is_locked' => false,
        ]);

        MarksEntryAuditLog::create([
            'id' => \Illuminate\Support\Str::ulid(),
            'user_id' => auth()->id(),
            'course_exam_detail_id' => $this->selectedLock->course_exam_detail_id,
            'subject_id' => $this->selectedLock->subject_id,
            'action' => 'Sent Back',
            'remarks' => $this->remarks,
        ]);

        session()->flash('message', 'Marks rejected and sent back to examiner for correction.');
        $this->backToList();
    }

    public function saveModifications()
    {
        $this->validate(['remarks' => 'required|min:5']);

        foreach ($this->modifiedMarks as $m) {
            MarksEntryAuditLog::create([
                'id' => \Illuminate\Support\Str::ulid(),
                'user_id' => auth()->id(),
                'course_exam_detail_id' => $this->selectedLock->course_exam_detail_id,
                'subject_id' => $this->selectedLock->subject_id,
                'action' => 'Modified',
                'new_marks' => $m['marks'],
                'remarks' => $this->remarks,
            ]);
        }

        session()->flash('message', 'Student marks modified successfully.');
        $this->view = 'audit';
    }

    public function backToList()
    {
        $this->selectedLock = null;
        $this->view = 'pending';
        $this->reset(['modifiedMarks', 'remarks']);
    }

    public function with(): array
    {
        return [
            'locks' => MarksEntryLock::with(['examiner'])
                ->where('hod_approval_status', 'Pending')
                ->where('is_locked', true)
                ->latest()
                ->get(),
            'auditTrail' => $this->selectedLock ? MarksEntryAuditLog::where('course_exam_detail_id', $this->selectedLock->course_exam_detail_id)
                ->where('subject_id', $this->selectedLock->subject_id)
                ->with('user')
                ->orderBy('created_at', 'desc')
                ->get() : [],
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Marks Approvals</p>
                <p class="text-xs text-gray-400 mt-0.5">Department Head Review</p>
            </div>
        </div>
        <div>
            @if($view !== 'pending')
                <button wire:click="backToList" class="flex items-center gap-2 px-4 py-2 bg-gray-800 hover:bg-gray-700 text-white rounded-lg text-sm font-bold transition-all shadow-sm">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    Back to List
                </button>
            @endif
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

        @if($view === 'pending')
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-blue-600"></div>
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="font-bold text-gray-800 text-sm">Submitted Marks Awaiting Approval</h3>
                    <span class="inline-flex items-center justify-center px-2.5 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border border-blue-200">{{ $locks->count() }} Pending</span>
                </div>
                
                <div class="divide-y divide-gray-100">
                    @forelse($locks as $lock)
                        <div class="p-6 flex flex-col md:flex-row justify-between items-center gap-6 hover:bg-gray-50 transition-colors group">
                            <div class="flex-1 flex gap-6">
                                <div class="h-12 w-12 rounded-full bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center font-bold text-lg shadow-sm">
                                    {{ substr($lock->examiner->first_name, 0, 1) }}
                                </div>
                                <div>
                                    <div class="text-sm font-bold text-gray-900">{{ $lock->examiner->first_name }} {{ $lock->examiner->last_name }}</div>
                                    <div class="text-xs text-gray-500 font-medium mt-0.5">Locked {{ $lock->locked_at->diffForHumans() }}</div>
                                    <div class="mt-2.5 flex items-center gap-1.5 text-xs font-bold text-green-700 bg-green-50 px-2.5 py-1 inline-flex rounded-md border border-green-200">
                                        <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd"/></svg>
                                        Marks are locked by examiner
                                    </div>
                                    <div class="mt-2 text-xs font-medium text-gray-600">
                                        <span class="font-bold">Subject ID:</span> {{ substr($lock->subject_id, 0, 14) }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-col sm:flex-row gap-3 min-w-[240px]">
                                <button wire:click="selectLock('{{ $lock->id }}', 'audit')" class="w-full sm:flex-1 px-4 py-2.5 bg-white border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg text-sm font-bold transition-all shadow-sm">View & Approve</button>
                                <button wire:click="selectLock('{{ $lock->id }}', 'modify')" class="w-full sm:flex-1 px-4 py-2.5 bg-gray-900 text-white rounded-lg text-sm font-bold hover:bg-gray-800 transition-all shadow-md">Modify Marks</button>
                            </div>
                        </div>
                    @empty
                        <div class="py-16 text-center">
                            <svg class="h-12 w-12 text-gray-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="text-sm font-bold text-gray-400">No pending approvals at the moment.</span>
                        </div>
                    @endforelse
                </div>
            </div>
        @endif

        @if($view === 'audit')
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="bg-gray-50 px-6 py-5 border-b border-gray-200">
                    <h3 class="text-base font-bold text-gray-900">Review Marks & History</h3>
                    <p class="text-xs text-gray-500 mt-1 font-medium">Submitted by {{ $selectedLock->examiner->first_name }} {{ $selectedLock->examiner->last_name }}</p>
                </div>

                <div class="p-6 space-y-6">
                    @forelse($auditTrail as $log)
                        <div class="flex gap-4">
                            <div class="flex-shrink-0 flex flex-col items-center">
                                <div class="w-2.5 h-2.5 rounded-full {{ $log->action === 'Modified' ? 'bg-orange-500' : 'bg-green-500' }} mt-1.5 shadow-sm"></div>
                                <div class="flex-1 w-px bg-gray-200 mt-2 mb-1"></div>
                            </div>
                            <div class="pb-4 w-full">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-xs font-bold px-2 py-0.5 rounded-md {{ $log->action === 'Modified' ? 'bg-orange-100 text-orange-800 border border-orange-200' : 'bg-green-100 text-green-800 border border-green-200' }}">
                                        {{ $log->action }}
                                    </span>
                                    <span class="text-xs text-gray-500 font-medium ml-4">{{ $log->created_at->format('d M Y, h:i A') }}</span>
                                </div>
                                <p class="text-sm font-medium text-gray-700 mt-2">"{{ $log->remarks }}"</p>
                                @if($log->new_marks)
                                    <div class="mt-3 flex items-center gap-2 text-xs font-bold text-orange-700 bg-orange-50 px-3 py-2 rounded-md border border-orange-100 max-w-fit">
                                        Changed from: <span class="bg-white px-2 py-0.5 border border-orange-200 rounded text-gray-600">{{ $log->old_marks ?? 'N/A' }}</span> <svg class="h-3.5 w-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg> <span class="bg-white px-2 py-0.5 border border-orange-200 rounded text-gray-900">{{ $log->new_marks }}</span>
                                    </div>
                                @endif
                                <div class="text-[11px] text-gray-500 mt-3 font-medium bg-gray-50 inline-block px-2.5 py-1 rounded border border-gray-100">
                                    Action by: <span class="font-bold text-gray-800">{{ $log->user->first_name }} {{ $log->user->last_name }}</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-6 text-sm text-gray-500 font-medium">No history found for this submission.</div>
                    @endforelse
                </div>

                <div class="bg-gray-50 p-6 border-t border-gray-200">
                    <label class="block text-sm font-bold text-gray-700 mb-2">Add your remarks (Required if rejecting)</label>
                    <textarea wire:model="remarks" rows="3" class="w-full border-gray-300 rounded-lg text-sm bg-white shadow-sm focus:border-blue-500 focus:ring-blue-500 transition" placeholder="Add any comments regarding this approval or rejection..."></textarea>
                    
                    <div class="flex justify-end gap-3 mt-4">
                        <button wire:click="sendBack" class="px-5 py-2.5 bg-red-50 text-red-600 border border-red-200 font-bold text-sm rounded-lg hover:bg-red-600 hover:text-white transition shadow-sm">Reject & Send Back to Examiner</button>
                        <button wire:click="approve" class="px-6 py-2.5 bg-green-600 text-white font-bold text-sm rounded-lg hover:bg-green-700 transition shadow-md border border-transparent">Approve Marks</button>
                    </div>
                </div>
            </div>
        @endif

        @if($view === 'modify')
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="h-1 bg-orange-500"></div>
                <div class="bg-white px-6 py-5 border-b border-gray-200 flex justify-between items-center">
                    <div>
                        <h3 class="text-base font-bold text-gray-900">Modify Student Marks</h3>
                        <p class="text-xs text-gray-500 mt-1 font-medium">Department Head Mark Correction</p>
                    </div>
                </div>

                <div class="p-6">
                    <div class="bg-blue-50 border border-blue-100 p-4 mb-6 rounded-lg shadow-sm">
                        <p class="text-sm font-bold text-blue-800">Important Note</p>
                        <p class="text-xs font-medium text-blue-700 mt-1">Any changes you make here will be recorded and logged. Only modify marks when strictly necessary.</p>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider border-r border-gray-200">Student ID</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider border-r border-gray-200">Student Name</th>
                                    <th class="px-6 py-4 text-right text-xs font-bold text-gray-500 uppercase tracking-wider bg-orange-50/50">Marks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach($modifiedMarks as $index => $m)
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="px-6 py-4 text-sm font-bold text-gray-900 border-r border-gray-100">{{ $m['student_id'] }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-600 font-medium border-r border-gray-100">{{ $m['name'] }}</td>
                                        <td class="px-6 py-4 text-right bg-orange-50/30">
                                            <input type="number" wire:model="modifiedMarks.{{ $index }}.marks" class="w-24 text-center border-gray-300 rounded-md font-bold text-gray-900 py-2 focus:ring-blue-500 focus:border-blue-500 shadow-sm">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-8 bg-gray-50 p-6 rounded-lg border border-gray-200">
                        <label class="block text-sm font-bold text-gray-700 mb-2">Reason for Modification (Required)</label>
                        <textarea wire:model="remarks" rows="3" class="w-full border-gray-300 rounded-lg text-sm bg-white shadow-sm focus:border-blue-500 focus:ring-blue-500 transition" placeholder="Explain why these marks needed to be changed..."></textarea>
                        <x-input-error :messages="$errors->get('remarks')" class="mt-2" />
                        
                        <div class="flex justify-end gap-3 mt-6 pt-6 border-t border-gray-200">
                            <button wire:click="backToList" class="px-5 py-2.5 bg-white border border-gray-300 text-gray-700 font-bold text-sm rounded-lg hover:bg-gray-50 transition shadow-sm">Cancel</button>
                            <button wire:click="saveModifications" class="px-6 py-2.5 bg-gray-900 text-white font-bold text-sm rounded-lg hover:bg-gray-800 transition shadow-md border border-transparent">Save Changes & Return to Review</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </main>
</div>
