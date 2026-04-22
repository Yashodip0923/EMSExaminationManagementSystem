<?php

use App\Models\QuestionPaper;
use App\Models\Exam;
use App\Models\TeacherSubjectAssignment;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

new #[Layout('layouts.app')] class extends Component {
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    use WithFileUploads;

    public $paper1, $paper2, $paper3;
    public $selectedAssignmentId;
    public $selectedExamId;

    public function mount()
    {
        if (!auth()->user()->hasRole(['Teacher', 'Admin', 'HOD', 'Principal'])) {
            abort(403, 'Unauthorized access.');
        }
    }

    public function upload($setNumber, $assignmentId, $examId)
    {
        $this->selectedAssignmentId = $assignmentId;
        $this->selectedExamId = $examId;

        $this->validate([
            "paper{$setNumber}" => 'required|file|mimes:pdf,docx,doc|max:5120', // 5MB limit
            'selectedAssignmentId' => 'required',
            'selectedExamId' => 'required',
        ]);

        $assignment = TeacherSubjectAssignment::with('subjectTypeLink.semesterVerticalSubject.subject')->find($this->selectedAssignmentId);
        $subjectId = $assignment->subjectTypeLink->semesterVerticalSubject->subject_id;

        $file = $this->{"paper{$setNumber}"};
        $filename = $file->getClientOriginalName();
        $path = $file->storeAs(
            "question-papers/exam-{$this->selectedExamId}/subject-{$subjectId}",
            "set-{$setNumber}-" . Str::random(8) . "." . $file->getClientOriginalExtension()
        );

        QuestionPaper::updateOrCreate(
            [
                'exam_id' => $this->selectedExamId,
                'subject_id' => $subjectId,
                'teacher_id' => auth()->id(),
                'set_number' => $setNumber,
            ],
            [
                'id' => Str::ulid(),
                'file_path' => $path,
                'original_filename' => $filename,
            ]
        );

        $this->{"paper{$setNumber}"} = null;
        session()->flash('message', "Set {$setNumber} successfully uploaded: {$filename}");
    }

    public function with(): array
    {
        $teacherId = auth()->id();
        
        $assignments = TeacherSubjectAssignment::where('teacher_id', $teacherId)
            ->where('is_active', true)
            ->with(['subjectTypeLink.semesterVerticalSubject.subject', 'subjectTypeLink.subjectType'])
            ->get();

        $assignmentDetails = $assignments->map(function($assignment) {
            $exams = \DB::table('exam_timetables')
                ->join('course_exam_details', 'exam_timetables.course_exam_detail_id', '=', 'course_exam_details.id')
                ->join('exams', 'course_exam_details.exam_id', '=', 'exams.id')
                ->join('exam_types', 'exams.exam_type_id', '=', 'exam_types.id')
                ->where('exam_timetables.semester_vertical_subject_type_id', $assignment->semester_vertical_subject_type_id)
                ->select('exams.id', 'exams.month', 'exams.year', 'exam_types.name as type_name')
                ->get();

            return [
                'assignment' => $assignment,
                'exams' => $exams
            ];
        });

        $uploadedPapers = QuestionPaper::where('teacher_id', $teacherId)->get();

        return [
            'assignmentDetails' => $assignmentDetails,
            'uploadedPapers' => $uploadedPapers
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Question Paper Uploads</p>
                <p class="text-xs text-gray-400 mt-0.5">Secure Document Terminal</p>
            </div>
        </div>
        <div>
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

        <div class="grid grid-cols-1 gap-6">
            @forelse($assignmentDetails as $detail)
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
                    <div class="h-1 bg-blue-600"></div>
                    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex flex-col md:flex-row justify-between items-start md:items-center gap-3 relative">
                        <div>
                            <h3 class="font-bold text-gray-900 text-sm leading-tight">{{ $detail['assignment']->subjectTypeLink->semesterVerticalSubject->subject->name }}</h3>
                            <p class="text-xs text-gray-500 font-medium">Please provide 3 distinct sets per subject.</p>
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded text-xs font-bold bg-blue-100 text-blue-700 border border-blue-200">
                            {{ $detail['assignment']->subjectTypeLink->subjectType->name }} Type
                        </span>
                    </div>

                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            @foreach([1, 2, 3] as $set)
                                @php 
                                    $currentActiveExam = $detail['exams']->first();
                                    $isUploaded = $uploadedPapers->where('subject_id', $detail['assignment']->subjectTypeLink->semesterVerticalSubject->subject_id)
                                                                 ->where('exam_id', $currentActiveExam->id ?? null)
                                                                 ->where('set_number', $set)
                                                                 ->first();
                                @endphp

                                <div class="relative bg-white border-2 rounded-xl p-5 transition-all flex flex-col items-center text-center {{ $isUploaded ? 'border-green-200 bg-green-50 shadow-sm' : 'border-dashed border-gray-200 hover:border-blue-300' }}">
                                    @if($isUploaded)
                                        <div class="absolute top-3 right-3 text-green-600">
                                            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                                        </div>
                                    @endif

                                    <div class="h-12 w-12 rounded-full {{ $isUploaded ? 'bg-green-100 text-green-600' : 'bg-gray-100 text-gray-600' }} flex items-center justify-center font-bold text-lg mb-4">
                                        {{ $set }}
                                    </div>

                                    <h4 class="text-xs font-bold text-gray-900 mb-1">Set {{ $set }}</h4>
                                    
                                    @if($isUploaded)
                                        <p class="text-[11px] text-green-700 font-medium mb-4 break-all max-w-full px-2 truncate" title="{{ $isUploaded->original_filename }}">{{ $isUploaded->original_filename }}</p>
                                        <div class="mt-auto w-full">
                                            <input type="file" wire:model="paper{{ $set }}" class="hidden" id="retry-{{ $detail['assignment']->id }}-{{ $set }}">
                                            <label for="retry-{{ $detail['assignment']->id }}-{{ $set }}" class="cursor-pointer block w-full py-2 bg-white border border-gray-300 rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">Replace File</label>
                                        </div>
                                    @else
                                        <p class="text-[10px] text-gray-500 font-medium mb-4">PDF or DOCX
Max 5MB</p>
                                        
                                        <input type="file" wire:model="paper{{ $set }}" class="hidden" id="upload-{{ $detail['assignment']->id }}-{{ $set }}">
                                        
                                        <div class="mt-auto w-full">
                                            @if($this->{"paper{$set}"})
                                                <div class="flex flex-col w-full gap-2">
                                                    <span class="text-[10px] text-blue-600 font-medium truncate px-1" title="{{ $this->{"paper{$set}"}->getClientOriginalName() }}">{{ $this->{"paper{$set}"}->getClientOriginalName() }}</span>
                                                    <button wire:click="upload({{ $set }}, '{{ $detail['assignment']->id }}', '{{ $currentActiveExam->id ?? '' }}')" 
                                                            wire:loading.attr="disabled"
                                                            class="w-full bg-blue-600 text-white py-2 rounded-lg text-xs font-bold hover:bg-blue-700 transition shadow-sm">
                                                        Upload Now
                                                    </button>
                                                </div>
                                            @else
                                                <label for="upload-{{ $detail['assignment']->id }}-{{ $set }}" class="cursor-pointer block w-full py-2 bg-gray-50 border border-gray-200 rounded-lg text-gray-700 text-xs font-bold hover:bg-gray-100 hover:text-gray-900 transition shadow-sm">
                                                    Select File
                                                </label>
                                            @endif
                                        </div>
                                    @endif

                                    <div wire:loading wire:target="paper{{ $set }}" class="absolute inset-0 bg-white/90 rounded-xl flex flex-col items-center justify-center z-10 p-2">
                                        <div class="w-6 h-6 border-2 border-blue-600 border-t-transparent rounded-full animate-spin mb-2"></div>
                                        <span class="text-[10px] font-bold text-gray-600">Reading...</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-16 text-center">
                    <svg class="h-12 w-12 mx-auto text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <h3 class="text-lg font-bold text-gray-700 mb-1">No Assigned Subjects</h3>
                    <p class="text-sm text-gray-500 font-medium max-w-sm mx-auto">You do not have any subjects active for question paper submission at this moment.</p>
                </div>
            @endforelse
        </div>

    </main>
</div>
