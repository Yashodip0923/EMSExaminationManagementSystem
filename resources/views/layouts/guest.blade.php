<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Exam Management System') }} - Login</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=nunito:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased bg-slate-50 flex items-center justify-center min-h-screen p-6">
        
        <div class="w-full max-w-xl bg-white border border-gray-200 shadow-2xl overflow-hidden p-8 md:p-12">
            <div class="flex justify-center mb-8">
                <a href="/" wire:navigate class="flex items-center gap-3 group">
                    <x-application-logo class="h-28 w-auto" />
                </a>
            </div>
            
            <div class="text-center mb-8">
                <h2 class="text-2xl font-bold text-gray-900 tracking-tight">{{ \App\Models\GlobalSetting::get('system_name', 'Portal') }}</h2>
                <p class="text-gray-500 text-sm mt-2 font-medium">Sign in to your centralized exam management portal</p>
            </div>

            {{ $slot }}
        </div>

    </body>
</html>
