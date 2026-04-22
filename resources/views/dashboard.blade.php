<x-app-layout>
    <div class="min-h-screen bg-gray-100">
        {{-- ══ PAGE HEADER ══ --}}
        <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                    <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                </div>
                <div>
                    <p class="text-white font-bold text-sm leading-none">Dashboard</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider hidden md:block">{{ now()->format('d M Y, h:i A') }}</span>
            </div>
        </header>

        <main class="p-5 max-w-7xl mx-auto space-y-5">
            
            <!-- Welcome Banner -->
            <div class="bg-blue-600 rounded-xl shadow-md overflow-hidden relative">
                <div class="absolute top-0 right-0 w-64 h-64 bg-white opacity-10 rounded-full -mr-20 -mt-20 transform scale-150"></div>
                <div class="p-8 text-white flex flex-col md:flex-row items-center justify-between relative z-10">
                    <div>
                        <h2 class="text-2xl md:text-3xl font-bold tracking-tight mb-2">Welcome Back, {{ auth()->user()->first_name }}! 👋</h2>
                        <p class="text-blue-100 font-medium text-sm md:text-base">You are currently logged in to the Centralized Exam Management System.</p>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                 
                 @if(auth()->user()->hasPermissionTo('system.manage-master-data') || auth()->user()->hasPermissionTo('academic.manage-courses'))
                 <div class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md hover:border-blue-300 transition-all flex flex-col h-full">
                    <div class="p-6 flex-grow">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center mb-5 shadow-sm border border-blue-100">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Master Data</h3>
                        <p class="text-gray-500 text-sm mb-6">Manage academic years, courses, grading rules, and structural prerequisites.</p>
                    </div>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 mt-auto rounded-b-xl">
                        <a href="{{ route('admin.master-data.academic-years') }}" class="inline-flex items-center text-sm font-bold text-blue-600 hover:text-blue-800 transition-colors">
                            Configure System <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    </div>
                </div>
                @endif
                
                @if(auth()->user()->hasPermissionTo('exam.manage-exam-events'))
                 <div class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md hover:border-blue-300 transition-all flex flex-col h-full">
                    <div class="p-6 flex-grow">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center mb-5 shadow-sm border border-blue-100">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Exams & Registration</h3>
                        <p class="text-gray-500 text-sm mb-6">Approve student form entries, generate hall tickets, and manage exam schedules.</p>
                    </div>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 mt-auto rounded-b-xl">
                        <a href="{{ route('admin.exams.events') }}" class="inline-flex items-center text-sm font-bold text-blue-600 hover:text-blue-800 transition-colors">
                            Manage Schedules <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    </div>
                </div>
                @endif
                
                @if(auth()->user()->hasPermissionTo('marks.enter') || auth()->user()->hasPermissionTo('staff.manage-marks-sessions'))
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md hover:border-blue-300 transition-all flex flex-col h-full">
                    <div class="p-6 flex-grow">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center mb-5 shadow-sm border border-blue-100">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Faculty Portal</h3>
                        <p class="text-gray-500 text-sm mb-6">Process internal and external marks entry safely through authenticated sessions.</p>
                    </div>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 mt-auto rounded-b-xl">
                        <a href="{{ route('admin.staff.marks-entry-sessions') }}" class="inline-flex items-center text-sm font-bold text-blue-600 hover:text-blue-800 transition-colors">
                            Enter Marks <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    </div>
                </div>
                @endif
                
                @if(auth()->user()->hasPermissionTo('enrollment.view-own'))
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md hover:border-blue-300 transition-all flex flex-col h-full">
                    <div class="p-6 flex-grow">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center mb-5 shadow-sm border border-blue-100">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222"></path></svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Student Center</h3>
                        <p class="text-gray-500 text-sm mb-6">Manage your educational history, apply for current exams, and review results.</p>
                    </div>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 mt-auto rounded-b-xl">
                        <a href="{{ route('student.educations') }}" class="inline-flex items-center text-sm font-bold text-blue-600 hover:text-blue-800 transition-colors">
                            Update Details <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    </div>
                </div>
                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md hover:border-blue-300 transition-all flex flex-col h-full">
                    <div class="p-6 flex-grow">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center mb-5 shadow-sm border border-blue-100">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Exams & Courses</h3>
                        <p class="text-gray-500 text-sm mb-6">Select your courses for the active semester and generate exam forms automatically.</p>
                    </div>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 mt-auto rounded-b-xl">
                        <a href="{{ route('student.course-selection') }}" class="inline-flex items-center text-sm font-bold text-blue-600 hover:text-blue-800 transition-colors">
                            Start Selection <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    </div>
                </div>
                
                <div class="bg-white border border-gray-200 rounded-xl shadow-sm hover:shadow-md hover:border-blue-300 transition-all flex flex-col h-full">
                    <div class="p-6 flex-grow">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-lg flex items-center justify-center mb-5 shadow-sm border border-blue-100">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                        </div>
                        <h3 class="text-lg font-bold text-gray-900 mb-2">Fees & Receipts</h3>
                        <p class="text-gray-500 text-sm mb-6">Download fee challans, upload payment receipts, and verify your account status.</p>
                    </div>
                    <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 mt-auto rounded-b-xl">
                        <a href="{{ route('student.fees-receipts') }}" class="inline-flex items-center text-sm font-bold text-blue-600 hover:text-blue-800 transition-colors">
                            Manage Dues <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </a>
                    </div>
                </div>
                @endif
            </div>
            
        </main>
    </div>
</x-app-layout>
