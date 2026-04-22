<?php

use App\Models\QuestionPaper;
use App\Models\Exam;
use App\Models\Subject;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Illuminate\Support\Facades\DB;

new #[Layout('layouts.app')] class extends Component {
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public $selectedExamId;

    public function mount()
    {
        if (!auth()->user()->hasPermissionTo('manage-exam-schedules')) {
            abort(403, 'Unauthorized access to the Vault.');
        }

        $latestExam = Exam::orderBy('year', 'desc')->orderBy('month', 'desc')->first();
        $this->selectedExamId = $latestExam ? $latestExam->id : null;
    }

    public function selectSetRandomly($subjectId)
    {
        $papers = QuestionPaper::where('exam_id', $this->selectedExamId)
            ->where('subject_id', $subjectId)
            ->get();

        if ($papers->count() === 0) return;

        QuestionPaper::where('exam_id', $this->selectedExamId)
            ->where('subject_id', $subjectId)
            ->update(['is_selected' => false, 'selection_type' => null]);

        $randomPaper = $papers->random();
        $randomPaper->update([
            'is_selected' => true,
            'selection_type' => 'Random',
            'selected_by' => auth()->id()
        ]);

        session()->flash('message', "Set-0{$randomPaper->set_number} randomly selected for Subject.");
    }

    public function selectSetManually($paperId)
    {
        $paper = QuestionPaper::findOrFail($paperId);
        
        QuestionPaper::where('exam_id', $paper->exam_id)
            ->where('subject_id', $paper->subject_id)
            ->update(['is_selected' => false, 'selection_type' => null]);

        $paper->update([
            'is_selected' => true,
            'selection_type' => 'Manual',
            'selected_by' => auth()->id()
        ]);

        session()->flash('message', "Manual selection confirmed for Set-0{$paper->set_number}.");
    }

    public function with(): array
    {
        $exams = Exam::with('examType')->get(); // FIXED RELATIONSHIP NAME HERE

        $stats = DB::table('question_papers')
            ->join('subjects', 'question_papers.subject_id', '=', 'subjects.id')
            ->where('exam_id', $this->selectedExamId)
            ->whereNull('question_papers.deleted_at')
            ->select(
                'subjects.id', 
                'subjects.name', 
                DB::raw('COUNT(*) as sets_count'), 
                DB::raw('MAX(CASE WHEN is_selected = true THEN 1 ELSE 0 END) as any_selected')
            )
            ->groupBy('subjects.id', 'subjects.name')
            ->get();

        $papers = QuestionPaper::with(['teacher', 'subject'])
            ->where('exam_id', $this->selectedExamId)
            ->orderBy('subject_id')
            ->orderBy('set_number')
            ->get()
            ->groupBy('subject_id');

        return [
            'exams' => $exams,
            'stats' => $stats,
            'groupedPapers' => $papers
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Question Paper Vault</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <select wire:model.live="selectedExamId" class="bg-gray-800 text-white border border-gray-700 rounded-lg px-3 py-1.5 font-bold text-xs">
                <option value="">-- Switch Exam --</option>
                @foreach($exams as $exam)
                    <option value="{{ $exam->id }}">{{ $exam->month }} {{ $exam->year }} - {{ optional($exam->examType)->name }}</option>
                @endforeach
            </select>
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

        {{-- Main Content --}}
        @if(!$selectedExamId)
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-16 text-center flex flex-col items-center">
                <div class="h-16 w-16 bg-gray-50 rounded-full flex items-center justify-center mb-4 border border-gray-100">
                    <svg class="h-8 w-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">Awaiting Exam Context</h3>
                <p class="text-sm text-gray-500 font-medium">Select an active exam cycle from the top right menu to view the submitted question papers.</p>
            </div>
        @elseif($stats->isEmpty())
            <div class="bg-gray-50 border-2 border-dashed border-gray-200 rounded-xl p-16 text-center flex flex-col items-center">
                <div class="h-16 w-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                    <svg class="h-8 w-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-400">Empty Vault</h3>
                <p class="text-sm text-gray-400 mt-2 font-medium">No question papers have been uploaded for this specific exam cycle yet.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                @foreach($stats as $stat)
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col">
                        <div class="p-5 border-b border-gray-100 flex-1">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h3 class="text-base font-bold text-gray-900 leading-tight mb-1">{{ $stat->name }}</h3>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-200 uppercase tracking-wider">
                                        ID: {{ substr($stat->id, -6) }}
                                    </span>
                                </div>
                                <div class="flex flex-col items-end">
                                    <span class="text-2xl font-black {{ $stat->sets_count >= 3 ? 'text-green-600' : 'text-blue-600' }} leading-none">
                                        {{ $stat->sets_count }}<span class="text-sm text-gray-300">/3</span>
                                    </span>
                                    <span class="text-[9px] font-bold text-gray-500 uppercase mt-1">Sets</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-3 gap-2 mb-5">
                                @foreach([1, 2, 3] as $setNum)
                                    @php 
                                        $paper = $groupedPapers[$stat->id]->where('set_number', $setNum)->first(); 
                                    @endphp
                                    <div class="py-2 px-1 rounded-lg border-2 flex flex-col items-center justify-center transition-all {{ $paper ? ($paper->is_selected ? 'bg-blue-50 border-blue-600' : 'bg-gray-50 border-gray-200') : 'bg-gray-50 border-dashed border-gray-200 opacity-50' }}">
                                        <span class="text-[10px] font-bold text-gray-500 uppercase mb-1">Set-0{{ $setNum }}</span>
                                        @if($paper)
                                            <div class="w-2.5 h-2.5 rounded-full {{ $paper->is_selected ? 'bg-blue-600 shadow-sm' : 'bg-green-500' }}"></div>
                                        @else
                                            <div class="w-2.5 h-2.5 rounded-full bg-gray-200"></div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="bg-gray-50 p-4 border-t border-gray-100 mt-auto">
                            @if($stat->sets_count > 0 && !$stat->any_selected)
                                <button wire:click="selectSetRandomly('{{ $stat->id }}')" class="w-full bg-gray-900 text-white font-bold text-xs py-2.5 rounded-lg hover:bg-gray-800 transition shadow-sm mb-3">
                                    Auto Select Randomly
                                </button>
                            @endif

                            <div x-data="{ open: false }" class="w-full">
                                <button @click="open = !open" class="w-full text-blue-600 hover:text-blue-800 font-bold text-xs text-center py-1 transition flex items-center justify-center gap-1">
                                    {{ $stat->any_selected ? 'Manage Selection' : 'View Options & Select Manually' }}
                                    <svg class="w-3 h-3 transition-transform" :class="{'rotate-180': open}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </button>
                                
                                <div x-show="open" x-collapse class="mt-4 space-y-3">
                                    @foreach($groupedPapers[$stat->id] ?? [] as $paper)
                                        <div class="flex items-center justify-between p-3 bg-white border {{ $paper->is_selected ? 'border-blue-300 ring-1 ring-blue-300 shadow-sm' : 'border-gray-200' }} rounded-lg transition-all">
                                            <div>
                                                <p class="text-xs font-bold text-gray-900">Set-0{{ $paper->set_number }}</p>
                                                <p class="text-[10px] font-medium text-gray-500 mt-0.5 whitespace-nowrap overflow-hidden text-ellipsis max-w-[120px]">
                                                    {{ $paper->teacher->first_name }} {{ substr($paper->teacher->last_name ?? '', 0, 1) }}.
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <a href="{{ Storage::url($paper->file_path) }}" target="_blank" class="p-1.5 bg-gray-50 hover:bg-gray-100 text-gray-600 rounded border border-gray-200 transition" title="View File">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                                </a>
                                                <button wire:click="selectSetManually('{{ $paper->id }}')" class="p-1.5 rounded border transition {{ $paper->is_selected ? 'bg-blue-600 border-blue-600 text-white' : 'bg-gray-50 hover:bg-gray-100 border-gray-200 text-gray-500' }}" title="{{ $paper->is_selected ? 'Currently Selected' : 'Select this Set' }}">
                                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path></svg>
                                                </button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </main>
</div>
