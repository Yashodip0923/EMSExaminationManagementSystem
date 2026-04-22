<?php

use Livewire\Volt\Component;
use App\Models\Program;
use App\Models\Course;
use App\Models\CourseAcademicYear;
use App\Models\Semester;
use App\Models\SemesterVerticalSubject;
use App\Models\StudentCourse;
use App\Models\StudentSubject;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    public $programs = [];
    public $years = ['FY' => 'First Year', 'SY' => 'Second Year', 'TY' => 'Third Year'];
    
    public $selectedProgram = '';
    public $selectedYear = '';
    public $availableSubjects = [];
    public $selectedSubjectIds = [];
    public $isCourseLocked = false;
    public $appliedCourses = [];

    public function mount()
    {
        $this->isCourseLocked = \App\Models\GlobalSetting::get('disable_course_selection', false);
        $this->programs = Program::where('is_active', true)->get()->toArray();
        $this->loadAppliedCourses();
    }

    public function loadAppliedCourses()
    {
        $this->appliedCourses = StudentCourse::where('user_id', auth()->id())
            ->with(['courseAcademicYear.course', 'subjects.semesterVerticalSubject.subject'])
            ->get()
            ->toArray();
    }

    public function updatedSelectedProgram() { $this->loadSubjects(); }
    public function updatedSelectedYear() { $this->loadSubjects(); }

    public function loadSubjects()
    {
        if (!$this->selectedProgram || !$this->selectedYear) {
            $this->availableSubjects = [];
            return;
        }

        $course = Course::where('program_id', $this->selectedProgram)->first();
        if (!$course) return;

        $cay = CourseAcademicYear::where('course_id', $course->id)->first();
        if (!$cay) return;

        // Map FY/SY/TY to Semester Numbers
        $semesters = match($this->selectedYear) {
            'FY' => [1, 2],
            'SY' => [3, 4],
            'TY' => [5, 6],
            default => []
        };

        $this->availableSubjects = SemesterVerticalSubject::whereHas('semesterVertical.semester', function($q) use ($cay, $semesters) {
            $q->where('course_academic_year_id', $cay->id)->whereIn('semester_number', $semesters);
        })->with(['subject', 'semesterVertical.semester'])->get()->toArray();
        
        $this->selectedSubjectIds = array_column($this->availableSubjects, 'id');
    }

    public function confirmEnrollment()
    {
        if (!$this->selectedProgram || !$this->selectedYear) {
            session()->flash('error', 'Select program and year first.');
            return;
        }

        $course = Course::where('program_id', $this->selectedProgram)->first();
        $cay = CourseAcademicYear::where('course_id', $course->id)->first();

        $totalFee = SemesterVerticalSubject::whereIn('id', $this->selectedSubjectIds)->sum('subject_fee') ?? 0;

        $studentCourse = StudentCourse::updateOrCreate(
            ['user_id' => auth()->id(), 'course_academic_year_id' => $cay->id],
            [
                'enrollment_no' => 'ENR-' . auth()->id() . '-' . rand(1000, 9999), 
                'admission_date' => now(), 
                'is_active' => true,
                'payment_status' => 'Pending',
                'admission_fee' => $totalFee
            ]
        );

        foreach ($this->selectedSubjectIds as $sid) {
            StudentSubject::updateOrCreate(
                ['student_course_id' => $studentCourse->id, 'semester_vertical_subject_id' => $sid],
                ['is_active' => true]
            );
        }

        session()->flash('success', 'Enrollment successful! Please proceed to payment.');
        $this->loadAppliedCourses();
        $this->selectedProgram = '';
        $this->selectedYear = '';
        $this->availableSubjects = [];
    }

    public function cancelEnrollment($id)
    {
        $studentCourse = StudentCourse::where('id', $id)->where('user_id', auth()->id())->first();
        
        if ($studentCourse) {
            // Delete associated subjects using relation
            $studentCourse->subjects()->delete();
            // Delete the course enrollment
            $studentCourse->delete();
            
            session()->flash('success', 'Enrollment cancelled successfully.');
        } else {
            session()->flash('error', 'Enrollment record not found.');
        }
        
        $this->loadAppliedCourses();
    }
}; ?>

