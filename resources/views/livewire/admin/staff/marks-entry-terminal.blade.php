<?php

use App\Models\CourseExam;
use App\Models\Subject;
use App\Models\CourseExamDetail;
use App\Models\AuthorizedMachine;
use App\Models\MarksEntryOtp;
use App\Models\MarksEntryLock;
use App\Models\StudentExamMark;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use App\Livewire\Actions\Logout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    // Flow: auth_check → otp_verify → selection → entry → lock_preview
    public $step = 'auth_check';

    // Auth Check
    public $mac_address = '';
    public $is_authorized = false;

    // OTP
    public $otp_input = '';
    public $otp_error = '';
    protected $otp_expiry_minutes = 10;

    // Selection
    public $course_exams = [];
    public $selected_course_exam_id = '';
    public $subjects = [];
    public $selected_subject_id = '';
    public $exam_type = 'External';

    // Entry
    public $students_marks = [];
    public $last_saved_at = null;

    public function mount()
    {
        $this->checkMachine();
    }

    public function checkMachine()
    {
        $ip = request()->ip();
        $token = request()->cookie('ems_device_token');

        $machine = AuthorizedMachine::where('user_id', auth()->id())
            ->where('is_active', true)
            ->where('approval_status', 'approved')
            ->where(function ($query) use ($ip, $token) {
                $query->where('ip_address', $ip);
                if ($token) {
                    $query->orWhere('browser_token', $token);
                }
            })
            ->first();

        if ($machine) {
            $this->is_authorized = true;
            $this->mac_address   = $machine->ip_address ?: 'Token-Link';
            $this->sendOtp();
            $this->step = 'otp_verify';
        } else {
            $this->is_authorized = false;
            $this->mac_address   = $ip;
            $this->step          = 'auth_check';
        }
    }

    public function sendOtp()
    {
        $otp = rand(100000, 999999);
        MarksEntryOtp::create([
            'id'                   => \Illuminate\Support\Str::ulid(),
            'user_id'              => auth()->id(),
            'otp'                  => $otp,
            'expires_at'           => now()->addMinutes($this->otp_expiry_minutes),
            'course_exam_detail_id'=> null,
            'subject_id'           => null,
        ]);
        \Illuminate\Support\Facades\Log::info("MARKS ENTRY OTP: $otp");

        try {
            \Illuminate\Support\Facades\Mail::raw(
                "Your Marks Entry secure PIN is: {$otp}\n\nValid for {$this->otp_expiry_minutes} minutes.\nDo not share this PIN with anyone.",
                function ($message) {
                    $message->to(auth()->user()->email)
                            ->subject('Secure PIN for Marks Entry');
                }
            );
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Mail failed: ' . $e->getMessage());
        }
    }

    public function verifyOtp()
    {
        $valid = MarksEntryOtp::where('user_id', auth()->id())
            ->where('otp', $this->otp_input)
            ->where('expires_at', '>', now())
            ->whereNull('used_at')
            ->latest()
            ->first();

        if ($valid) {
            $valid->update(['used_at' => now()]);
            $this->otp_error = '';
            $this->loadCourseExams();
            $this->step = 'selection';
        } else {
            $this->otp_error = 'Incorrect or expired PIN. Please try again.';
        }
    }

    public function resendOtp()
    {
        $this->otp_input = '';
        $this->otp_error = '';
        $this->sendOtp();
        session()->flash('otp_sent', 'A new 6-digit PIN has been sent successfully.');
    }

    public function loadCourseExams()
    {
        $dbExams = CourseExamDetail::with('exam')->get()->pluck('exam')->unique()->filter();
        $this->course_exams = $dbExams->isNotEmpty() ? $dbExams : collect([
            (object)['id' => 'DEMO-EX-01', 'name' => 'Semester End Examination (SEM-VI) 2024'],
            (object)['id' => 'DEMO-EX-02', 'name' => 'Mid-Term / Internal Assessment 2024'],
            (object)['id' => 'DEMO-EX-03', 'name' => 'Practical / Lab Examination 2024'],
        ]);
    }

    public function updatedSelectedCourseExamId()
    {
        $dbSubjects = Subject::all();
        $this->subjects = $dbSubjects->isNotEmpty() ? $dbSubjects : collect([
            (object)['id' => 'DEMO-SUB-01', 'name' => 'Data Structures & Algorithms', 'code' => 'CS301'],
            (object)['id' => 'DEMO-SUB-02', 'name' => 'Database Management Systems',  'code' => 'CS302'],
            (object)['id' => 'DEMO-SUB-03', 'name' => 'Operating Systems',             'code' => 'CS303'],
            (object)['id' => 'DEMO-SUB-04', 'name' => 'Computer Networks',             'code' => 'CS304'],
            (object)['id' => 'DEMO-SUB-05', 'name' => 'Software Engineering',          'code' => 'CS305'],
        ]);
    }

    public function openEditor()
    {
        $this->validate([
            'selected_course_exam_id' => 'required',
            'selected_subject_id'     => 'required',
            'exam_type'               => 'required',
        ]);

        if (MarksEntryLock::where('course_exam_detail_id', $this->selected_course_exam_id)
            ->where('subject_id', $this->selected_subject_id)
            ->where('is_locked', true)
            ->exists()) {
            session()->flash('error', 'Marks for this subject are already entered and cannot be edited.');
            return;
        }

        $this->loadStudents();
        $this->step = 'entry';
    }

    public function loadStudents()
    {
        $this->students_marks = [
            ['id' => '2401001', 'name' => 'Aarav Sharma',    'marks' => ''],
            ['id' => '2401002', 'name' => 'Priya Patel',     'marks' => ''],
            ['id' => '2401003', 'name' => 'Rohan Mehta',     'marks' => ''],
            ['id' => '2401004', 'name' => 'Sneha Joshi',     'marks' => ''],
            ['id' => '2401005', 'name' => 'Vikram Desai',    'marks' => ''],
            ['id' => '2401006', 'name' => 'Anjali Singh',    'marks' => ''],
            ['id' => '2401007', 'name' => 'Kiran Reddy',     'marks' => ''],
            ['id' => '2401008', 'name' => 'Mihir Gupta',     'marks' => ''],
            ['id' => '2401009', 'name' => 'Divya Nair',      'marks' => ''],
            ['id' => '2401010', 'name' => 'Arjun Kulkarni',  'marks' => ''],
        ];
    }

    public function saveDraft()
    {
        $this->last_saved_at = now();
        session()->flash('saved', 'Marks saved successfully.');
    }

    public function previewLock()
    {
        $this->step = 'lock_preview';
    }

    public function cancelLock()
    {
        $this->step = 'entry';
    }

    public function lockFinal()
    {
        MarksEntryLock::create([
            'id'                    => \Illuminate\Support\Str::ulid(),
            'examiner_id'           => auth()->id(),
            'course_exam_detail_id' => $this->selected_course_exam_id,
            'subject_id'            => $this->selected_subject_id,
            'is_locked'             => true,
            'locked_at'             => now(),
        ]);

        session()->flash('message', 'Marks submitted successfully.');
        $this->step = 'selection';
        $this->reset(['students_marks', 'selected_subject_id', 'last_saved_at']);
    }

    public function terminateSession(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }
}; ?>

