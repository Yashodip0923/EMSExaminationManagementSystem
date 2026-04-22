<?php

use App\Models\CourseExamDetail;
use App\Models\MarksEntrySession;
use App\Models\TeacherSubjectAssignment;
use App\Models\User;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    use WithPagination;

    public $teacher_subject_assignment_id = '';
    public $course_exam_detail_id = '';
    public $is_locked = false;
    public $is_active = true;
    public $session_id;
    public $isFormOpen = false;

    public function mount()
    {
        if (!auth()->user()->hasPermissionTo('manage-marks-entry')) {
            abort(403);
        }
    }

    public function create()
    {
        $this->resetForm();
        $this->isFormOpen = true;
    }

    public function resetForm()
    {
        $this->teacher_subject_assignment_id = '';
        $this->course_exam_detail_id = '';
        $this->is_locked = false;
        $this->is_active = true;
        $this->session_id = null;
    }

    public function save()
    {
        $this->validate([
            'teacher_subject_assignment_id' => 'required|exists:teacher_subject_assignments,id',
            'course_exam_detail_id' => 'required|exists:course_exam_details,id',
        ]);

        MarksEntrySession::updateOrCreate(
            ['id' => $this->session_id],
            [
                'teacher_subject_assignment_id' => $this->teacher_subject_assignment_id,
                'course_exam_detail_id' => $this->course_exam_detail_id,
                'is_locked' => $this->is_locked,
                'locked_by' => $this->is_locked ? auth()->id() : null,
                'locked_at' => $this->is_locked ? now() : null,
                'is_active' => $this->is_active,
            ]
        );

        session()->flash('message', $this->session_id ? 'Session Protocol Synchronized.' : 'New Entry Session Protocol Established.');
        $this->isFormOpen = false;
        $this->resetForm();
    }

    public function toggleLock($id)
    {
        $session = MarksEntrySession::findOrFail($id);
        $newLock = !$session->is_locked;
        $session->update([
            'is_locked' => $newLock,
            'locked_by' => $newLock ? auth()->id() : null,
            'locked_at' => $newLock ? now() : null,
        ]);
        
        $status = $newLock ? 'Locked' : 'Unlocked';
        session()->flash('message', "Session Protocol established as {$status}.");
    }

    public function edit($id)
    {
        $session = MarksEntrySession::findOrFail($id);
        $this->session_id = $session->id;
        $this->teacher_subject_assignment_id = $session->teacher_subject_assignment_id;
        $this->course_exam_detail_id = $session->course_exam_detail_id;
        $this->is_locked = $session->is_locked;
        $this->is_active = $session->is_active;
        $this->isFormOpen = true;
    }

    public function delete($id)
    {
        MarksEntrySession::findOrFail($id)->delete();
        session()->flash('message', 'Session Protocol Dissolved.');
    }

    public function with(): array
    {
        return [
            'assignments' => TeacherSubjectAssignment::with(['teacher', 'subjectTypeLink.semesterVerticalSubject.subject', 'subjectTypeLink.subjectType'])
                ->where('is_active', true)
                ->get(),
            'examDetails' => CourseExamDetail::with(['exam', 'courseAcademicYear.course'])
                ->where('is_active', true)
                ->get(),
            'sessions' => MarksEntrySession::with([
                    'teacherSubjectAssignment.teacher', 
                    'teacherSubjectAssignment.subjectTypeLink.semesterVerticalSubject.subject',
                    'teacherSubjectAssignment.subjectTypeLink.subjectType',
                    'courseExamDetail.exam'
                ])
                ->latest()
                ->paginate(15),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-900 leading-tight uppercase tracking-tighter">
                    {{ __('Marks Entry Control Center') }}
                </h2>
                <div class="flex items-center gap-2 mt-1">
                    <span class="text-[9px] font-black uppercase tracking-widest text-blue-600">Active Session Management</span>
                </div>
            </div>
            <div class="flex gap-4">
                <button wire:click="create" class="inline-flex items-center px-8 py-3 bg-gray-900 border border-transparent font-black text-xs text-white uppercase tracking-widest hover:bg-gray-800 transition-all shadow-2xl border-b-4 border-blue-600 active:scale-95">
                    Initialize Session
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            @if (session()->has('message'))
                <div class="bg-gray-900 text-white px-8 py-5 shadow-2xl font-black text-xs uppercase tracking-[0.2em] border-l-8 border-blue-600 animate-pulse">
                    ⚡ STATUS: {{ session('message') }}
                </div>
            @endif

            <div class="bg-white border border-gray-100 shadow-sm overflow-hidden">
                <div class="bg-gray-50 px-8 py-5 border-b border-gray-100 flex justify-between items-center">
                    <h3 class="text-[10px] font-black text-gray-600 uppercase tracking-[0.2em]">Operational Session Ledger</h3>
                    <span class="text-[9px] font-bold text-gray-400 uppercase tracking-widest">{{ $sessions->total() }} Signals Captured</span>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-100">
                        <thead class="bg-white">
                            <tr class="text-[10px] font-black text-gray-400 uppercase tracking-widest border-b border-gray-100">
                                <th class="px-8 py-5 text-left">Academic Persona & Subject</th>
                                <th class="px-8 py-5 text-left">Exam Event Protocol</th>
                                <th class="px-8 py-5 text-center">Security Lock</th>
                                <th class="px-8 py-5 text-right">Operations</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($sessions as $session)
                                <tr class="hover:bg-blue-50/30 transition-all group border-b border-gray-50">
                                    <td class="px-8 py-6">
                                        <div class="flex items-center">
                                            <div class="h-12 w-12 bg-gray-900 text-white flex items-center justify-center font-black text-lg shadow-xl lowercase">
                                                {{ substr($session->teacherSubjectAssignment->teacher->last_name, 0, 1) }}
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-[11px] font-black text-gray-900 uppercase tracking-tight">{{ $session->teacherSubjectAssignment->teacher->first_name }} {{ $session->teacherSubjectAssignment->teacher->last_name }}</div>
                                                <div class="text-[9px] text-gray-400 font-bold uppercase tracking-widest mt-1">
                                                    {{ $session->teacherSubjectAssignment->subjectTypeLink->semesterVerticalSubject->subject->name }} 
                                                    <span class="text-blue-600">[{{ $session->teacherSubjectAssignment->subjectTypeLink->subjectType->name }}]</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-8 py-6">
                                        <div class="text-[11px] font-black text-gray-800 uppercase tracking-tight">{{ $session->courseExamDetail->exam->name }}</div>
                                        <div class="text-[9px] text-gray-400 font-bold uppercase tracking-widest mt-1">Term Code: {{ $session->courseExamDetail->exam->exam_term_code }}</div>
                                    </td>
                                    <td class="px-8 py-6 text-center">
                                        <button wire:click="toggleLock('{{ $session->id }}')" class="group flex flex-col items-center mx-auto transition-transform active:scale-90">
                                            <div class="mb-2 p-2 rounded-sm {{ $session->is_locked ? 'bg-red-50 text-red-600 border border-red-100' : 'bg-green-50 text-green-600 border border-green-100' }}">
                                                @if($session->is_locked)
                                                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" /></svg>
                                                @else
                                                    <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path d="M10 2a5 5 0 00-5 5v2a2 2 0 00-2 2v5a2 2 0 002 2h10a2 2 0 002-2v-5a2 2 0 00-2-2H7V7a3 3 0 016 0v.5a.5.5 0 001 0V7a5 5 0 00-5-5z" /></svg>
                                                @endif
                                            </div>
                                            <span class="text-[8px] font-black uppercase tracking-widest {{ $session->is_locked ? 'text-red-700' : 'text-green-700' }}">
                                                {{ $session->is_locked ? 'Locked' : 'Unlocked' }}
                                            </span>
                                        </button>
                                    </td>
                                    <td class="px-8 py-6 text-right space-x-2 whitespace-nowrap">
                                        <button wire:click="edit('{{ $session->id }}')" class="inline-flex items-center px-4 py-2 bg-gray-50 text-gray-600 border border-gray-200 font-black text-[9px] uppercase tracking-widest hover:bg-gray-900 hover:text-white transition-all shadow-sm">
                                            Modify
                                        </button>
                                        <button wire:click="delete('{{ $session->id }}')" wire:confirm="Remove this session protocol?" class="inline-flex items-center px-4 py-2 bg-red-50 text-red-700 border border-red-200 font-black text-[9px] uppercase tracking-widest hover:bg-red-600 hover:text-white transition-all shadow-sm">
                                            Dissolve
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-32 text-center text-gray-400 font-black uppercase tracking-widest italic opacity-40 bg-gray-50/50">
                                        No entry session protocols discovered in current cycle
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-8">
                {{ $sessions->links() }}
            </div>

            {{-- Session Setup Modal --}}
            <x-modal name="session-modal" :show="$isFormOpen" maxWidth="xl">
                <div class="relative overflow-hidden">
                    <div class="h-2 bg-blue-600"></div>
                    <div class="p-10">
                        <div class="flex justify-between items-start mb-10 pb-6 border-b border-gray-50">
                            <div>
                                <h2 class="text-2xl font-black text-gray-900 uppercase tracking-tighter">
                                    {{ $session_id ? 'Synchronize Protocol' : 'Setup Entry Protocol' }}
                                </h2>
                                <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1">Configure teacher access & exam mapping</p>
                            </div>
                            <button wire:click="$set('isFormOpen', false)" class="text-gray-400 hover:text-red-600 transition-all p-2 bg-gray-50 rounded">
                                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <div class="space-y-10">
                            <div>
                                <label class="block text-[10px] text-gray-400 font-black uppercase tracking-widest mb-4 ml-1">Teacher & Subject Matrix Assignment</label>
                                <select wire:model="teacher_subject_assignment_id" class="w-full border-gray-200 py-4 font-black text-sm uppercase tracking-wider bg-gray-50/50 focus:border-blue-500 shadow-inner">
                                    <option value="">-- Choose Assignment Node --</option>
                                    @foreach($assignments as $a)
                                        <option value="{{ $a->id }}">{{ $a->teacher->first_name }} {{ $a->teacher->last_name }} - {{ $a->subjectTypeLink->semesterVerticalSubject->subject->name }} ({{ $a->subjectTypeLink->subjectType->name }})</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('teacher_subject_assignment_id')" class="mt-2" />
                            </div>

                            <div>
                                <label class="block text-[10px] text-gray-400 font-black uppercase tracking-widest mb-4 ml-1">Exam Event & Scheduling Protocol</label>
                                <select wire:model="course_exam_detail_id" class="w-full border-gray-200 py-4 font-black text-sm uppercase tracking-wider bg-gray-50/50 focus:border-blue-500 shadow-inner">
                                    <option value="">-- Choose Exam Event --</option>
                                    @foreach($examDetails as $ed)
                                        <option value="{{ $ed->id }}">{{ $ed->exam->name }} [{{ $ed->courseAcademicYear->course->name }}]</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('course_exam_detail_id')" class="mt-2" />
                            </div>

                            <div class="grid grid-cols-2 gap-6">
                                <label class="flex items-center gap-4 p-6 bg-gray-50 border-2 border-dashed border-gray-200 hover:border-blue-600 hover:bg-white transition-all cursor-pointer group">
                                    <input type="checkbox" wire:model="is_locked" class="h-5 w-5 text-blue-600 focus:ring-0 border-gray-300">
                                    <div class="flex flex-col">
                                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-900">Enforce Lock</span>
                                        <span class="text-[8px] text-gray-400 font-bold uppercase mt-1">Immediate Hardware Restriction</span>
                                    </div>
                                </label>
                                <label class="flex items-center gap-4 p-6 bg-gray-50 border-2 border-dashed border-gray-200 hover:border-blue-600 hover:bg-white transition-all cursor-pointer group">
                                    <input type="checkbox" wire:model="is_active" class="h-5 w-5 text-blue-600 focus:ring-0 border-gray-300">
                                    <div class="flex flex-col">
                                        <span class="text-[10px] font-black uppercase tracking-widest text-gray-900">Protocol Active</span>
                                        <span class="text-[8px] text-gray-400 font-bold uppercase mt-1">Live Signal Broadcasting</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="mt-12 pt-8 border-t border-gray-100 flex justify-end gap-3">
                            <button wire:click="$set('isFormOpen', false)" class="px-8 py-3 bg-white border border-gray-300 font-black text-[10px] text-gray-600 uppercase tracking-widest hover:bg-gray-50 transition-all shadow-sm">
                                Abort
                            </button>
                            <button wire:click="save" class="px-10 py-3 bg-gray-900 text-white font-black text-[10px] uppercase tracking-widest hover:bg-gray-800 transition-all shadow-2xl border-b-4 border-blue-600 active:scale-95">
                                Establish Session
                            </button>
                        </div>
                    </div>
                </div>
            </x-modal>

        </div>
    </div>
</div>