<div class="min-h-screen bg-gray-100 pb-20">
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            {{-- Accent Icon Box --}}
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.247 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Course Selection</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Select degree and enrollment details</p>
            </div>
        </div>
    </header>

    <main class="p-5 max-w-5xl mx-auto space-y-5">
        
        {{-- Flash Messages --}}
        @if (session()->has('success'))
            <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-xl flex items-center gap-2 shadow-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                {{ session('success') }}
            </div>
        @endif

        @if (session()->has('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 text-sm font-medium p-3 rounded-xl flex items-center gap-2 shadow-sm">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                {{ session('error') }}
            </div>
        @endif

        {{-- Selection Form Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden relative">
            <div class="h-1 bg-blue-600"></div> 
            
            @if($isCourseLocked)
            <div class="absolute inset-0 bg-white/95 backdrop-blur-sm z-30 flex flex-col items-center justify-center p-12 text-center rounded-xl">
                <div class="w-16 h-16 bg-gray-900 rounded-2xl flex items-center justify-center text-white mb-6 rotate-3 shadow-lg">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                </div>
                <p class="text-base font-bold text-gray-900">Enrollment Locked</p>
                <p class="text-sm text-gray-500 mt-1 max-w-xs mx-auto">The enrollment window is currently closed. If you need to make changes, please visit the Academic Office.</p>
            </div>
            @endif

            <div class="p-5 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    {{-- Step 1: Program Choice --}}
                    <div class="space-y-5">
                        <div>
                            <p class="text-base font-bold text-gray-900">Step 1: Choose Your Program</p>
                            <p class="text-sm text-gray-500 mt-1">Select your degree and current year of study.</p>
                        </div>

                        <div class="space-y-4">
                            <div class="space-y-2">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Your Degree</p>
                                <select wire:model.live="selectedProgram" class="w-full bg-gray-50 border border-gray-200 rounded-lg text-sm text-gray-900 px-3 py-2.5 focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all">
                                    <option value="">-- Select Degree --</option>
                                    @foreach($programs as $prog)
                                        <option value="{{ $prog['id'] }}">{{ $prog['name'] }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="space-y-2">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Current Year</p>
                                <div class="grid grid-cols-3 gap-2">
                                    @foreach($years as $key => $name)
                                        <button wire:click="$set('selectedYear', '{{ $key }}')" 
                                            class="py-2.5 rounded-lg border text-xs font-bold transition-all
                                            {{ $selectedYear == $key ? 'bg-gray-900 text-white border-gray-900 shadow-md' : 'bg-gray-50 text-gray-600 border-gray-200 hover:bg-gray-100' }}">
                                            {{ $key }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Step 2: Subject Details --}}
                    <div class="space-y-5">
                        <div>
                            <p class="text-base font-bold text-gray-900">Step 2: Subject Details</p>
                            <p class="text-sm text-gray-500 mt-1">Confirm the subjects assigned to your selection.</p>
                        </div>

                        @if(empty($availableSubjects))
                            <div class="bg-gray-50 rounded-lg p-8 border border-gray-100 text-center flex flex-col items-center justify-center">
                                <svg class="w-10 h-10 text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.247 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Awaiting Program Selection</p>
                            </div>
                        @else
                            <div class="space-y-3">
                                <div class="max-h-[300px] overflow-y-auto pr-2 space-y-2">
                                    @foreach($availableSubjects as $sub)
                                        <div class="flex items-center justify-between bg-gray-50 rounded-lg p-3 border border-gray-100">
                                            <div>
                                                <p class="text-sm font-bold text-gray-900">{{ $sub['subject']['name'] }}</p>
                                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none mt-1">{{ $sub['subject_code'] }}</p>
                                            </div>
                                            <p class="text-sm font-black text-gray-900 font-mono">₹{{ number_format($sub['subject_fee'] ?? 0, 2) }}</p>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="pt-4 border-t border-gray-100 flex items-center justify-between">
                                    <div>
                                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Subjects Ready</p>
                                        <p class="text-sm text-gray-500 font-bold mt-1">{{ count($availableSubjects) }} Items</p>
                                    </div>
                                    <button wire:click="confirmEnrollment" class="px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                                        Confirm Enrollment
                                    </button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Applied Courses Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div> 
            <div class="p-5 space-y-5">
                <div>
                    <h2 class="text-base font-bold text-gray-900">Your Enrollments</h2>
                    <p class="text-sm text-gray-500 mt-1">Review your currently applied courses and enrollment numbers.</p>
                </div>

                <div class="space-y-3">
                    @forelse($appliedCourses as $ac)
                        <div class="flex items-center justify-between bg-gray-50 rounded-lg p-4 border border-gray-100">
                            <div class="flex items-center gap-4">
                                <div class="h-10 min-w-[80px] bg-blue-600 flex items-center justify-center rounded-lg text-white font-bold text-[11px] px-3 whitespace-nowrap">
                                    {{ $ac['course_academic_year']['course']['short_name'] }}
                                </div>
                                <div>
                                    <p class="text-sm font-bold text-gray-900 uppercase leading-none">{{ $ac['course_academic_year']['course']['name'] }}</p>
                                    <!-- <p class="text-base font-black text-gray-900 font-mono mt-1">{{ $ac['enrollment_no'] }}</p> -->
                                </div>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="text-right mr-2 hidden sm:block">
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">Admission Date</p>
                                    <p class="text-sm font-bold text-gray-700 mt-1">{{ date('d M, Y', strtotime($ac['admission_date'])) }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button wire:click="cancelEnrollment('{{ $ac['id'] }}')" wire:confirm="Are you sure you want to cancel this enrollment?" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg text-xs font-bold transition-all transform active:scale-95 shadow-sm">
                                        Cancel
                                    </button>
                                    
                                    @if($ac['payment_status'] == 'Paid')
                                        <button disabled class="px-4 py-2 bg-green-500 text-white rounded-lg text-xs font-bold shadow-sm flex items-center gap-2 cursor-default">
                                            <svg class="h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                            PAID
                                        </button>
                                    @else
                                        <a href="{{ route('student.fees-receipts') }}" class="px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-xs font-bold transition-all transform active:scale-95 shadow-sm inline-flex items-center gap-2 whitespace-nowrap">
                                            PAYMENT NOW
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="bg-gray-50 rounded-lg p-10 border border-gray-100 text-center">
                            <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest leading-none">No active enrollments found</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

    </main>
</div>

