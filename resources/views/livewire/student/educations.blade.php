<?php
 
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use App\Models\EducationLevel;
use App\Models\EducationQualification;
use App\Models\StudentEducation;
use Illuminate\Support\Facades\Auth;
use Livewire\WithFileUploads;
 
new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }
 
    use WithFileUploads;
 
    public $levels = [];
    public $studentEducations = [];
    public $selectedQual = null;
 
    // Form fields
    public $academic_year;
    public $board_university;
    public $institution_name;
    public $passing_month_year;
    public $seat_no;
    public $grade;
    public $marksheet;
 
    public function mount()
    {
        $this->loadData();
    }
 
    public function loadData()
    {
        $this->levels = EducationLevel::with('qualifications')->orderBy('sequence_order')->get();
        // Use standard querying rather than arraying it for robust Model property access
        $this->studentEducations = StudentEducation::with('qualification.level')
            ->where('user_id', Auth::id())
            ->get()
            ->keyBy('education_qualification_id')
            ->toArray();
    }
 
    public function openForm($qualId)
    {
        // Enforce sequence logic
        $qual = EducationQualification::find($qualId);
        
        // Prevent editing if verified
        if (isset($this->studentEducations[$qualId]) && ($this->studentEducations[$qualId]['is_verified'] ?? false)) {
            session()->flash('error', "This document has been verified and locked by the Admission Committee. You can no longer edit it.");
            return;
        }

        if ($qual->sequence_order > 1) {
            $prevQuals = EducationQualification::where('education_level_id', $qual->education_level_id)
                ->where('sequence_order', '<', $qual->sequence_order)
                ->pluck('id')->toArray();
            
            foreach ($prevQuals as $prev_id) {
                if (!isset($this->studentEducations[$prev_id])) {
                    session()->flash('error', "Please fill the details for previous semesters/courses prior to this.");
                    return;
                }
            }
        }
        
        $this->selectedQual = $qual;
        
        // Load existing if any
        if (isset($this->studentEducations[$qualId])) {
            $existing = $this->studentEducations[$qualId];
            $this->academic_year = $existing['academic_year'];
            $this->board_university = $existing['board_university'];
            $this->institution_name = $existing['institution_name'];
            $this->passing_month_year = $existing['passing_month_year'];
            $this->seat_no = $existing['seat_no'];
            $this->grade = $existing['grade'];
        } else {
            $this->resetForm();
        }
    }
 
    public function closeForm()
    {
        $this->selectedQual = null;
        $this->resetForm();
    }
 
    public function resetForm()
    {
        $this->academic_year = null;
        $this->board_university = null;
        $this->institution_name = null;
        $this->passing_month_year = null;
        $this->seat_no = null;
        $this->grade = null;
        $this->marksheet = null;
    }
 
    public function save()
    {
        $this->validate([
            'academic_year' => 'required',
            'board_university' => 'required',
            'institution_name' => 'required',
            'passing_month_year' => 'required',
            'seat_no' => 'required',
            'grade' => 'required',
            'marksheet' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048'
        ]);
 
        $path = null;
        if ($this->marksheet) {
            $path = $this->marksheet->store('marksheets', 'public');
        } else if (isset($this->studentEducations[$this->selectedQual->id])) {
            $path = $this->studentEducations[$this->selectedQual->id]['marksheet_path'] ?? null;
        }
 
        StudentEducation::updateOrCreate(
            ['user_id' => Auth::id(), 'education_qualification_id' => $this->selectedQual->id],
            [
                'academic_year' => $this->academic_year,
                'board_university' => $this->board_university,
                'institution_name' => $this->institution_name,
                'passing_month_year' => $this->passing_month_year,
                'seat_no' => $this->seat_no,
                'grade' => $this->grade,
                'marksheet_path' => $path,
                // auto-verify basic check if the same college
                'is_verified' => stripos($this->institution_name, 'Exam Management System') !== false ? true : false,
            ]
        );
 
        $this->loadData();
        $this->closeForm();
        session()->flash('message', 'Educational details updated successfully.');
    }
}; ?>

