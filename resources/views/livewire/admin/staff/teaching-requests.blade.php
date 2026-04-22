<?php

use App\Models\SubjectTeachingRequest;
use App\Models\TeacherSubjectAssignment;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    public $view = 'hod'; // hod or committee

    public function mount()
    {
        if (!auth()->user()->hasPermissionTo('manage-marks-entry')) {
            abort(403);
        }
    }

    public function processHod($id, $status)
    {
        $req = SubjectTeachingRequest::findOrFail($id);
        $req->update([
            'hod_approval' => $status,
            'hod_id' => auth()->id()
        ]);
        
        $msg = $status === 'Approved' ? 'Department approval granted.' : 'Request rejected.';
        session()->flash('message', $msg);
    }

    public function processCommittee($id, $status, $asExaminer = false)
    {
        $req = SubjectTeachingRequest::findOrFail($id);
        $req->update([
            'exam_committee_approval' => $status,
            'exam_committee_id' => auth()->id(),
            'is_assigned_as_examiner' => $asExaminer
        ]);

        if ($status === 'Approved') {
            TeacherSubjectAssignment::create([
                'id' => \Illuminate\Support\Str::ulid(),
                'teacher_id' => $req->teacher_id,
                'semester_vertical_subject_type_id' => $req->semester_vertical_subject_type_id,
                'is_active' => true,
                'assigned_by' => auth()->id(),
            ]);
        }
        
        $msg = $status === 'Approved' ? 'Global assignment approved.' : 'Request rejected.';
        session()->flash('message', $msg);
    }

    public function with(): array
    {
        return [
            'hodRequests' => SubjectTeachingRequest::with(['teacher', 'subjectTypeLink.subject', 'subjectTypeLink.semesterVerticalSubject.semesterVertical.semester.courseAcademicYear.course'])
                ->where('hod_approval', 'Pending')
                ->latest()
                ->get(),
            'committeeRequests' => SubjectTeachingRequest::with(['teacher', 'subjectTypeLink.subject', 'subjectTypeLink.semesterVerticalSubject.semesterVertical.semester.courseAcademicYear.course'])
                ->where('hod_approval', 'Approved')
                ->where('exam_committee_approval', 'Pending')
                ->latest()
                ->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">View Teaching Requests</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="$set('view', 'hod')" class="px-4 py-2 text-sm font-bold border-b-2 transition-all {{ $view === 'hod' ? 'border-blue-500 text-blue-400' : 'border-transparent text-gray-400 hover:text-gray-300' }}">
                Department Requests
            </button>
            <button wire:click="$set('view', 'committee')" class="px-4 py-2 text-sm font-bold border-b-2 transition-all {{ $view === 'committee' ? 'border-blue-500 text-blue-400' : 'border-transparent text-gray-400 hover:text-gray-300' }}">
                Committee Approvals
            </button>
        </div>
    </header>

    <main class="p-5 space-y-5">
        
        @if (session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        {{-- Requests Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                <h2 class="text-sm font-bold text-gray-900 uppercase">
                    {{ $view === 'hod' ? 'Pending Department Approvals (HOD)' : 'Pending Committee Approvals' }}
                </h2>
                <span class="text-xs font-bold text-blue-700 bg-blue-50 px-2.5 py-1 rounded-md border border-blue-200 shadow-sm">
                    {{ $view === 'hod' ? $hodRequests->count() : $committeeRequests->count() }} Requests
                </span>
            </div>

            <div class="p-5">
                @if($view === 'hod')
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @forelse($hodRequests as $req)
                            <div class="bg-white border text-gray-800 border-gray-200 rounded-xl p-5 hover:shadow-md hover:border-blue-300 transition-all flex flex-col justify-between">
                                <div>
                                    <div class="flex items-center gap-4 mb-4 pb-4 border-b border-gray-50">
                                        <div class="h-12 w-12 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center font-bold text-lg shadow-sm">
                                            {{ strtoupper(substr($req->teacher->first_name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-gray-900">{{ $req->teacher->first_name }} {{ $req->teacher->last_name }}</div>
                                            <div class="text-xs text-gray-500 mt-0.5">{{ $req->teacher->email }}</div>
                                        </div>
                                    </div>

                                    <div class="space-y-3 mb-5">
                                        <div class="bg-gray-50 p-3 rounded-lg border border-gray-100">
                                            <div class="text-xs font-bold text-gray-500 mb-1 uppercase">Requested Subject</div>
                                            <div class="text-sm font-bold text-gray-900 leading-tight">
                                                {{ $req->subjectTypeLink->subject->name }} ({{ $req->subjectTypeLink->subject->code }})
                                            </div>
                                            <div class="flex flex-wrap gap-2 mt-2">
                                                <span class="text-xs font-medium bg-white text-gray-600 px-2 py-0.5 rounded border border-gray-200">
                                                    {{ $req->subjectTypeLink->semesterVerticalSubject->semesterVertical->semester->courseAcademicYear->course->name }}
                                                </span>
                                                <span class="text-xs font-medium bg-blue-50 text-blue-700 px-2 py-0.5 rounded border border-blue-200">
                                                    Phase {{ $req->subjectTypeLink->semesterVerticalSubject->semesterVertical->semester->semester_number }}
                                                </span>
                                            </div>
                                        </div>

                                        @if($req->request_notes)
                                            <div class="text-xs text-gray-600 p-3 rounded-lg bg-yellow-50/50 border border-yellow-100 italic">
                                                "{{ $req->request_notes }}"
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex gap-3">
                                    <button wire:click="processHod('{{ $req->id }}', 'Rejected')" class="flex-1 bg-white text-gray-700 border border-gray-300 hover:bg-red-50 hover:text-red-700 hover:border-red-200 py-2.5 rounded-lg text-sm font-bold transition-all">
                                        Reject
                                    </button>
                                    <button wire:click="processHod('{{ $req->id }}', 'Approved')" class="flex-[2] bg-gray-900 hover:bg-gray-800 text-white shadow-md py-2.5 rounded-lg text-sm font-bold transition-all">
                                        Recommend
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full py-16 text-center bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                <p class="text-sm font-bold text-gray-500">No pending requests</p>
                                <p class="text-xs text-gray-400 mt-1">There are no department teaching requests to review.</p>
                            </div>
                        @endforelse
                    </div>

                @else
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        @forelse($committeeRequests as $req)
                            <div class="bg-white border border-gray-200 rounded-xl p-5 hover:shadow-md hover:border-blue-300 transition-all flex flex-col justify-between relative overflow-hidden">
                                <div class="absolute top-0 right-0 p-2">
                                    <span class="bg-green-100 text-green-700 text-[10px] font-bold px-2 py-1 rounded shadow-sm border border-green-200">
                                        Approved by HOD
                                    </span>
                                </div>
                                
                                <div>
                                    <div class="flex items-center gap-4 mb-4 pb-4 border-b border-gray-50 pt-3">
                                        <div class="h-12 w-12 bg-blue-100 text-blue-700 rounded-lg flex items-center justify-center font-bold text-lg shadow-sm">
                                            {{ strtoupper(substr($req->teacher->first_name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="text-sm font-bold text-gray-900">{{ $req->teacher->first_name }} {{ $req->teacher->last_name }}</div>
                                            <div class="text-xs text-gray-500 mt-0.5">{{ $req->teacher->email }}</div>
                                            <div class="text-xs text-gray-400 mt-0.5">Updated {{ $req->updated_at->diffForHumans() }}</div>
                                        </div>
                                    </div>

                                    <div class="bg-gray-50 p-4 rounded-lg border border-gray-100 mb-5">
                                        <h3 class="text-sm font-bold text-gray-900 leading-tight">
                                            {{ $req->subjectTypeLink->subject->name }}
                                        </h3>
                                        <div class="flex flex-wrap items-center mt-2.5 gap-2">
                                            <span class="text-xs bg-white text-gray-600 px-2 py-1 rounded-md font-medium border border-gray-200 shadow-sm">
                                                {{ $req->subjectTypeLink->semesterVerticalSubject->semesterVertical->semester->courseAcademicYear->course->name }}
                                            </span>
                                            <span class="text-xs bg-blue-50 text-blue-700 px-2 py-1 rounded-md font-medium border border-blue-200">
                                                Phase {{ $req->subjectTypeLink->semesterVerticalSubject->semesterVertical->semester->semester_number }}
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-2">
                                    <div class="flex gap-2">
                                        <button wire:click="processCommittee('{{ $req->id }}', 'Rejected')" class="bg-white text-gray-700 border border-gray-300 hover:bg-red-50 hover:text-red-700 hover:border-red-200 py-2.5 px-3 rounded-lg text-sm font-bold transition-all">
                                            Reject
                                        </button>
                                        <button wire:click="processCommittee('{{ $req->id }}', 'Approved', false)" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white shadow-sm py-2.5 rounded-lg text-sm font-bold transition-all">
                                            Approve as Teacher
                                        </button>
                                    </div>
                                    <button wire:click="processCommittee('{{ $req->id }}', 'Approved', true)" class="w-full bg-gray-900 hover:bg-gray-800 text-white shadow-md py-2.5 rounded-lg text-sm font-bold transition-all">
                                        Approve as Teacher & Examiner
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="col-span-full py-16 text-center bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                <p class="text-sm font-bold text-gray-500">No committee approvals needed</p>
                                <p class="text-xs text-gray-400 mt-1">There are no requests waiting for committee finalization.</p>
                            </div>
                        @endforelse
                    </div>

                @endif
            </div>
        </div>

    </main>
</div>
