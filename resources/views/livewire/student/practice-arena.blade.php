<?php

use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use App\Models\Subject;
use App\Models\StudentCourse;
use App\Services\AiService;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public $subjects = [];
    public $selectedSubjectId = null;
    public $analysis = null;
    public $mockTest = null;
    public $isAnalyzing = false;
    public $isGenerating = false;

    public function mount()
    {
        // Fetch subjects for the current student
        $studentCourse = StudentCourse::where('user_id', auth()->id())->first();
        if ($studentCourse) {
            $this->subjects = $studentCourse->subjects()
                ->with('semesterVerticalSubject.subject')
                ->get()
                ->pluck('semesterVerticalSubject.subject');
        } else {
            // Fallback for demo users who might not have courses assigned yet
            $this->subjects = Subject::limit(5)->get();
        }

        if ($this->subjects->count() > 0) {
            $this->selectedSubjectId = $this->subjects->first()->id;
        }
    }

    public function analyzeWeightage(AiService $ai)
    {
        $this->isAnalyzing = true;
        $subject = Subject::find($this->selectedSubjectId);
        if ($subject) {
            $this->analysis = $ai->getTopicWeightage($subject);
        }
        $this->isAnalyzing = false;
    }

    public function generateTest(AiService $ai)
    {
        $this->isGenerating = true;
        $subject = Subject::find($this->selectedSubjectId);
        if ($subject) {
            $this->mockTest = $ai->generateQuestionPaper($subject);
            if (!$this->analysis) {
                $this->analysis = $ai->getTopicWeightage($subject);
            }
        }
        $this->isGenerating = false;
    }
}; ?>

