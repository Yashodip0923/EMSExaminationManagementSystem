<?php

use App\Models\Course;
use App\Models\AcademicYear;
use App\Models\CourseAcademicYear;
use App\Models\Semester;
use App\Models\SemesterVertical;
use App\Models\SubjectVertical;
use App\Models\Subject;
use App\Models\SemesterVerticalSubject;
use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;

new #[Layout('layouts.app')] class extends Component
{
    public $search = '';
    public $selectedCourseId;
    public $activeAYId;
    
    // Modal states
    public $isOpen = false;
    public $isSubjectModalOpen = false;
    
    // Form data
    public $semester_number;
    public $selected_semester_id;
    public $subject_id;
    public $vertical_id;
    public $subject_fee = 0;
    public $credits = 0;
    
    // Quick Add Subject
    public $isNewSubject = false;
    public $new_subject_name;
    public $new_subject_code;

    public function mount()
    {
        $activeAY = AcademicYear::where('is_active', true)->first();
        $this->activeAYId = $activeAY ? $activeAY->id : null;
    }

    public function selectCourse($id)
    {
        $this->selectedCourseId = $id;
    }

    public function addSemester()
    {
        if (!$this->selectedCourseId || !$this->activeAYId) return;

        $cay = CourseAcademicYear::firstOrCreate([
            'course_id' => $this->selectedCourseId,
            'academic_year_id' => $this->activeAYId
        ]);

        $maxSem = Semester::where('course_academic_year_id', $cay->id)->max('semester_number') ?: 0;

        Semester::create([
            'course_academic_year_id' => $cay->id,
            'semester_number' => $maxSem + 1,
            'is_active' => true
        ]);

        $this->dispatch('refresh-data');
    }

    public function openSubjectModal($semesterId)
    {
        $this->selected_semester_id = $semesterId;
        $this->isSubjectModalOpen = true;
        // Reset fields
        $this->reset(['subject_id', 'vertical_id', 'subject_fee', 'credits', 'isNewSubject', 'new_subject_name', 'new_subject_code']);
    }

    public function addSubject()
    {
        $rules = [
            'vertical_id' => 'required',
            'subject_fee' => 'required|numeric',
            'credits' => 'required|numeric'
        ];

        if ($this->isNewSubject) {
            $rules['new_subject_name'] = 'required|string|max:255';
            $rules['new_subject_code'] = 'required|string|max:255|unique:subjects,short_name';
        } else {
            $rules['subject_id'] = 'required';
        }

        $this->validate($rules);

        // 1. Create or Get Subject
        if ($this->isNewSubject) {
            $subject = Subject::create([
                'name' => $this->new_subject_name,
                'short_name' => $this->new_subject_code,
                'is_active' => true
            ]);
            $this->subject_id = $subject->id;
        }

        // 2. Ensure vertical exists for this semester
        $vertical = SemesterVertical::firstOrCreate([
            'semester_id' => $this->selected_semester_id,
            'vertical_id' => $this->vertical_id
        ]);

        // 3. Add subject to vertical
        SemesterVerticalSubject::create([
            'semester_vertical_id' => $vertical->id,
            'subject_id' => $this->subject_id,
            'subject_fee' => $this->subject_fee,
            'credits' => $this->credits,
            'is_active' => true
        ]);

        $this->isSubjectModalOpen = false;
        $this->dispatch('refresh-data');
        session()->flash('message', 'Subject ' . ($this->isNewSubject ? 'created and linked' : 'linked') . ' successfully.');
    }

    public function removeSubject($id)
    {
        SemesterVerticalSubject::findOrFail($id)->delete();
        $this->dispatch('refresh-data');
    }

    public function deleteSemester($id)
    {
        Semester::findOrFail($id)->delete();
        $this->dispatch('refresh-data');
        session()->flash('message', 'Semester deleted successfully.');
    }

    public function with()
    {
        $courses = Course::where('name', 'ilike', '%' . $this->search . '%')
            ->orWhere('short_name', 'ilike', '%' . $this->search . '%')
            ->orderBy('short_name')
            ->get();

        $selectedCourse = null;
        $semesters = [];

        if ($this->selectedCourseId && $this->activeAYId) {
            $selectedCourse = Course::find($this->selectedCourseId);
            $cay = CourseAcademicYear::where('course_id', $this->selectedCourseId)
                ->where('academic_year_id', $this->activeAYId)
                ->first();

            if ($cay) {
                $semesters = Semester::where('course_academic_year_id', $cay->id)
                    ->with(['verticals.vertical', 'verticals.subjects.subject'])
                    ->orderBy('semester_number')
                    ->get();
            }
        }

        return [
            'courses' => $courses,
            'selectedCourse' => $selectedCourse,
            'semesters' => $semesters,
            'allSubjects' => Subject::where('is_active', true)->orderBy('name')->get(),
            'verticals' => SubjectVertical::where('is_active', true)->orderBy('name')->get()
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100 flex flex-col">
    
    {{-- ══ PAGE HEADER (STYLE: EDUCATIONAL VIEW) ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg shrink-0">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg shadow-lg shadow-blue-900/20">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none uppercase tracking-tighter">Academic Architect</p>
                <p class="text-gray-400 text-[10px] font-black uppercase tracking-widest mt-1 opacity-70">Curriculum Mapping Engine</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @if($selectedCourse)
                <button wire:click="addSemester" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-500 text-white rounded-xl text-[10px] font-black uppercase tracking-[0.2em] transition-all shadow-xl shadow-blue-900/40 border border-blue-500">
                    + New Term
                </button>
            @endif
        </div>
    </header>

    <div class="flex flex-1 overflow-hidden h-[calc(100vh-64px)] bg-gray-50/50">
        {{-- ══ COLUMN 1: SELECT DEGREE (LEFT) ══ --}}
        <aside class="w-72 bg-white border-r border-gray-200 flex flex-col shrink-0 overflow-hidden shadow-sm">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between shrink-0 bg-white">
                <span class="text-[10px] font-black uppercase text-gray-900 tracking-widest leading-none">Available Degrees</span>
                <span class="bg-gray-100 text-gray-500 text-[9px] font-black px-2 py-0.5 rounded-full border border-gray-200">{{ count($courses) }}</span>
            </div>
            <div class="px-4 py-3 border-b border-gray-100 bg-white shrink-0">
                <div class="relative">
                    <input wire:model.live.debounce.300ms="search" placeholder="Search Degree..." class="w-full bg-gray-50 border border-gray-100 rounded-xl text-[10px] font-black uppercase tracking-widest text-gray-900 focus:ring-4 focus:ring-blue-50 focus:border-blue-500 transition-all placeholder-gray-400 py-2.5 shadow-inner">
                </div>
            </div>
            
            <div class="flex-1 overflow-y-auto p-3 space-y-1 bg-white custom-scrollbar">
                @foreach($courses as $course)
                    <button 
                        wire:click="selectCourse('{{ $course->id }}')" 
                        class="w-full text-left p-3 rounded-xl transition-all border @if($selectedCourseId == $course->id) bg-gray-900 border-gray-900 shadow-xl @else bg-white border-gray-50 hover:border-blue-200 hover:bg-blue-50/10 @endif"
                    >
                        <div class="flex items-center gap-3">
                            <div class="h-8 w-8 rounded-lg @if($selectedCourseId == $course->id) bg-blue-600 @else bg-gray-100 @endif flex items-center justify-center shrink-0 shadow-sm border @if($selectedCourseId == $course->id) border-blue-500 @else border-gray-200 @endif">
                                <span class="text-[9px] font-black @if($selectedCourseId == $course->id) text-white @else text-gray-500 @endif font-mono">{{ substr($course->short_name, 0, 2) }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-[8px] font-black uppercase @if($selectedCourseId == $course->id) text-blue-400 @else text-gray-400 @endif tracking-[0.2em] truncate mb-0.5">{{ $course->short_name }}</p>
                                <p class="text-[11px] font-bold @if($selectedCourseId == $course->id) text-white @else text-gray-900 @endif truncate">{{ $course->name }}</p>
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>
        </aside>

        {{-- ══ COLUMN 2: SEMESTER WISE SUBJECT (MIDDLE) ══ --}}
        <main class="flex-1 overflow-y-auto bg-gray-50/30 custom-scrollbar p-6 space-y-6">
            @if (session()->has('message'))
                <div class="bg-green-50 border border-green-200 text-green-700 text-[10px] font-black uppercase tracking-widest p-4 rounded-xl flex items-center gap-2 shadow-sm mb-6">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    {{ session('message') }}
                </div>
            @endif

            @if($selectedCourse)
                <div class="bg-white rounded-2xl border border-gray-200 shadow-sm overflow-hidden mb-8">
                    <div class="h-1 bg-blue-600 shadow-sm"></div>
                    <div class="p-6 border-b border-gray-50 flex items-center justify-between gap-4">
                        <div>
                             <h2 class="text-xl font-bold text-gray-900 uppercase tracking-tighter italic">Semester Wise Subject</h2>
                             <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mt-1">Structure for {{ $selectedCourse->name }}</p>
                        </div>
                        @if(count($semesters) > 0)
                            <button wire:click="addSemester" class="px-4 py-2 bg-gray-900 hover:bg-blue-600 text-white rounded-xl text-[9px] font-black uppercase tracking-widest transition-all shadow-xl">
                                + Next Semester
                            </button>
                        @endif
                    </div>

                    <div class="p-6 space-y-10">
                        @forelse($semesters as $sem)
                            <div class="space-y-4 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm" wire:key="sem-card-{{ $sem->id }}">
                                <div class="bg-green-100 border-b border-green-200 px-6 py-3 flex items-center justify-between">
                                    <div class="flex items-center gap-3">
                                        <div class="h-8 w-8 bg-white rounded-lg flex items-center justify-center text-green-700 shadow-sm font-black italic tracking-tighter border border-green-200 text-xs">
                                            S{{ $sem->semester_number }}
                                        </div>
                                        <h4 class="text-[10px] font-black text-green-800 uppercase tracking-widest leading-none">Term {{ $sem->semester_number }} Setup</h4>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button 
                                            @click="$dispatch('open-modal', 'manage-course-subjects')" 
                                            wire:click="openSubjectModal('{{ $sem->id }}')" 
                                            class="px-3 py-1.5 bg-white text-green-700 hover:bg-green-700 hover:text-white rounded-lg text-[8px] font-black uppercase tracking-widest transition-all border border-green-300 shadow-sm"
                                        >
                                            + Add
                                        </button>
                                        <button 
                                            wire:click="deleteSemester('{{ $sem->id }}')" 
                                            wire:confirm="This will delete Semester {{ $sem->semester_number }}. Confirm?"
                                            class="p-1.5 text-red-400 hover:text-red-700 hover:bg-red-50 rounded-lg transition-all"
                                        >
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                        </button>
                                    </div>
                                </div>

                                <div class="p-4">
                                    <table class="w-full text-left text-[10px] border-collapse bg-white">
                                        <thead class="bg-gray-50 border-b border-gray-100 font-bold text-gray-400 uppercase tracking-widest italic">
                                            <tr>
                                                <th class="px-4 py-3">Selection</th>
                                                <th class="px-4 py-3">Type</th>
                                                <th class="px-4 py-3">Fees (₹)</th>
                                                <th class="px-4 py-3">Credits</th>
                                                <th class="px-4 py-3 text-right">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-50">
                                            @foreach($sem->verticals as $sv)
                                                @foreach($sv->subjects as $sus)
                                                    <tr class="hover:bg-blue-50/20 transition-colors group">
                                                        <td class="px-4 py-3">
                                                            <div>
                                                                <p class="font-bold text-gray-900 uppercase leading-none">{{ $sus->subject->name }}</p>
                                                                <p class="text-[8px] font-bold text-gray-400 uppercase mt-1 tracking-widest">{{ $sus->subject->short_name }}</p>
                                                            </div>
                                                        </td>
                                                        <td class="px-4 py-3">
                                                            <span class="px-2 py-0.5 rounded-md @if($sv->vertical->name == 'Theory') bg-blue-50 text-blue-600 @else bg-orange-50 text-orange-600 @endif font-black uppercase text-[7px] tracking-widest border @if($sv->vertical->name == 'Theory') border-blue-100 @else border-orange-100 @endif">
                                                                {{ $sv->vertical->name }}
                                                            </span>
                                                        </td>
                                                        <td class="px-4 py-3 font-mono font-bold text-gray-900">₹{{ number_format($sus->subject_fee, 2) }}</td>
                                                        <td class="px-4 py-3">
                                                            <span class="font-black text-gray-500">{{ $sus->credits }}</span> 
                                                            <span class="text-[7px] text-gray-300 uppercase ml-1">Credits</span>
                                                        </td>
                                                        <td class="px-4 py-3 text-right">
                                                            <button 
                                                                wire:click="removeSubject('{{ $sus->id }}')" 
                                                                wire:confirm="Remove Subject?" 
                                                                class="p-1.5 text-gray-300 hover:text-red-500 rounded-md transition-all opacity-0 group-hover:opacity-100"
                                                            >
                                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @empty
                            <div class="h-56 flex flex-col items-center justify-center p-8 text-center bg-gray-50 rounded-[2rem] border-2 border-dashed border-gray-200">
                                 <h3 class="text-xs font-black text-gray-300 uppercase tracking-[0.2em] mb-4 italic">No Curriculum Structure Set</h3>
                                 <button wire:click="addSemester" class="px-8 py-3 bg-gray-900 text-white rounded-xl text-[9px] font-black uppercase tracking-widest shadow-xl hover:bg-blue-600 transition-all">Initialize Semester 1</button>
                            </div>
                        @endforelse
                    </div>
                </div>
            @else
                <div class="h-full flex flex-col items-center justify-center p-16 text-center bg-white rounded-[2rem] border border-gray-100 shadow-sm mx-auto max-w-xl">
                     <div class="h-20 w-20 bg-gray-50 rounded-2xl flex items-center justify-center mb-8 shadow-inner border border-gray-100">
                         <svg class="h-8 w-8 text-gray-200" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                     </div>
                     <h3 class="text-xl font-bold text-gray-900 tracking-tight mb-2 uppercase">Architect Mode</h3>
                     <p class="text-[11px] font-medium text-gray-400 max-w-xs mx-auto leading-relaxed uppercase">Pick a Degree to view the Subject structure.</p>
                </div>
            @endif
        </main>

        {{-- ══ COLUMN 3: AVAILABLE SUBJECT (RIGHT) ══ --}}
        <aside class="w-72 bg-white flex flex-col shrink-0 overflow-hidden shadow-sm border-l border-gray-200">
            <div class="px-5 py-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between shrink-0 shadow-sm">
                <span class="text-[10px] font-black uppercase text-gray-900 tracking-widest">Available Subject</span>
                <button 
                    @click="$dispatch('open-modal', 'manage-course-subjects')" 
                    wire:click="openSubjectModal(null)" 
                    class="h-7 w-7 bg-gray-900 text-white rounded-lg flex items-center justify-center hover:bg-blue-600 transition-all shadow-lg"
                >
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-white custom-scrollbar">
                @foreach($allSubjects as $subj)
                    <div class="bg-gray-50/50 p-4 rounded-xl border border-gray-100 transition-all group flex flex-col gap-2">
                        <div class="flex items-center justify-between leading-none mb-1">
                            <span class="text-[8px] font-black text-blue-600 uppercase tracking-widest font-mono">{{ $subj->short_name }}</span>
                            <div class="h-1 w-1 rounded-full bg-blue-500 opacity-20"></div>
                        </div>
                        <h5 class="text-[10px] font-black text-gray-900 uppercase leading-snug group-hover:text-blue-600">{{ $subj->name }}</h5>
                    </div>
                @endforeach
            </div>
        </aside>
    </div>

    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 3px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
    </style>

    {{-- ══ MODAL Overlay & Setup (Kept functional but with Education Styles) ══ --}}
    <x-modal name="manage-course-subjects" :show="$isSubjectModalOpen" maxWidth="lg">
        <div class="relative overflow-hidden">
            <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
            <div class="bg-gray-900 p-6 flex flex-col border-b border-gray-800">
                <p class="text-[9px] font-black text-blue-500 uppercase tracking-widest mb-1.5">Administrative Module</p>
                <div class="flex items-center justify-between">
                    <h2 class="text-xl font-bold text-white uppercase tracking-tighter">Subject Mapping Configuration</h2>
                    <button @click="$dispatch('close-modal', 'manage-course-subjects')" class="text-gray-500 hover:text-white transition-colors">✕</button>
                </div>
            </div>

            <form wire:submit="addSubject" class="p-8 space-y-6 bg-gray-50/50">
                <div class="space-y-5">
                    <div class="flex items-center gap-4 bg-white p-2 rounded-2xl border border-gray-100 shadow-sm">
                        <button type="button" wire:click="$set('isNewSubject', false)" class="flex-1 py-3 text-[10px] font-black uppercase tracking-widest rounded-xl transition-all @if(!$isNewSubject) bg-gray-900 text-white shadow-xl @else text-gray-400 hover:text-gray-600 @endif">Existing Repository</button>
                        <button type="button" wire:click="$set('isNewSubject', true)" class="flex-1 py-3 text-[10px] font-black uppercase tracking-widest rounded-xl transition-all @if($isNewSubject) bg-gray-900 text-white shadow-xl @else text-gray-400 hover:text-gray-600 @endif">New Subject</button>
                    </div>

                    @if(!$isNewSubject)
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest pl-1">Target Subject Master</label>
                            <select wire:model="subject_id" id="subject_id" class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-4 focus:ring-4 focus:ring-blue-50 focus:border-blue-500 outline-none transition-all shadow-sm" required>
                                <option value="">-- Click to search subjects --</option>
                                @foreach($allSubjects as $s)
                                    <option value="{{ $s->id }}">{{ $s->short_name }} - {{ $s->name }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('subject_id')" class="mt-2" />
                        </div>
                    @else
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest pl-1">Short Code</label>
                                <input wire:model="new_subject_code" id="new_subject_code" placeholder="CS-101" class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-4 focus:ring-4 focus:ring-blue-50 focus:border-blue-500 outline-none transition-all shadow-sm font-mono uppercase" required>
                            </div>
                            <div class="space-y-2">
                                <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest pl-1">Subject Title</label>
                                <input wire:model="new_subject_name" id="new_subject_name" placeholder="Name..." class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-4 focus:ring-4 focus:ring-blue-50 focus:border-blue-500 outline-none transition-all shadow-sm" required>
                            </div>
                        </div>
                    @endif

                    <div class="space-y-2">
                        <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest pl-1">Class Delivery Type</label>
                        <select wire:model="vertical_id" id="vertical_id" class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-4 focus:ring-4 focus:ring-blue-50 focus:border-blue-500 outline-none transition-all shadow-sm" required>
                            <option value="">-- Select Type --</option>
                            @foreach($verticals as $v)
                                <option value="{{ $v->id }}">{{ $v->name }} Session</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-5">
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest pl-1">Study Units / Credits</label>
                            <input wire:model="credits" id="credits" type="number" step="0.5" class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-4 focus:ring-4 focus:ring-blue-50 focus:border-blue-500 outline-none transition-all shadow-sm" required />
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-black text-gray-500 uppercase tracking-widest pl-1">Subject Fee (₹)</label>
                            <input wire:model="subject_fee" id="subject_fee" type="number" class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-4 focus:ring-4 focus:ring-blue-50 focus:border-blue-500 outline-none transition-all shadow-sm" required />
                        </div>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row justify-end gap-3 pt-8 border-t border-gray-100">
                    <button type="button" @click="$dispatch('close-modal', 'manage-course-subjects')" class="w-full sm:w-auto px-8 py-3.5 bg-white border border-gray-200 rounded-2xl text-[10px] font-black text-gray-400 uppercase tracking-widest hover:text-gray-900 hover:border-gray-900 transition-all shadow-sm">
                        Discard
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-10 py-3.5 bg-gray-900 text-white rounded-2xl text-[10px] font-black uppercase tracking-widest hover:bg-blue-600 transition-all shadow-2xl shadow-blue-900/20">
                        Confirm Configuration
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

</div>
