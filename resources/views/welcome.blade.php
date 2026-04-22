<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Exam Management System') }} - Portal</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=nunito:400,600,700&display=swap" rel="stylesheet" />
    
    <!-- Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-gray-50 text-gray-900 font-sans min-h-screen flex flex-col">
    
    <!-- Navigation Bar -->
    <nav class="w-full bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <x-application-logo class="h-10 w-auto" />
            <div class="text-xl font-bold tracking-tight text-gray-900 hidden sm:block">{{ \App\Models\GlobalSetting::get('system_name', 'Exam Management System') }}</div>
        </div>
        
        <div class="flex items-center gap-4">
            @if (Route::has('login'))
                <livewire:welcome.navigation />
            @endif
        </div>
    </nav>

    <!-- Hero Section -->
    <main class="flex-1 flex items-center justify-center p-6">
        <div class="max-w-4xl w-full bg-white border border-gray-200 p-10 md:p-16 text-center shadow-sm">
            
            <div class="flex justify-center mb-8">
               <x-application-logo class="h-32 w-auto" />
            </div>

            <div class="inline-flex items-center gap-2 px-3 py-1 bg-blue-50 border border-blue-100 text-blue-700 text-sm font-semibold mb-6">
                <span class="flex h-2 w-2 bg-blue-500"></span>
                Centralized Academic Portal
            </div>

            <h1 class="text-4xl md:text-6xl font-extrabold text-gray-900 tracking-tight leading-tight mb-4">
                Manage Everything <br/>
                <span class="text-blue-600">Streamline Results</span>
            </h1>
            
            <p class="text-lg md:text-xl text-gray-600 max-w-2xl mx-auto leading-relaxed mb-10">
                The modern, secure, and unified ecosystem for students and administrators to manage enrollments, schedule exams, and process results efficiently.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                @auth
                    <a href="{{ url('/dashboard') }}" class="w-full sm:w-auto px-8 py-4 bg-blue-600 hover:bg-blue-700 text-white font-bold transition-colors text-center shadow-sm">
                        Go to Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}" class="w-full sm:w-auto px-8 py-4 bg-blue-600 hover:bg-blue-700 text-white font-bold transition-colors text-center shadow-sm">
                        Login
                    </a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="w-full sm:w-auto px-8 py-4 bg-white border-2 border-gray-200 hover:border-gray-300 text-gray-800 font-bold transition-colors text-center shadow-sm">
                            Register
                        </a>
                    @endif
                @endauth
            </div>
            
        </div>
    </main>

    <!-- Footer -->
    <footer class="text-center py-6 text-gray-500 text-sm border-t border-gray-200 bg-white">
        <p>&copy; {{ date('Y') }} {{ \App\Models\GlobalSetting::get('system_name', 'Exam Management System') }}. All rights reserved.</p>
    </footer>

</body>
</html>