<div class="min-h-screen bg-gray-100">
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Academic Profile</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Manage your qualifications and certificates</p>
            </div>
        </div>
    </x-slot>

    <!-- Standard Main Content Container -->
    <main class="p-5 max-w-5xl mx-auto space-y-5 pb-20">
        
        <!-- Alerts & Flash Messages -->
        @if (session()->has('message'))
            <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    {{ session('message') }}
                </div>
                <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
            </div>
        @endif
        @if (session()->has('error'))
            <div class="bg-red-50 border border-red-200 text-red-700 text-sm font-medium p-3 rounded-xl flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    {{ session('error') }}
                </div>
                <button @click="$el.parentElement.remove()" class="text-red-400 hover:text-red-700 ml-4">✕</button>
            </div>
        @endif

        <!-- Card: Your Documents -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <!-- Accent Line at the top of the card -->
            <div class="h-1 bg-blue-600"></div>
            
            <div class="p-5 space-y-5">
                <div>
                    <!-- Section Title -->
                    <h3 class="text-base font-bold text-gray-900">Your Documents</h3>
                    <!-- Descriptions/Help Text -->
                    <p class="text-sm text-gray-500 mt-1">Review your submitted educational qualifications, statuses, and uploaded marksheets.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-gray-50 border-b border-gray-100 font-bold text-gray-400 uppercase tracking-widest">
                            <tr>
                                <th class="px-4 py-3 whitespace-nowrap">Action</th>
                                <th class="px-4 py-3 whitespace-nowrap">Student ID</th>
                                <th class="px-4 py-3 whitespace-nowrap">Name</th>
                                <th class="px-4 py-3 whitespace-nowrap">School Name</th>
                                <th class="px-4 py-3 whitespace-nowrap">Seat No</th>
                                <th class="px-4 py-3 whitespace-nowrap">Board Name</th>
                                <th class="px-4 py-3 whitespace-nowrap">Percentage</th>
                                <th class="px-4 py-3 whitespace-nowrap">Grade</th>
                                <th class="px-4 py-3 text-right whitespace-nowrap">Marksheet</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50 text-gray-700">
                            @forelse($studentEducations as $edu)
                                <tr class="hover:bg-blue-50/30 transition-colors">
                                    <td class="px-4 py-4 align-top">
                                        @if(!($edu['is_verified'] ?? false))
                                            <button wire:click="openForm({{ $edu['education_qualification_id'] }})" class="text-blue-500 font-bold hover:underline transition-all">
                                                Edit
                                            </button>
                                        @else
                                            <span class="text-green-600 font-bold italic">Verified</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-4 align-top font-mono text-[11px] text-gray-500">{{ Auth::user()->student_id ?? 'SRM0003214' }}</td>
                                    <td class="px-4 py-4 align-top font-bold text-gray-900 uppercase">{{ Auth::user()->first_name }} {{ Auth::user()->last_name }}</td>
                                    <td class="px-4 py-4 align-top max-w-[160px] leading-tight text-gray-600">{{ $edu['institution_name'] }}</td>
                                    <td class="px-4 py-4 align-top font-mono text-gray-900">{{ $edu['seat_no'] }}</td>
                                    <td class="px-4 py-4 align-top text-[10px] leading-tight text-gray-500 max-w-[180px]">{{ $edu['board_university'] }}</td>
                                    <td class="px-4 py-4 align-top font-bold text-gray-900">{{ $edu['grade'] }}</td>
                                    <td class="px-4 py-4 align-top font-bold text-gray-400">O</td>
                                    <td class="px-4 py-4 align-top text-right">
                                        @if($edu['marksheet_path'] ?? null)
                                            <a href="{{ Storage::url($edu['marksheet_path']) }}" target="_blank" class="inline-block group/marksheet">
                                                <div class="h-10 w-14 bg-white rounded border border-gray-200 overflow-hidden shadow-sm group-hover/marksheet:border-blue-400 transition-all p-0.5">
                                                    @php
                                                        $extension = pathinfo($edu['marksheet_path'], PATHINFO_EXTENSION);
                                                        $isImage = in_array(strtolower($extension), ['jpg', 'jpeg', 'png']);
                                                    @endphp
                                                    @if($isImage)
                                                        <img src="{{ Storage::url($edu['marksheet_path']) }}" class="w-full h-full object-cover">
                                                    @else
                                                        <div class="w-full h-full bg-red-50 flex items-center justify-center text-[8px] font-black text-red-500 uppercase">PDF</div>
                                                    @endif
                                                </div>
                                            </a>
                                        @else
                                            <span class="text-[9px] text-gray-300 font-bold uppercase italic">No File</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-16 text-center text-gray-400 italic font-medium bg-gray-50/30">
                                        <p>No educational details recorded yet.</p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Card: Manage Qualifications -->
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <!-- Accent Line -->
            <div class="h-1 bg-gray-900"></div>
            
            <div class="p-5 space-y-6">
                <div>
                    <!-- Section Title -->
                    <h3 class="text-base font-bold text-gray-900">Add / Update Qualifications</h3>
                    <!-- Descriptions/Help Text -->
                    <p class="text-sm text-gray-500 mt-1">Select the level like SSC, HSC, or Degree to enter your examination details. Please complete them in order to avoid issues during enrollment.</p>
                </div>

                <div class="space-y-10">
                    @forelse($levels as $level)
                        <div class="space-y-5" wire:key="level-{{ $level->id }}">
                            {{-- Level Header Bar (Full Width like requested) --}}
                            <div class="bg-green-100 border border-green-200 px-5 py-3 rounded-xl shadow-sm flex items-center justify-between">
                                <h4 class="text-sm font-black text-green-800 uppercase tracking-widest">{{ $level->name }}</h4>
                                <span class="text-[9px] text-green-600/70 font-bold uppercase tracking-widest">Select qualification to begin</span>
                            </div>
                            
                            {{-- Qualification Tiles Grid (Responsive tiles matching image 2) --}}
                            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                                @foreach($level->qualifications as $qual)
                                    @php
                                        // Using array access because loadData() now returns toArray()
                                        $eduData = $studentEducations[$qual->id] ?? null;
                                        $isFilled = !is_null($eduData);
                                        $isVerified = $isFilled && ($eduData['is_verified'] ?? false);
                                        
                                        // Sequence Check for UI Stability
                                        $isLockedBySequence = false;
                                        if ($qual->sequence_order > 1) {
                                            for ($i = 1; $i < $qual->sequence_order; $i++) {
                                                $prevId = $level->qualifications->where('sequence_order', $i)->first()?->id;
                                                if ($prevId && !isset($studentEducations[$prevId])) {
                                                    $isLockedBySequence = true;
                                                    break;
                                                }
                                            }
                                        }
                                    @endphp
                                    
                                    <button wire:click="openForm({{ $qual->id }})" 
                                            wire:key="qual-{{ $qual->id }}"
                                            @if($isLockedBySequence) disabled @endif
                                            class="flex flex-col items-center justify-center min-h-[90px] p-4 rounded-2xl border transition-all relative group
                                            {{ $isLockedBySequence ? 'bg-gray-50 border-gray-100 opacity-60 cursor-not-allowed' : 
                                               ($isVerified ? 'bg-white border-green-400 shadow-sm border-2' : 
                                               ($isFilled ? 'bg-white border-blue-400 shadow-sm border-2' : 
                                               'bg-white border-gray-200 shadow-sm hover:border-blue-600 hover:shadow-xl active:scale-95')) }}">
                                        
                                        <span class="text-sm font-black text-center {{ $isLockedBySequence ? 'text-gray-400' : 'text-blue-600' }} uppercase tracking-tighter leading-none">{{ $qual->name }}</span>
                                        
                                        @if($isLockedBySequence)
                                            <div class="mt-2 bg-gray-100 p-1 rounded-full">
                                                <svg class="h-3 w-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 00-2 2z"></path></svg>
                                            </div>
                                        @else
                                            <div class="mt-2 h-1.5 w-10 rounded-full overflow-hidden bg-gray-100 border border-gray-100">
                                                <div class="h-full {{ $isVerified ? 'bg-green-500 w-full' : ($isFilled ? 'bg-blue-500 w-full' : 'w-0') }}"></div>
                                            </div>
                                            <span class="mt-1 text-[9px] font-black uppercase tracking-widest {{ $isVerified ? 'text-green-600' : ($isFilled ? 'text-blue-600' : 'text-gray-400') }}">
                                                {{ $isVerified ? '✔ Verified' : ($isFilled ? '📝 Saved' : '') }}
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-20 bg-gray-50 rounded-2xl border-2 border-dashed border-gray-200">
                            <p class="text-gray-500 font-bold uppercase text-[10px] tracking-widest">No Qualification Levels Configured in Database</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

    </main>

    <!-- Professional Modal (Redesigned matching Global Controls) -->
    @if($selectedQual)
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4 sm:p-6 bg-gray-900/80 backdrop-blur-md overflow-hidden w-full h-full">
        <div class="bg-white rounded-3xl w-full max-w-4xl shadow-2xl relative flex flex-col max-h-[95vh] overflow-hidden">
            <!-- Modal Header (Match Master Header) -->
            <div class="bg-gray-900 px-8 py-6 flex items-center justify-between border-b border-gray-800">
                <div class="flex items-center gap-4">
                    <div class="h-10 w-10 bg-blue-600 rounded-xl flex items-center justify-center shadow-lg shadow-blue-900/40">
                         <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-xl font-black text-white tracking-tight uppercase leading-none">Examination Entry</h3>
                        <p class="text-[10px] text-gray-400 font-bold uppercase tracking-widest mt-1.5 opacity-80">{{ $selectedQual->name }} DETAILS • {{ now()->format('Y') }} SESSION</p>
                    </div>
                </div>
                <button type="button" wire:click="closeForm" class="h-10 w-10 flex items-center justify-center bg-gray-800 hover:bg-red-600 rounded-full transition-all border border-gray-700 text-gray-400 hover:text-white group">
                    <svg class="h-5 w-5 transform group-hover:rotate-90 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>
            
            <form wire:submit.prevent="save" class="flex flex-col flex-1 overflow-hidden bg-gray-50/50">
                <div class="p-8 pb-10 flex-1 overflow-y-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        
                        {{-- Field Set 1: Authority & Time --}}
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest pl-1">Academic Year</label>
                            <div class="relative group">
                                <select wire:model="academic_year" required class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-3.5 focus:ring-4 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all shadow-sm appearance-none">
                                    <option value="">Select Session Year</option>
                                    @for($i = date('Y'); $i >= 2010; $i--)
                                        <option value="{{ $i-1 }}-{{ $i }}">{{ $i-1 }}-{{ $i }}</option>
                                    @endfor
                                </select>
                                <div class="absolute inset-y-0 right-4 flex items-center pointer-events-none text-gray-400">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                </div>
                            </div>
                            @error('academic_year') <span class="text-[10px] text-red-500 font-bold uppercase tracking-wider pl-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest pl-1">Board / University</label>
                            <select wire:model="board_university" required class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-3.5 focus:ring-4 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all shadow-sm">
                                <option value="">Select Governing Board</option>
                                <option value="Maharashtra State Board">Maharashtra State Board</option>
                                <option value="University of Mumbai">University of Mumbai</option>
                                <option value="Other">Other National/State Authority</option>
                            </select>
                            @error('board_university') <span class="text-[10px] text-red-500 font-bold uppercase tracking-wider pl-1">{{ $message }}</span> @enderror
                        </div>

                        {{-- Field Set 2: Institution --}}
                        <div class="md:col-span-2 space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest pl-1">Full Institution Name</label>
                            <input wire:model="institution_name" required type="text" 
                                class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-3.5 focus:ring-4 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all shadow-sm tracking-tight" 
                                placeholder="Enter school, college, or university branch name..." />
                            @error('institution_name') <span class="text-[10px] text-red-500 font-bold uppercase tracking-wider pl-1">{{ $message }}</span> @enderror
                        </div>

                        {{-- Field Set 3: Exam Metadata --}}
                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest pl-1">Passing Date (Month/Year)</label>
                            <input wire:model="passing_month_year" required type="month" 
                                class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-3.5 focus:ring-4 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all shadow-sm" />
                            @error('passing_month_year') <span class="text-[10px] text-red-500 font-bold uppercase tracking-wider pl-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest pl-1">Seat / Examination Number</label>
                            <input wire:model="seat_no" required type="text" 
                                class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-3.5 focus:ring-4 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all shadow-sm font-mono uppercase" 
                                placeholder="e.g. M123456" />
                            @error('seat_no') <span class="text-[10px] text-red-500 font-bold uppercase tracking-wider pl-1">{{ $message }}</span> @enderror
                        </div>

                        <div class="space-y-2">
                            <label class="text-xs font-black text-gray-500 uppercase tracking-widest pl-1">Percentage / Grade / CGPA</label>
                            <input wire:model="grade" required type="text" 
                                class="w-full bg-white border border-gray-200 rounded-xl text-sm font-bold text-gray-900 px-4 py-3.5 focus:ring-4 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all shadow-sm" 
                                placeholder="e.g. 85.5% or A+" />
                            @error('grade') <span class="text-[10px] text-red-500 font-bold uppercase tracking-wider pl-1">{{ $message }}</span> @enderror
                        </div>

                        {{-- Field Set 4: Document --}}
                        <div class="space-y-2">
                            <label class="text-xs font-black {{ $marksheet ? 'text-blue-600' : 'text-gray-500' }} uppercase tracking-widest pl-1">Upload Marksheet (PDF/IMG)</label>
                            <div class="relative bg-white border {{ $marksheet ? 'border-blue-400 ring-2 ring-blue-50' : 'border-gray-200' }} rounded-xl px-4 py-2 transition-all">
                                <input wire:model="marksheet" type="file" class="w-full text-xs font-bold text-gray-600 file:bg-gray-100 file:border-0 file:rounded-lg file:px-4 file:py-1.5 file:mr-4 file:text-[10px] file:font-black file:uppercase file:text-gray-700 hover:file:bg-gray-200 cursor-pointer" />
                            </div>
                            @error('marksheet') <span class="text-[10px] text-red-500 font-bold uppercase tracking-wider pl-1">{{ $message }}</span> @enderror
                            
                            @if(isset($studentEducations[$selectedQual->id]) && ($studentEducations[$selectedQual->id]['marksheet_path'] ?? null))
                                <div class="mt-2 bg-blue-600/5 border border-blue-100 p-3 rounded-xl flex items-center justify-between">
                                    <p class="text-[10px] text-blue-700 font-black uppercase tracking-widest flex items-center gap-2">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        Current Marksheet Ready
                                    </p>
                                    <a href="{{ Storage::url($studentEducations[$selectedQual->id]['marksheet_path']) }}" target="_blank" class="text-[10px] bg-blue-600 text-white px-3 py-1 rounded-full font-black uppercase tracking-widest hover:bg-blue-700 transition">View</a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="p-8 flex-shrink-0 bg-gray-900 border-t border-gray-800 flex flex-col sm:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-3">
                         <div class="h-12 w-12 bg-white/5 border border-white/10 rounded-xl flex items-center justify-center text-blue-500">
                             <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                         </div>
                         <div class="hidden sm:block">
                             <p class="text-xs font-bold text-white uppercase tracking-wider">Submission Review</p>
                             <p class="text-[10px] text-gray-500 font-bold uppercase tracking-widest mt-0.5">Please ensure all numbers match your original marksheet.</p>
                         </div>
                    </div>
                    <div class="flex items-center gap-4 w-full sm:w-auto">
                        <button type="button" wire:click="closeForm" class="w-full sm:w-auto px-8 py-3 bg-gray-800 hover:bg-gray-700 text-gray-300 font-black text-xs uppercase tracking-widest rounded-xl transition-all border border-gray-700">Discard</button>
                        <button type="submit" class="w-full sm:w-auto px-10 py-3 bg-blue-600 hover:bg-blue-500 text-white font-black text-xs uppercase tracking-widest rounded-xl transition-all shadow-xl shadow-blue-900/40 relative overflow-hidden group">
                           <span wire:loading.remove wire:target="save">Finalize Entry</span>
                           <span wire:loading wire:target="save">Processing...</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
