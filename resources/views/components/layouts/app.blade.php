<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=nunito:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-gray-900 bg-gray-100 h-screen overflow-hidden" x-data="{ sidebarOpen: false }">
        <div class="flex h-screen overflow-hidden w-full">
            <!-- Left Sidebar Navigation -->
            <livewire:layout.navigation />

            <!-- Main Content Wrapper -->
            <div class="flex-1 flex flex-col overflow-y-auto w-full relative">
                
                <!-- Mobile Header (Visible only on small screens) -->
                <header class="bg-white shadow sticky top-0 z-20 sm:hidden flex items-center justify-between p-4">
                    <div class="flex items-center gap-3">
                        <button @click="sidebarOpen = true" class="text-gray-600 hover:text-blue-600 focus:outline-none">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        <span class="font-bold tracking-tight text-gray-900">EMS Portal</span>
                    </div>
                </header>

                <!-- Page Heading (Top Header for contextual actions) -->
            @if (isset($header))
                <header class="bg-white shadow sticky top-0 z-10 hidden sm:block">
                    <div class="max-w-full mx-auto py-4 px-4 sm:px-6 lg:px-8 flex items-center justify-between">
                        <div>
                            {{ $header }}
                        </div>
                        
                        <div class="flex items-center space-x-4">
                            <!-- Auth User Menu Top Right -->
                            <div class="font-medium text-sm text-gray-500">
                                Welcome, <span class="text-gray-900 font-bold" x-data="{{ json_encode(['name' => auth()->user()->first_name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></span>
                            </div>
                        </div>
                    </div>
                </header>
            @endif

            <!-- Main Page Content -->
            <main class="flex-1">
                {{ $slot }}
            </main>
        </div>
    </div>
    </body>
</html>