<div class="min-h-screen bg-gray-100 pb-20">
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            {{-- Accent Icon Box --}}
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Practice Arena</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">AI-Powered Mock Tests & Weightage Analysis</p>
            </div>
        </div>
    </header>

    <main class="p-5 max-w-5xl mx-auto space-y-6">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
            {{-- Control Panel --}}
            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative">
                    <div class="h-1 w-full bg-blue-600 absolute top-0 left-0"></div>
                    <div class="p-5 space-y-5">
                        <div>
                            <label class="block text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-2">Select Subject</label>
                            <select wire:model="selectedSubjectId" class="w-full border-gray-100 bg-gray-50/50 rounded-xl font-bold py-2.5 px-3 focus:ring-blue-500 border-2 text-xs">
                                @foreach($subjects as $subject)
                                    <option value="{{ $subject->id }}">{{ $subject->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-2">
                            <button wire:click="analyzeWeightage" wire:loading.attr="disabled" class="w-full bg-gray-900 hover:bg-gray-800 text-white font-bold py-3 rounded-xl text-[10px] uppercase tracking-widest shadow-md transition-all active:scale-95 flex items-center justify-center">
                                <span wire:loading.remove wire:target="analyzeWeightage">Analyze Weightage</span>
                                <span wire:loading wire:target="analyzeWeightage" class="flex items-center gap-2">
                                    <svg class="animate-spin h-3 w-3 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    Scanning...
                                </span>
                            </button>
                            
                            <button wire:click="generateTest" wire:loading.attr="disabled" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl text-[10px] uppercase tracking-widest shadow-md transition-all active:scale-95 flex items-center justify-center">
                                <span wire:loading.remove wire:target="generateTest">Generate Mock Paper</span>
                                <span wire:loading wire:target="generateTest" class="flex items-center gap-2">
                                    <svg class="animate-spin h-3 w-3 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    Drafting...
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- AI Insights Block --}}
                <div class="bg-gray-900 rounded-xl p-6 relative overflow-hidden shadow-lg border border-gray-800">
                    <div class="absolute -top-10 -right-10 h-32 w-32 bg-blue-600/20 rounded-full blur-3xl"></div>
                    <div class="relative">
                        <p class="text-[10px] font-black text-blue-400 uppercase tracking-widest mb-4 flex items-center gap-2">
                            <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            AI Study Insights
                        </p>
                        <ul class="space-y-4">
                            <li class="flex gap-3">
                                <div class="h-5 w-5 bg-white/10 rounded-lg flex items-center justify-center text-white text-[9px] font-black shrink-0 border border-white/10">01</div>
                                <p class="text-[10px] text-gray-400 leading-relaxed font-bold">Focus on 'High Weightage' topics first to secure passing marks faster.</p>
                            </li>
                            <li class="flex gap-3">
                                <div class="h-5 w-5 bg-white/10 rounded-lg flex items-center justify-center text-white text-[9px] font-black shrink-0 border border-white/10">02</div>
                                <p class="text-[10px] text-gray-400 leading-relaxed font-bold">Generated papers simulate the actual exam format (Summer 2026).</p>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>

            {{-- Result Area --}}
            <div class="lg:col-span-3 space-y-6">
                @if($analysis)
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative">
                        <div class="h-1 w-full bg-blue-600 absolute top-0 left-0"></div>
                        <div class="p-6">
                            <div class="mb-8 flex items-center justify-between border-b border-gray-50 pb-4">
                                <div>
                                    <h4 class="text-sm font-bold text-gray-900 leading-none">Topic Weightage analysis</h4>
                                    <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-2">calculated based on historical examination trends</p>
                                </div>
                                <div class="bg-blue-50 text-blue-600 px-3 py-1 rounded-lg text-[10px] font-black uppercase tracking-widest border border-blue-100">AI Generated</div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach($analysis as $item)
                                    <div class="bg-gray-50/50 border border-gray-100 p-4 rounded-xl group hover:border-blue-200 transition-colors">
                                        <div class="flex justify-between items-center mb-3">
                                            <span class="text-xs font-bold text-gray-900 uppercase tracking-tight">{{ $item['topic'] }}</span>
                                            <span class="text-sm font-black text-blue-600 font-mono">{{ $item['weightage'] }}%</span>
                                        </div>
                                        <div class="w-full bg-gray-200 h-1.5 rounded-full overflow-hidden">
                                            <div class="bg-blue-600 h-full rounded-full group-hover:bg-blue-500 transition-all duration-1000" style="width: {{ $item['weightage'] }}%"></div>
                                        </div>
                                        <div class="mt-3 flex items-center justify-between">
                                            <span class="text-[8px] font-bold text-gray-400 uppercase tracking-widest">Difficulty</span>
                                            <span class="text-[8px] font-black text-gray-900 uppercase tracking-widest">{{ $item['difficulty'] }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                @if($mockTest)
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative">
                        <div class="h-1 w-full bg-gray-900 absolute top-0 left-0"></div>
                        <div class="bg-gray-900 px-8 py-10 flex flex-col md:flex-row justify-between items-center gap-6 relative overflow-hidden">
                            <div class="absolute top-0 right-0 -mt-16 -mr-16 h-48 w-48 bg-blue-600/20 rounded-full blur-3xl"></div>
                            
                            <div class="relative text-center md:text-left">
                                <h4 class="text-2xl font-black text-white uppercase tracking-tighter italic leading-none">Practice Examination Paper</h4>
                                <p class="text-[10px] text-blue-400 font-black uppercase tracking-widest mt-3">ELECTRONIC-ADMIN-CODE: AI-GEN-{{ substr(Str::ulid(), -8) }} | FULL MARKS: 100</p>
                            </div>

                            <button class="bg-white hover:bg-gray-50 text-gray-900 px-8 py-3.5 rounded-xl text-[10px] font-black uppercase tracking-widest shadow-xl transition-all transform active:scale-95 flex items-center gap-3 shrink-0">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a2 2 0 002 2h12a2 2 0 002-2v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                Extract to PDF
                            </button>
                        </div>

                        <div class="p-8 md:p-12 space-y-12 bg-gray-50/20">
                            @foreach($mockTest as $section)
                                <div>
                                    <div class="flex items-center gap-4 mb-8">
                                        <h5 class="text-[10px] font-black uppercase tracking-widest text-blue-600 whitespace-nowrap bg-blue-50 px-3 py-1 rounded-lg border border-blue-100">{{ $section['section'] }}</h5>
                                        <div class="h-px bg-gray-200 flex-1"></div>
                                    </div>
                                    <div class="space-y-8 pl-6 border-l-2 border-gray-100">
                                        @foreach($section['questions'] as $index => $question)
                                            <div class="flex gap-4 group">
                                                <span class="text-[10px] font-black text-gray-300 group-hover:text-blue-500 transition-colors mt-0.5 font-mono">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}.</span>
                                                <p class="text-xs text-gray-700 font-bold tracking-tight leading-relaxed flex-1 group-hover:text-gray-900 transition-colors lowercase first-letter:uppercase">{{ $question }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(!$analysis && !$mockTest)
                    <div class="bg-white rounded-xl border-2 border-dashed border-gray-200 p-24 text-center group flex flex-col items-center justify-center space-y-6">
                        <div class="w-16 h-16 bg-gray-50 rounded-2xl flex items-center justify-center group-hover:bg-blue-50 transition-colors">
                            <svg class="h-8 w-8 text-gray-200 group-hover:text-blue-400 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-black text-gray-300 uppercase tracking-tighter italic">Analysis Engine Standby</h3>
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-2">Choose a subject from the left panel to begin</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </main>
</div>
