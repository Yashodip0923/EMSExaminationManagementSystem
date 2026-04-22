<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    public function logout(Logout $logout): void
    {
        $logout();
        $this->redirect('/', navigate: true);
    }

    public function switchRole($roleId)
    {
        $user = auth()->user();
        if ($user->roles->contains('id', $roleId)) {
            session(['active_role_id' => $roleId]);
            return $this->redirect('/dashboard', navigate: true);
        }
    }
}; ?>

<div x-data="{ isMobile: window.innerWidth <= 640 }" @resize.window="isMobile = window.innerWidth <= 640" x-cloak>
    
    <style>
        .nav-scroll::-webkit-scrollbar {
            width: 4px;
        }
        .nav-scroll::-webkit-scrollbar-track {
            background: transparent; 
        }
        .nav-scroll::-webkit-scrollbar-thumb {
            background: #374151; 
            border-radius: 4px;
        }
        .nav-scroll:hover::-webkit-scrollbar-thumb {
            background: #4B5563; 
        }
    </style>

    <!-- Mobile Overlay -->
    <div x-show="sidebarOpen" @click="sidebarOpen = false"
         class="fixed inset-0 z-40 bg-gray-900/60 backdrop-blur-sm transition-opacity sm:hidden"
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"></div>

    <nav :class="{'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen && isMobile}"
         class="fixed inset-y-0 left-0 z-50 flex-shrink-0 flex flex-col w-[260px] h-screen bg-gray-900 text-gray-300 overflow-hidden shadow-2xl transition-transform duration-300 ease-in-out sm:relative sm:translate-x-0 border-r border-gray-800">
        
        <!-- Sidebar Header Area -->
        <div class="h-16 flex-shrink-0 flex items-center px-6 bg-gray-900 border-b border-gray-800/50">
             <div class="flex items-center gap-3">
                 <div class="h-8 w-8 bg-blue-600 rounded flex items-center justify-center flex-shrink-0 shadow-lg shadow-blue-900/20">
                     <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                 </div>
                 <span class="text-sm font-bold text-white tracking-tight">Exam System</span>
             </div>
             <!-- Mobile Close Button -->
             <button @click="sidebarOpen = false" class="sm:hidden text-gray-500 hover:text-white focus:outline-none ml-auto">
                 <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
             </button>
        </div>

        @php
            $user = auth()->user();
            $activeRole = $user->active_role;
            $isAdmin = $activeRole && $activeRole->name === 'Admin';
            $isStudent = $activeRole && $activeRole->name === 'Student';
            
            $canManageAcademic = $user->hasPermissionTo('system.manage-master-data') || $user->hasPermissionTo('academic.manage-courses');
            $canManageEnrollment = $user->hasPermissionTo('enrollment.manage');
            $canManageExams = $user->hasPermissionTo('exam.manage-exam-events');
            $canManageMarks = $user->hasPermissionTo('marks.enter') || $user->hasPermissionTo('staff.manage-marks-sessions');
            $canManageUsers = $user->hasPermissionTo('system.manage-users');
            
            $isStudentView = $isStudent;
        @endphp

        <div class="flex-1 overflow-y-auto w-full pb-4 nav-scroll">
            
            <!-- User Profile & Role Switch -->
            <div class="px-4 mt-4 mb-4">
                <a href="{{ route('profile.edit') }}" wire:navigate class="flex items-center gap-3 w-full p-2.5 rounded-xl hover:bg-gray-800 transition shadow-sm border border-transparent hover:border-gray-700">
                    <div class="h-10 w-10 bg-blue-600 rounded-lg flex items-center justify-center text-white font-bold text-lg shadow-inner flex-shrink-0">
                         <span x-data="{ initial: '{{ auth()->user()->first_name ? substr(auth()->user()->first_name, 0, 1) : 'U' }}' }" x-text="initial"></span>
                    </div>
                    <div class="truncate overflow-hidden">
                        <p class="text-[13px] font-bold text-white truncate leading-tight" x-data="{{ json_encode(['name' => auth()->user()->first_name . ' ' . auth()->user()->last_name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></p>
                        <p class="text-[10px] text-gray-400 font-medium truncate mt-0.5">Manage Profile</p>
                    </div>
                </a>

                @if($user->roles->count() > 1)
                <div class="mt-3 relative" x-data="{ openRole: false }">
                    <button @click="openRole = !openRole" class="flex items-center justify-between w-full px-3 py-2 bg-gray-800/80 hover:bg-gray-800 rounded-lg border border-gray-700 transition">
                        <span class="text-[11px] font-bold text-gray-300">Role: <span class="text-white">{{ $activeRole->name ?? 'Select Role' }}</span></span>
                        <svg class="w-3.5 h-3.5 text-gray-400 transition-transform" :class="{'rotate-180': openRole}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </button>
                    
                    <div x-show="openRole" x-collapse class="mt-1.5 space-y-1 bg-gray-800 rounded-lg border border-gray-700 overflow-hidden">
                        @foreach($user->roles as $role)
                            <button wire:click="switchRole('{{ $role->id }}')" 
                                    class="w-full text-left px-4 py-2 text-[11px] font-bold transition flex items-center justify-between {{ ($activeRole->id ?? '') === $role->id ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white hover:bg-gray-700' }}">
                                {{ $role->name }}
                                @if(($activeRole->id ?? '') === $role->id)
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <div class="px-4 space-y-1">
                <!-- GENERAL SECTION -->
                <p class="px-2 text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-2 mt-2">Overview</p>
                
                <a href="{{ route('dashboard') }}" wire:navigate class="{{ request()->routeIs('dashboard') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                    <svg class="{{ request()->routeIs('dashboard') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                    </svg>
                    Dashboard
                </a>

                <a href="{{ route('personal') }}" wire:navigate class="{{ request()->routeIs('personal') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                    <svg class="{{ request()->routeIs('personal') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    Personal Details
                </a>

                <!-- STUDENT PORTAL SECTION -->
                @if($isStudentView)
                    <p class="px-2 text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-2 mt-6">Student Activity</p>

                    <a href="{{ route('student.educations') }}" wire:navigate class="{{ request()->routeIs('student.educations') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                        <svg class="{{ request()->routeIs('student.educations') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" /></svg>
                        Educations
                    </a>

                    <a href="{{ route('student.course-selection') }}" wire:navigate class="{{ request()->routeIs('student.course-selection') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                        <svg class="{{ request()->routeIs('student.course-selection') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        Course Selection
                    </a>

                    <a href="{{ route('student.exam-form') }}" wire:navigate class="{{ request()->routeIs('student.exam-form') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                        <svg class="{{ request()->routeIs('student.exam-form') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Exam Form
                    </a>

                    <a href="{{ route('student.fees-receipts') }}" wire:navigate class="{{ request()->routeIs('student.fees-receipts') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                         <svg class="{{ request()->routeIs('student.fees-receipts') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        Fees & Receipts
                    </a>

                    <a href="{{ route('student.hall-ticket') }}" wire:navigate class="{{ request()->routeIs('student.hall-ticket') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                        <svg class="{{ request()->routeIs('student.hall-ticket') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        Hall Ticket
                    </a>
                    
                    <a href="{{ route('student.results-atkt') }}" wire:navigate class="{{ request()->routeIs('student.results-atkt') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                        <svg class="{{ request()->routeIs('student.results-atkt') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Results & ATKT
                    </a>

                    <a href="{{ route('student.practice-arena') }}" wire:navigate class="{{ request()->routeIs('student.practice-arena') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                        <svg class="{{ request()->routeIs('student.practice-arena') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"></path></svg>
                        AI Practice Arena
                    </a>
                    
                    <a href="{{ route('student.re-evaluations') }}" wire:navigate class="{{ request()->routeIs('student.re-evaluations') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group">
                        <svg class="{{ request()->routeIs('student.re-evaluations') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 21h7a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v11m0 5l4.879-4.879m0 0a3 3 0 104.243-4.242 3 3 0 00-4.243 4.242z"></path></svg>
                        Re-evaluations
                    </a>

                    @if($user->active_role->name === 'Teacher')
                        <a href="{{ route('student.teaching-request') }}" wire:navigate class="{{ request()->routeIs('student.teaching-request') ? 'bg-blue-600 text-white shadow-md' : 'bg-gray-800 text-gray-300 hover:bg-gray-700 hover:text-white' }} flex items-center px-3 py-3 rounded-lg transition-all text-xs font-bold mt-4 border border-gray-700 w-full group">
                            <svg class="{{ request()->routeIs('student.teaching-request') ? 'text-white' : 'text-blue-500' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                            Apply for Subjects
                        </a>
                    @endif
                @endif

                <!-- ADMIN / STAFF PORTAL SECTION -->
                @php
                    $isFaculty = in_array($activeRole->name ?? '', ['Teacher', 'HOD', 'Examinar', 'Principal', 'Exam Committee']);
                @endphp
                
                @if($isAdmin || $isFaculty || $canManageAcademic || $canManageEnrollment || $canManageExams || $canManageMarks || $canManageUsers)
                    
                    <p class="px-2 text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-2 mt-6">Administration</p>

                    @if($isAdmin || $canManageAcademic)
                    <div x-data="{ openMenu: {{ request()->is('admin/master-data/*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="openMenu = !openMenu" class="w-full text-gray-400 hover:bg-gray-800 hover:text-white group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors justify-between {{ request()->is('admin/master-data/*') ? 'bg-gray-800/80 text-white' : '' }}">
                            <div class="flex items-center">
                                <svg class="{{ request()->is('admin/master-data/*') ? 'text-white' : 'text-gray-500' }} group-hover:text-gray-300 mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                Master Data
                            </div>
                            <svg :class="{'rotate-180': openMenu}" class="ml-auto h-3.5 w-3.5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openMenu" x-collapse class="pl-10 space-y-1">
                            <a href="{{ route('admin.master-data.academic-years') }}" wire:navigate class="{{ request()->routeIs('admin.master-data.academic-years') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Academic Years</a>
                            <a href="{{ route('admin.master-data.programs') }}" wire:navigate class="{{ request()->routeIs('admin.master-data.programs') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Programs</a>
                            <a href="{{ route('admin.master-data.program-outcomes') }}" wire:navigate class="{{ request()->routeIs('admin.master-data.program-outcomes') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Program Outcomes</a>
                            <a href="{{ route('admin.master-data.courses') }}" wire:navigate class="{{ request()->routeIs('admin.master-data.courses') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Courses</a>
                            <a href="{{ route('admin.master-data.course-subjects') }}" wire:navigate class="{{ request()->routeIs('admin.master-data.course-subjects') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Subjects per Course</a>
                            <a href="{{ route('admin.master-data.grades') }}" wire:navigate class="{{ request()->routeIs('admin.master-data.grades') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Grades</a>
                        </div>
                    </div>
                    @endif

                    @if($isAdmin || in_array($activeRole->name ?? '', ['Clerk', 'Helpline Desk', 'Admission Committee']) || $canManageEnrollment)
                    <div x-data="{ openMenu: {{ request()->is('admin/enrollments/*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="openMenu = !openMenu" class="w-full text-gray-400 hover:bg-gray-800 hover:text-white group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors justify-between {{ request()->is('admin/enrollments/*') ? 'bg-gray-800/80 text-white' : '' }}">
                            <div class="flex items-center">
                                <svg class="{{ request()->is('admin/enrollments/*') ? 'text-white' : 'text-gray-500' }} group-hover:text-gray-300 mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                Enrollments
                            </div>
                            <svg :class="{'rotate-180': openMenu}" class="ml-auto h-3.5 w-3.5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openMenu" x-collapse class="pl-10 space-y-1">
                            <a href="{{ route('admin.enrollments.student-enrollments') }}" wire:navigate class="{{ request()->routeIs('admin.enrollments.student-enrollments') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Student Directory</a>
                            <a href="{{ route('admin.enrollments.education-verification') }}" wire:navigate class="{{ request()->routeIs('admin.enrollments.education-verification') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Verify Admissions</a>
                            <a href="{{ route('admin.enrollments.exam-registrations') }}" wire:navigate class="{{ request()->routeIs('admin.enrollments.exam-registrations') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Exam Registrations</a>
                        </div>
                    </div>
                    @endif

                    @if($isAdmin || in_array($activeRole->name ?? '', ['Exam Committee', 'Principal']) || $canManageExams)
                    <div x-data="{ openMenu: {{ request()->is('admin/exams/*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="openMenu = !openMenu" class="w-full text-gray-400 hover:bg-gray-800 hover:text-white group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors justify-between {{ request()->is('admin/exams/*') ? 'bg-gray-800/80 text-white' : '' }}">
                            <div class="flex items-center">
                                <svg class="{{ request()->is('admin/exams/*') ? 'text-white' : 'text-gray-500' }} group-hover:text-gray-300 mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                                Examinations
                            </div>
                            <svg :class="{'rotate-180': openMenu}" class="ml-auto h-3.5 w-3.5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openMenu" x-collapse class="pl-10 space-y-1">
                            <a href="{{ route('admin.exams.events') }}" wire:navigate class="{{ request()->routeIs('admin.exams.events') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Exam Events</a>
                            <a href="{{ route('admin.exams.scheduling') }}" wire:navigate class="{{ request()->routeIs('admin.exams.scheduling') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Scheduling</a>
                            <a href="{{ route('admin.exams.examiner-assignment') }}" wire:navigate class="{{ request()->routeIs('admin.exams.examiner-assignment') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Examiner Assignments</a>
                            <a href="{{ route('admin.exams.form-approvals') }}" wire:navigate class="{{ request()->routeIs('admin.exams.form-approvals') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Form Approvals</a>
                            <a href="{{ route('admin.exams.mark-validations') }}" wire:navigate class="{{ request()->routeIs('admin.exams.mark-validations') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Mark Validations</a>
                            <a href="{{ route('admin.exams.declare-results') }}" wire:navigate class="{{ request()->routeIs('admin.exams.declare-results') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Declare Results</a>
                            <a href="{{ route('admin.exams.question-paper-vault') }}" wire:navigate class="{{ request()->routeIs('admin.exams.question-paper-vault') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} flex items-center px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">
                                Question Papers
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($isAdmin || in_array($activeRole->name ?? '', ['Teacher', 'HOD', 'Examinar']) || $canManageMarks)
                    <div x-data="{ openMenu: {{ request()->is('admin/staff/*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="openMenu = !openMenu" class="w-full text-gray-400 hover:bg-gray-800 hover:text-white group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors justify-between {{ request()->is('admin/staff/*') ? 'bg-gray-800/80 text-white' : '' }}">
                            <div class="flex items-center">
                                <svg class="{{ request()->is('admin/staff/*') ? 'text-white' : 'text-gray-500' }} group-hover:text-gray-300 mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                                Faculty & Marks
                            </div>
                            <svg :class="{'rotate-180': openMenu}" class="ml-auto h-3.5 w-3.5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openMenu" x-collapse class="pl-10 space-y-1">
                             @if($isAdmin || $user->hasRole('HOD'))
                                <a href="{{ route('admin.staff.department-staff') }}" wire:navigate class="{{ request()->routeIs('admin.staff.department-staff') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Department Staff</a>
                                <a href="{{ route('admin.staff.subject-assignments') }}" wire:navigate class="{{ request()->routeIs('admin.staff.subject-assignments') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Assign Subjects</a>
                                <a href="{{ route('admin.staff.teaching-requests') }}" wire:navigate class="{{ request()->routeIs('admin.staff.teaching-requests') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Teaching Requests</a>
                                <a href="{{ route('admin.staff.marks-approval') }}" wire:navigate class="{{ request()->routeIs('admin.staff.marks-approval') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Marks Approval</a>
                            @endif
                            <a href="{{ route('admin.staff.marks-entry-sessions') }}" wire:navigate class="{{ request()->routeIs('admin.staff.marks-entry-sessions') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Marks Entry</a>
                            @if($isAdmin || $user->hasRole('Principal'))
                                <a href="{{ route('admin.staff.principal-console') }}" wire:navigate class="{{ request()->routeIs('admin.staff.principal-console') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Principal Console</a>
                            @endif
                            <a href="{{ route('admin.staff.question-paper-uploader') }}" wire:navigate class="{{ request()->routeIs('admin.staff.question-paper-uploader') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} flex items-center px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">
                                Upload Papers
                            </a>
                            <a href="{{ route('admin.staff.marks-entry-terminal') }}" class="mt-2 mb-1 flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white px-3 py-2 rounded-lg font-bold text-xs transition shadow-sm w-[90%] mx-auto">
                                Secure Terminal
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($isAdmin || $user->hasRole('Clerk') || $user->hasPermissionTo('manage-fees'))
                    <div x-data="{ openMenu: {{ request()->is('admin/accounts/*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="openMenu = !openMenu" class="w-full text-gray-400 hover:bg-gray-800 hover:text-white group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors justify-between {{ request()->is('admin/accounts/*') ? 'bg-gray-800/80 text-white' : '' }}">
                            <div class="flex items-center">
                                <svg class="{{ request()->is('admin/accounts/*') ? 'text-white' : 'text-gray-500' }} group-hover:text-gray-300 mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                Accounts & Fees
                            </div>
                            <svg :class="{'rotate-180': openMenu}" class="ml-auto h-3.5 w-3.5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openMenu" x-collapse class="pl-10 space-y-1">
                            <a href="{{ route('admin.accounts.fee-collection') }}" wire:navigate class="{{ request()->routeIs('admin.accounts.fee-collection') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Fee Collection</a>
                            <a href="{{ route('admin.accounts.reports') }}" wire:navigate class="{{ request()->routeIs('admin.accounts.reports') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Financial Reports</a>
                        </div>
                    </div>
                    @endif

                    @if($isAdmin || $user->hasRole('Helpline Desk') || $user->hasPermissionTo('manage-support-tickets'))
                    <div x-data="{ openMenu: {{ request()->is('admin/support/*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="openMenu = !openMenu" class="w-full text-gray-400 hover:bg-gray-800 hover:text-white group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors justify-between {{ request()->is('admin/support/*') ? 'bg-gray-800/80 text-white' : '' }}">
                            <div class="flex items-center">
                                <svg class="{{ request()->is('admin/support/*') ? 'text-white' : 'text-gray-500' }} group-hover:text-gray-300 mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                Support Desk
                            </div>
                            <svg :class="{'rotate-180': openMenu}" class="ml-auto h-3.5 w-3.5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openMenu" x-collapse class="pl-10 space-y-1">
                            <a href="{{ route('admin.support.tickets') }}" wire:navigate class="{{ request()->routeIs('admin.support.tickets') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">All Tickets</a>
                        </div>
                    </div>
                    @endif

                    @if($isAdmin || $canManageUsers)
                    <div x-data="{ openMenu: {{ request()->is('admin/users/*') ? 'true' : 'false' }} }" class="space-y-1">
                        <button @click="openMenu = !openMenu" class="w-full text-gray-400 hover:bg-gray-800 hover:text-white group flex items-center px-3 py-2.5 rounded-lg text-sm font-medium transition-colors justify-between {{ request()->is('admin/users/*') ? 'bg-gray-800/80 text-white' : '' }}">
                            <div class="flex items-center">
                                <svg class="{{ request()->is('admin/users/*') ? 'text-white' : 'text-gray-500' }} group-hover:text-gray-300 mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                                IT Admin
                            </div>
                            <svg :class="{'rotate-180': openMenu}" class="ml-auto h-3.5 w-3.5 transform transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                        </button>
                        <div x-show="openMenu" x-collapse class="pl-10 space-y-1">
                            <a href="{{ route('admin.users.manage') }}" wire:navigate class="{{ request()->routeIs('admin.users.manage') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">User Management</a>
                            <a href="{{ route('admin.users.roles') }}" wire:navigate class="{{ request()->routeIs('admin.users.roles') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Roles</a>
                            <a href="{{ route('admin.users.role-permissions') }}" wire:navigate class="{{ request()->routeIs('admin.users.role-permissions') ? 'text-blue-400 font-bold' : 'text-gray-400 font-medium hover:text-white' }} block px-3 py-1.5 text-xs rounded-md hover:bg-gray-800 transition">Permissions</a>
                        </div>
                    </div>
                    @endif
                @endif

                @if($isAdmin)
                    <p class="px-2 text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-2 mt-6">System</p>
                    <a href="{{ route('admin.settings.global-controls') }}" wire:navigate class="{{ request()->routeIs('admin.settings.global-controls') ? 'bg-blue-600/10 text-blue-500 font-bold' : 'text-gray-400 hover:bg-gray-800 hover:text-white font-medium' }} flex items-center px-3 py-2.5 rounded-lg transition-all text-sm group mb-2">
                        <svg class="{{ request()->routeIs('admin.settings.global-controls') ? 'text-blue-500' : 'text-gray-500 group-hover:text-gray-300' }} mr-3 flex-shrink-0 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Global Settings
                    </a>
                @endif
                
            </div>
        </div>

        <!-- Settings Footer -->
        <div class="p-4 bg-gray-900 border-t border-gray-800/50 flex-shrink-0 z-10 w-full">
            <button wire:click="logout" class="flex items-center justify-center w-full px-4 py-2.5 text-sm font-bold text-gray-400 bg-gray-800/50 hover:text-white hover:bg-red-600 rounded-lg transition-colors group">
                <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                Sign Out
            </button>
        </div>
    </nav>
</div>
