<?php

use App\Models\StudentExamRegistration;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    use WithPagination;

    public $search = '';
    public $filter_status = 'Pending';
    public $filter_exam_type = '';

    public function updatedSearch() { $this->resetPage(); }
    public function updatedFilterStatus() { $this->resetPage(); }
    public function updatedFilterExamType() { $this->resetPage(); }

    public function approve($id)
    {
        $registration = StudentExamRegistration::findOrFail($id);
        $registration->update([
            'approval_status' => 'Approved',
            'approved_by' => auth()->id()
        ]);
        
        $this->generateBlankMarksLedger($registration);

        session()->flash('message', 'Request approved securely.');
    }

    public function reject($id)
    {
        $registration = StudentExamRegistration::findOrFail($id);
        $registration->update([
            'approval_status' => 'Rejected',
            'approved_by' => auth()->id()
        ]);

        session()->flash('message', 'Request rejected.');
    }

    private function generateBlankMarksLedger(StudentExamRegistration $registration)
    {
        if ($registration->marks()->exists()) return;

        $studentSubjects = \App\Models\StudentSubject::where('student_course_id', $registration->student_course_id)->get();
        if ($studentSubjects->isEmpty()) return;

        foreach ($studentSubjects as $ss) {
            \App\Models\StudentExamMark::firstOrCreate([
                'student_exam_registration_id' => $registration->id,
                'semester_vertical_subject_type_id' => $ss->semester_vertical_subject_id, 
            ], [
                'id' => \Illuminate\Support\Str::ulid(),
                'student_subject_id' => $ss->id,
                'co_marks' => null,
                'total_obtained_marks' => null,
                'is_active' => true,
                'created_by' => auth()->id(),
            ]);
        }
    }

    public function with(): array
    {
        $examTypes = ['ATKT', 'Additional', 'Re-evaluation', 'Re-verification', 'Photocopy-Review'];

        return [
            'registrations' => StudentExamRegistration::with([
                    'studentCourse.user', 
                    'courseExamDetail.exam.examType',
                    'courseExamDetail.semester.courseAcademicYear.course'
                ])
                ->whereHas('courseExamDetail.exam.examType', function($q) use ($examTypes) {
                    $q->whereIn('name', $examTypes);
                    if ($this->filter_exam_type) {
                        $q->where('name', $this->filter_exam_type);
                    }
                })
                ->when($this->search, function ($query) {
                    $query->whereHas('studentCourse.user', function($q) {
                        $q->where('first_name', 'ilike', '%' . $this->search . '%')
                          ->orWhere('last_name', 'ilike', '%' . $this->search . '%')
                          ->orWhere('email', 'ilike', '%' . $this->search . '%');
                    });
                })
                ->when($this->filter_status, function ($query) {
                    if ($this->filter_status !== 'All') {
                        $query->where('approval_status', $this->filter_status);
                    }
                })
                ->orderBy('created_at', 'desc')
                ->paginate(15)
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
                <p class="text-white font-bold text-sm leading-none">Special Request Operations</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            {{-- Toolbar Actions can go here --}}
        </div>
    </header>

    <main class="p-5 space-y-5">
        
        @if (session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        {{-- Filters Bar --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex flex-col md:flex-row gap-4">
                <div class="flex-1 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search accounts..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
                </div>
                
                <div class="w-full md:w-48">
                    <select wire:model.live="filter_exam_type" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium text-gray-700 transition-all">
                        <option value="">All Services</option>
                        <option value="ATKT">Backlog Run</option>
                        <option value="Additional">Extended Exams</option>
                        <option value="Re-evaluation">Corrections</option>
                        <option value="Re-verification">Counterchecks</option>
                        <option value="Photocopy-Review">Physical Copies</option>
                    </select>
                </div>

                <div class="w-full md:w-40">
                    <select wire:model.live="filter_status" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-bold text-gray-700 transition-all">
                        <option value="All">All Statuses</option>
                        <option value="Pending">Queue</option>
                        <option value="Approved">Verified</option>
                        <option value="Rejected">Rejected</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Main Table View --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Student ID</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Service Pipeline</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Clearance</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Audit Log</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Manage</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($registrations as $reg)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">
                                        {{ $reg->studentCourse->user->first_name }} {{ $reg->studentCourse->user->last_name }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 font-medium mt-0.5">
                                        {{ $reg->studentCourse->user->email }}
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-900 flex items-center gap-2">
                                        @php
                                            $eType = optional(optional(optional($reg->courseExamDetail)->exam)->examType)->name;
                                            $badgeColors = [
                                                'ATKT' => 'bg-red-100 text-red-800 border-red-200',
                                                'Additional' => 'bg-purple-100 text-purple-800 border-purple-200',
                                                'Re-evaluation' => 'bg-orange-100 text-orange-800 border-orange-200',
                                                'Re-verification' => 'bg-cyan-100 text-cyan-800 border-cyan-200',
                                                'Photocopy-Review' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                            ];
                                        @endphp
                                        <span class="px-2 py-0.5 border rounded-sm text-[10px] font-bold uppercase tracking-wider {{ $badgeColors[$eType] ?? 'bg-gray-100 border-gray-200 text-gray-700' }}">
                                            {{ $eType }}
                                        </span>
                                        {{ optional(optional($reg->courseExamDetail)->exam)->title ?? 'Blank' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 font-medium mt-1">
                                        {{ optional(optional(optional($reg->courseExamDetail)->semester)->courseAcademicYear)->course->name ?? 'Corrupt Data' }}
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($reg->payment_status === 'Paid')
                                        <div class="inline-flex items-center justify-center h-6 w-6 rounded-md bg-green-50 text-green-600 border border-green-100" title="Paid">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path></svg>
                                        </div>
                                    @elseif($reg->payment_status === 'Failed')
                                        <div class="inline-flex items-center justify-center h-6 w-6 rounded-md bg-red-50 text-red-600 border border-red-100" title="Failed">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M6 18L18 6M6 6l12 12"></path></svg>
                                        </div>
                                    @else
                                        <div class="inline-flex items-center justify-center h-6 w-6 rounded-md bg-yellow-50 text-yellow-600 border border-yellow-100" title="Pending">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($reg->approval_status === 'Approved')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-blue-100 text-blue-700 border border-blue-200">
                                            Approved
                                        </span>
                                    @elseif($reg->approval_status === 'Rejected')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-red-100 text-red-700 border border-red-200">
                                            Rejected
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 border border-gray-200">
                                            Pending Target
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 pr-6 text-right space-x-2 whitespace-nowrap">
                                    @if($reg->approval_status === 'Pending')
                                        <button wire:click="approve('{{ $reg->id }}')" class="px-3 py-1.5 bg-green-50 hover:bg-green-600 text-green-700 hover:text-white border border-green-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                            Commit
                                        </button>
                                        <button wire:click="reject('{{ $reg->id }}')" class="px-3 py-1.5 bg-white hover:bg-gray-50 text-gray-700 border border-gray-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                            Deny
                                        </button>
                                    @else
                                        <span class="text-xs font-bold text-gray-400 bg-gray-50 px-2 py-1 rounded border border-gray-100">Handled</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No active queue for this service.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($registrations->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $registrations->links() }}
                </div>
            @endif
        </div>
    </main>
</div>