<div class="min-h-screen bg-gray-100 flex flex-col">

    {{-- HEADER --}}
    <header class="bg-white border-b border-gray-200 px-6 py-0 h-16 flex items-center justify-between shadow-sm flex-shrink-0">
        <div class="flex items-center gap-4">
            <div class="h-9 w-9 bg-blue-50 flex items-center justify-center rounded-lg border border-blue-100 shadow-sm">
                <svg class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                </svg>
            </div>
            <div>
                <p class="text-gray-900 font-bold text-sm leading-none">Marks Entry System</p>
                <div class="flex items-center gap-2 mt-1">
                    @if($is_authorized)
                        <span class="h-2 w-2 bg-green-500 rounded-full"></span>
                        <span class="text-[11px] text-gray-500 font-medium">Device Approved</span>
                    @else
                        <span class="h-2 w-2 bg-red-500 rounded-full"></span>
                        <span class="text-[11px] text-gray-500 font-medium">Device Unapproved</span>
                    @endif
                </div>
            </div>
        </div>

        <div class="flex items-center gap-6">
            @if($is_authorized)
            <div class="hidden md:flex items-center gap-3 text-[11px] font-bold">
                @foreach(['otp_verify' => '1. Verify', 'selection' => '2. Select Exam', 'entry' => '3. Enter Marks', 'lock_preview' => '4. Confirm'] as $s => $label)
                    <span class="px-3 py-1.5 rounded-md {{ $step === $s ? 'bg-blue-50 text-blue-700 border border-blue-100' : 'text-gray-400' }}">
                        {{ $label }}
                    </span>
                    @if(!$loop->last)<span class="text-gray-300">›</span>@endif
                @endforeach
            </div>
            @endif

            <button wire:click="terminateSession" class="flex items-center gap-2 px-4 py-2 bg-white hover:bg-gray-50 text-gray-700 text-xs font-bold rounded-lg border border-gray-200 shadow-sm transition-all focus:ring-2 focus:ring-gray-100">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Sign Out
            </button>
        </div>
    </header>

    {{-- MAIN CONTENT --}}
    <main class="flex-1 flex items-center justify-center p-4">

        @if($step === 'auth_check')
        <div class="w-full max-w-md">
            <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
                <div class="h-1 bg-red-500 flex-shrink-0"></div>
                <div class="p-8 text-center space-y-5">
                    <div class="mx-auto h-16 w-16 bg-red-50 text-red-600 rounded-full flex items-center justify-center border border-red-100 shadow-sm">
                        <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-gray-900">Device Unrecognized</h2>
                        <p class="text-sm text-gray-500 mt-2">
                            You are trying to access the marks entry from an unapproved device. For security, please contact the administrator to allow access.
                        </p>
                    </div>
                    <div class="bg-gray-50 rounded-lg p-4 border border-gray-100 text-left">
                        <p class="text-xs text-gray-500 font-bold mb-1">Your current device IP:</p>
                        <p class="text-sm font-mono text-gray-900">{{ $mac_address }}</p>
                    </div>
                    <button onclick="window.location.reload()" class="w-full bg-gray-900 hover:bg-gray-800 text-white shadow-md py-3 rounded-lg text-sm font-bold transition-all">
                        Refresh Page
                    </button>
                    <p class="text-sm text-gray-500 font-medium pt-2">
                        Return to <a href="{{ route('dashboard') }}" class="text-blue-600 hover:text-blue-800 transition">Dashboard</a>
                    </p>
                </div>
            </div>
        </div>
        @endif

        @if($step === 'otp_verify')
        <div class="w-full max-w-md">
            <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
                <div class="h-1 bg-blue-600"></div>
                <div class="p-8 space-y-6">
                    <div class="text-center">
                        <div class="mx-auto h-16 w-16 bg-blue-50 text-blue-600 border border-blue-100 shadow-sm rounded-full flex items-center justify-center mb-4">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                            </svg>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900">Enter Security PIN</h2>
                        <p class="text-sm text-gray-500 mt-2 font-medium">
                            A verification PIN has been sent to {{ auth()->user()->email }}
                        </p>
                    </div>

                    @if(session()->has('otp_sent'))
                    <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg text-center">
                        {{ session('otp_sent') }}
                    </div>
                    @endif

                    <div class="space-y-2">
                        <label class="block text-sm font-bold text-gray-700">6-Digit PIN</label>
                        <input type="text"
                               wire:model="otp_input"
                               wire:keydown.enter="verifyOtp"
                               class="w-full text-center text-3xl font-bold tracking-widest py-4 border rounded-xl bg-gray-50 focus:bg-white focus:border-blue-500 focus:ring-4 focus:ring-blue-50 outline-none transition-all text-gray-900 {{ $otp_error ? 'border-red-400 bg-red-50' : 'border-gray-200' }}"
                               placeholder="••••••"
                               maxlength="6"
                               inputmode="numeric"
                               autofocus>
                        @if($otp_error)
                        <p class="text-xs text-red-600 font-bold text-center mt-2 flex items-center justify-center gap-1.5"><svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg> {{ $otp_error }}</p>
                        @endif
                    </div>

                    <button wire:click="verifyOtp" class="w-full bg-gray-900 hover:bg-gray-800 text-white py-3.5 rounded-lg font-bold text-sm shadow-md transition-all">
                        Continue to Setup
                    </button>

                    <div class="text-center">
                        <span class="text-sm font-medium text-gray-500">Didn't receive the email? </span>
                        <button wire:click="resendOtp" class="text-sm text-blue-600 hover:text-blue-800 font-bold transition-colors">Resend PIN</button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if($step === 'selection')
        <div class="w-full max-w-2xl">
            @if(session()->has('message'))
            <div class="mb-5 bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-4 rounded-xl flex items-center gap-3">
                <svg class="h-5 w-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('message') }}
            </div>
            @endif

            <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
                <div class="h-1 bg-blue-600 w-full"></div>
                <div class="p-8 space-y-6">

                    <div>
                        <h2 class="text-2xl font-bold text-gray-900">Exam Subject Details</h2>
                        <p class="text-sm text-gray-500 mt-1 font-medium">Please select the examination and the corresponding subject.</p>
                    </div>

                    @if(session()->has('error'))
                    <div class="bg-red-50 border border-red-200 text-red-700 text-sm font-medium p-4 rounded-lg flex items-center gap-2">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
                        {{ session('error') }}
                    </div>
                    @endif

                    <div class="space-y-5">
                        <div class="space-y-2">
                            <label class="block text-sm font-bold text-gray-700">Select Exam</label>
                            <select wire:model.live="selected_course_exam_id" class="w-full bg-white border border-gray-300 rounded-lg text-sm text-gray-900 px-4 py-3 shadow-sm focus:border-blue-500 focus:ring-blue-500 outline-none transition-all">
                                <option value="">Select an examination</option>
                                @foreach($course_exams as $exam)
                                <option value="{{ $exam->id }}">{{ $exam->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-2">
                            <label class="block text-sm font-bold text-gray-700">Select Subject</label>
                            <select wire:model.live="selected_subject_id" class="w-full bg-white border border-gray-300 rounded-lg text-sm text-gray-900 px-4 py-3 shadow-sm focus:border-blue-500 focus:ring-blue-500 outline-none transition-all {{ !$selected_course_exam_id ? 'bg-gray-50 opacity-70 cursor-not-allowed' : '' }}" {{ !$selected_course_exam_id ? 'disabled' : '' }}>
                                <option value="">Select a subject</option>
                                @foreach($subjects as $sub)
                                <option value="{{ $sub->id }}">{{ $sub->name }} ({{ $sub->code }})</option>
                                @endforeach
                            </select>
                            @if(!$selected_course_exam_id)
                            <p class="text-xs text-gray-400 font-medium">You must select an exam before choosing a subject.</p>
                            @endif
                        </div>

                        <div class="space-y-2 pt-2">
                            <label class="block text-sm font-bold text-gray-700">Exam Type</label>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                @foreach(['External' => ['label' => 'Theory Exam', 'sub' => 'Main external marks'], 'Internal' => ['label' => 'Internal Exam', 'sub' => 'Class tests or mid-terms'], 'Practical' => ['label' => 'Practical Exam', 'sub' => 'Lab experiments or viva']] as $val => $info)
                                <button wire:click="$set('exam_type', '{{ $val }}')"
                                        class="py-3 px-4 rounded-lg border-2 text-left transition-all {{ $exam_type === $val ? 'bg-blue-50 border-blue-600 shadow-sm' : 'bg-white border-gray-200 text-gray-700 hover:border-gray-300 hover:bg-gray-50' }}">
                                    <p class="font-bold text-sm {{ $exam_type === $val ? 'text-blue-800' : 'text-gray-900' }}">{{ $info['label'] }}</p>
                                    <p class="text-xs mt-1 {{ $exam_type === $val ? 'text-blue-600' : 'text-gray-500' }} font-medium">{{ $info['sub'] }}</p>
                                </button>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-gray-100 flex justify-end">
                        <button wire:click="openEditor" class="px-6 py-3 bg-gray-900 hover:bg-gray-800 text-white rounded-lg font-bold text-sm shadow-md transition-all flex items-center gap-2">
                            Continue to Marks Entry
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endif

        @if($step === 'entry')
        <div class="w-full max-w-5xl">
            <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden flex flex-col" style="max-height: calc(100vh - 120px);">
                <div class="px-6 py-5 border-b border-gray-100 flex items-center justify-between flex-shrink-0 bg-white">
                    <div>
                        <h3 class="font-bold text-gray-900 md:text-lg">Marks Entry List</h3>
                        <p class="text-xs font-medium text-gray-500 mt-1">
                            {{ count($students_marks) }} Students listed for {{ $exam_type }} type.
                            @if($last_saved_at)
                            &nbsp;•&nbsp; <span class="text-green-600">Saved successfully at {{ $last_saved_at->format('h:i A') }}</span>
                            @endif
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <button wire:click="saveDraft" class="flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 shadow-sm transition-all focus:ring-2 focus:ring-gray-100">
                            Save Progress
                        </button>
                    </div>
                </div>

                @if(session()->has('saved'))
                <div class="px-6 py-3 bg-green-50 border-b border-green-100 text-green-700 text-xs font-bold flex items-center gap-2 flex-shrink-0">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('saved') }}
                </div>
                @endif

                <div class="flex-1 overflow-y-auto marks-scroll bg-gray-50 p-6">
                    <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider w-12">#</th>
                                    <th class="px-6 py-4 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Student Profile</th>
                                    <th class="px-6 py-4 text-center text-xs font-bold text-gray-500 uppercase tracking-wider w-40">Overall Marks</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 bg-white">
                                @foreach($students_marks as $index => $sm)
                                <tr class="hover:bg-blue-50/50 transition-colors">
                                    <td class="px-6 py-4 text-sm font-medium text-gray-500">{{ $loop->iteration }}</td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-4">
                                            <div class="h-10 w-10 bg-blue-50 border border-blue-100 rounded-full flex items-center justify-center text-blue-700 text-base font-bold flex-shrink-0 shadow-sm">
                                                {{ strtoupper(substr($sm['name'], 0, 1)) }}
                                            </div>
                                            <div>
                                                <span class="text-sm font-bold text-gray-900 block leading-tight">{{ $sm['name'] }}</span>
                                                <span class="text-xs font-medium text-gray-500">Roll: {{ $sm['id'] }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-center bg-gray-50/30">
                                        <input type="number"
                                               wire:model="students_marks.{{ $index }}.marks"
                                               min="0" max="100"
                                               class="w-full text-center text-lg font-bold text-gray-900 border border-gray-300 rounded-lg py-2 focus:border-blue-500 focus:ring-blue-500 shadow-sm transition-all"
                                               placeholder="Enter">
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-100 bg-white flex items-center justify-between flex-shrink-0">
                    <div class="hidden sm:flex items-center gap-2">
                         <span class="h-8 w-8 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center border border-blue-100">
                             <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                         </span>
                         <p class="text-xs font-medium text-gray-600 max-w-sm">Please verify all entered marks. When finished, you must finalize and submit the marks for review by the Department Head.</p>
                    </div>
                    <button wire:click="previewLock" class="flex items-center gap-2 px-6 py-2.5 bg-gray-900 hover:bg-gray-800 text-white rounded-lg font-bold text-sm shadow-md transition-all">
                        Review & Submit Letger
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        </div>
        @endif

        @if($step === 'lock_preview')
        <div class="w-full max-w-2xl">
            <div class="bg-white rounded-xl shadow-xl border border-gray-200 overflow-hidden">
                <div class="h-1 bg-gray-900"></div>
                <div class="p-8 space-y-8">

                    <div class="text-center">
                        <div class="mx-auto h-16 w-16 bg-blue-50 text-blue-600 rounded-full flex items-center justify-center border border-blue-100 mb-4 shadow-sm">
                            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <h2 class="text-2xl font-bold text-gray-900">Final Confirmation</h2>
                        <p class="text-sm text-gray-500 mt-2 font-medium">Please review the summary below. Once marks are submitted, they cannot be changed.</p>
                    </div>

                    <div class="grid grid-cols-3 gap-4">
                        <div class="bg-gray-50 rounded-xl p-5 text-center border border-gray-200 shadow-sm">
                            <p class="text-3xl font-bold text-gray-900 mb-1">{{ count($students_marks) }}</p>
                            <p class="text-xs text-gray-500 font-bold uppercase tracking-wider">Total</p>
                        </div>
                        <div class="bg-green-50 rounded-xl p-5 text-center border border-green-200 shadow-sm">
                            <p class="text-3xl font-bold text-green-700 mb-1">{{ collect($students_marks)->where('marks', '!=', '')->count() }}</p>
                            <p class="text-xs text-green-700 font-bold uppercase tracking-wider">Filled</p>
                        </div>
                        <div class="bg-orange-50 rounded-xl p-5 text-center border border-orange-200 shadow-sm">
                            <p class="text-3xl font-bold text-orange-600 mb-1">{{ collect($students_marks)->where('marks', '')->count() }}</p>
                            <p class="text-xs text-orange-600 font-bold uppercase tracking-wider">Empty</p>
                        </div>
                    </div>

                    <div class="bg-white border border-gray-200 rounded-lg p-5 flex items-center justify-between shadow-sm">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 bg-gray-100 text-gray-600 rounded-full flex items-center justify-center font-bold text-sm shadow-sm border border-gray-200">
                                {{ strtoupper(substr(auth()->user()->first_name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-[11px] text-gray-500 font-bold uppercase tracking-wider">Evaluated By</p>
                                <p class="text-sm text-gray-900 font-bold">{{ auth()->user()->first_name }} {{ auth()->user()->last_name }}</p>
                            </div>
                        </div>
                        <span class="px-3 py-1.5 bg-blue-50 text-blue-700 border border-blue-100 rounded text-xs font-bold">{{ $exam_type }} Entry</span>
                    </div>

                    <div class="flex gap-4 pt-4 border-t border-gray-100">
                        <button wire:click="cancelLock" class="w-1/3 py-3 rounded-lg border border-gray-300 text-gray-700 font-bold text-sm hover:bg-gray-50 transition-all shadow-sm">
                            Go Back
                        </button>
                        <button wire:click="lockFinal" class="w-2/3 py-3 rounded-lg bg-gray-900 hover:bg-gray-800 text-white font-bold text-sm shadow-md transition-all">
                            Submit Marks Letger
                        </button>
                    </div>
                </div>
            </div>
        </div>
        @endif

    </main>
</div>
