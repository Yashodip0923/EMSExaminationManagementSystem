<?php

use App\Models\Department;
use App\Models\AcademicYear;
use App\Models\DepartmentTeacher;
use App\Models\DepartmentHod;
use App\Models\User;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    public $departments;
    public $academicYears;
    
    public $selected_department_id = '';
    public $selected_academic_year_id = '';
    
    public $hod_id = '';
    public $teacher_search = '';
    public $isOpen = false;
    
    public function mount()
    {
        $this->departments = Department::where('is_active', true)->orderBy('name')->get();
        $this->academicYears = AcademicYear::where('is_active', true)->orderBy('start_date', 'desc')->get();
        
        $activeAY = AcademicYear::where('is_active', true)->orderBy('start_date', 'desc')->first();
        if ($activeAY) {
            $this->selected_academic_year_id = $activeAY->id;
        }
    }

    public function updatedSelectedDepartmentId()
    {
        $this->loadHod();
    }

    public function updatedSelectedAcademicYearId()
    {
        $this->loadHod();
    }

    private function loadHod()
    {
        if ($this->selected_department_id && $this->selected_academic_year_id) {
            $currentHod = DepartmentHod::where('department_id', $this->selected_department_id)
                ->where('academic_year_id', $this->selected_academic_year_id)
                ->where('is_active', true)
                ->first();
            $this->hod_id = $currentHod ? $currentHod->hod_id : '';
        } else {
            $this->hod_id = '';
        }
    }

    public function saveHod()
    {
        $this->validate([
            'selected_department_id' => 'required',
            'selected_academic_year_id' => 'required',
            'hod_id' => 'required|exists:users,id',
        ]);

        DepartmentHod::where('department_id', $this->selected_department_id)
            ->where('academic_year_id', $this->selected_academic_year_id)
            ->update(['is_active' => false]);

        DepartmentHod::create([
            'department_id' => $this->selected_department_id,
            'academic_year_id' => $this->selected_academic_year_id,
            'hod_id' => $this->hod_id,
            'is_active' => true,
            'assigned_by' => auth()->id(),
        ]);

        session()->flash('message', 'Head of Department assigned successfully.');
    }

    public function addTeacher($userId)
    {
        $this->validate([
            'selected_department_id' => 'required',
            'selected_academic_year_id' => 'required',
        ]);

        $exists = DepartmentTeacher::where('department_id', $this->selected_department_id)
            ->where('academic_year_id', $this->selected_academic_year_id)
            ->where('teacher_id', $userId)
            ->exists();

        if ($exists) {
            session()->flash('error', 'Error: Teacher is already assigned to this department.');
            return;
        }

        DepartmentTeacher::create([
            'department_id' => $this->selected_department_id,
            'academic_year_id' => $this->selected_academic_year_id,
            'teacher_id' => $userId,
            'is_active' => true,
            'assigned_by' => auth()->id(),
        ]);

        session()->flash('message', 'Teacher assigned successfully.');
        $this->teacher_search = '';
    }

    public function removeTeacher($id)
    {
        DepartmentTeacher::findOrFail($id)->delete();
        session()->flash('message', 'Teacher removed successfully.');
    }

    public function with(): array
    {
        return [
            'staff' => $this->selected_department_id && $this->selected_academic_year_id
                ? DepartmentTeacher::with('teacher')
                    ->where('department_id', $this->selected_department_id)
                    ->where('academic_year_id', $this->selected_academic_year_id)
                    ->get()
                : [],
            'teachers' => $this->teacher_search
                ? User::where(function($q) {
                        $q->where('first_name', 'ilike', '%' . $this->teacher_search . '%')
                          ->orWhere('last_name', 'ilike', '%' . $this->teacher_search . '%')
                          ->orWhere('email', 'ilike', '%' . $this->teacher_search . '%');
                    })
                    ->limit(5)
                    ->get()
                : [],
            'allUsers' => User::orderBy('first_name')->orderBy('last_name')->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Manage Department Staff</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider hidden md:block">{{ now()->format('d M Y, h:i A') }}</span>
        </div>
    </header>

    <main class="p-5 space-y-6">

        @if (session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        @if (session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                {{ session('error') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-red-400 hover:text-red-700 ml-4">✕</button>
        </div>
        @endif

        {{-- Filters Bar --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Select Department</label>
                    <select wire:model.live="selected_department_id" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium transition-all">
                        <option value="">-- All Departments --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1.5">Select Academic Year</label>
                    <select wire:model.live="selected_academic_year_id" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-medium transition-all">
                        <option value="">-- All Academic Years --</option>
                        @foreach($academicYears as $ay)
                            <option value="{{ $ay->id }}">{{ $ay->title }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        @if($selected_department_id && $selected_academic_year_id)
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                {{-- HOD Assignment Card --}}
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                        <div class="h-1 bg-blue-600"></div>
                        <div class="p-5">
                            <h3 class="text-sm font-bold text-gray-900 mb-4">Head of Department (HOD)</h3>
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-gray-500 mb-1.5">Select Teacher</label>
                                    <select wire:model="hod_id" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500">
                                        <option value="">-- Select Teacher --</option>
                                        @foreach($allUsers as $user)
                                            <option value="{{ $user->id }}">{{ $user->first_name }} {{ $user->last_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <button wire:click="saveHod" class="w-full bg-blue-600 hover:bg-blue-700 text-white py-2.5 rounded-lg text-sm font-bold transition-colors shadow-sm">
                                    Save HOD
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Assigned Teachers Card --}}
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden flex flex-col h-full">
                        <div class="h-1 bg-blue-600 shrink-0"></div>
                        
                        <div class="p-5 border-b border-gray-100 flex items-center justify-between bg-gray-50 shrink-0">
                            <h3 class="text-sm font-bold text-gray-900">Assigned Teachers</h3>
                            <span class="text-xs font-bold text-gray-500 bg-white px-2 py-1 rounded-md border border-gray-200 shadow-sm">{{ $staff->count() }} Teachers</span>
                        </div>
                        
                        <div class="p-5 flex-grow">
                            {{-- Teacher Search --}}
                            <div class="relative mb-6">
                                <label class="block text-xs font-bold text-gray-700 mb-1.5">Assign New Teacher</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                    </div>
                                    <input wire:model.live.debounce.300ms="teacher_search" type="text" placeholder="Search by name or email..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 transition-all">
                                </div>
                                
                                {{-- Search Results Dropdown --}}
                                @if($teachers->count() > 0 && $teacher_search)
                                    <div class="absolute z-20 w-full bg-white mt-1 border border-gray-200 rounded-lg shadow-xl overflow-hidden">
                                        @foreach($teachers as $teacher)
                                            <button wire:click="addTeacher('{{ $teacher->id }}')" class="w-full text-left px-5 py-3 hover:bg-blue-50 flex items-center justify-between group transition-colors border-b border-gray-50 last:border-0">
                                                <div class="flex items-center gap-3">
                                                    <div class="h-8 w-8 bg-blue-100 text-blue-700 rounded-md flex items-center justify-center text-sm font-bold">
                                                        {{ strtoupper(substr($teacher->first_name, 0, 1)) }}
                                                    </div>
                                                    <div>
                                                        <div class="text-sm font-bold text-gray-900 leading-none">{{ $teacher->first_name }} {{ $teacher->last_name }}</div>
                                                        <div class="text-xs text-gray-500 mt-1">{{ $teacher->email }}</div>
                                                    </div>
                                                </div>
                                                <span class="text-xs font-bold text-blue-600 bg-white border border-blue-200 px-2 py-1 rounded shadow-sm opacity-0 group-hover:opacity-100 transition-opacity">Assign +</span>
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            {{-- Teachers List --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @forelse($staff as $member)
                                    <div class="flex items-center justify-between p-4 bg-white border border-gray-200 rounded-xl hover:border-blue-300 hover:shadow-md transition-all group">
                                        <div class="flex items-center gap-3">
                                            <div class="h-10 w-10 bg-gray-100 rounded-lg flex items-center justify-center text-gray-600 font-bold text-lg group-hover:bg-blue-50 group-hover:text-blue-700 transition-colors">
                                                {{ strtoupper(substr($member->teacher->first_name, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="text-sm font-bold text-gray-900 leading-tight">{{ $member->teacher->first_name }} {{ $member->teacher->last_name }}</div>
                                                <div class="text-xs text-gray-500 mt-0.5">{{ $member->teacher->email }}</div>
                                            </div>
                                        </div>
                                        <button wire:click="removeTeacher('{{ $member->id }}')" class="text-gray-400 hover:text-red-500 p-1.5 rounded-md hover:bg-red-50 transition-colors" title="Remove Teacher">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                @empty
                                    <div class="col-span-full py-12 text-center bg-gray-50 rounded-xl border border-dashed border-gray-200">
                                        <p class="text-sm font-bold text-gray-500">No teachers assigned yet.</p>
                                        <p class="text-xs text-gray-400 mt-1">Search above to add teachers to this department.</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div class="py-20 text-center bg-white rounded-xl border border-gray-200 shadow-sm flex flex-col items-center">
                <div class="p-4 bg-gray-50 rounded-full mb-4 border border-gray-100">
                    <svg class="w-10 h-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-gray-700">Select Options</h3>
                <p class="text-sm text-gray-500 mt-1">Please select a department and academic year to view and manage staff.</p>
            </div>
        @endif
        
    </main>
</div>
