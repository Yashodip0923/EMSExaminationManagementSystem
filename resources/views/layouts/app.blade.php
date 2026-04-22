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

        <!-- Premium Scrollbar Styling -->
        <style>
            /* Stealth Scrollbar for Sidebar (Pure Dark Integration) */
            .scrollbar-thin::-webkit-scrollbar {
                width: 6px;
            }
            .scrollbar-thin::-webkit-scrollbar-track {
                background: #111827 !important; /* Matches bg-gray-900 exactly */
                border: none !important;
            }
            .scrollbar-thin::-webkit-scrollbar-thumb {
                background: #000000 !important; /* Pure black thumb */
                border: 1px solid #1f2937 !important; /* Subtle dark border for definition */
                border-radius: 0px !important;
            }
            .scrollbar-thin::-webkit-scrollbar-thumb:hover {
                background: #1f2937 !important;
            }

            /* Main Content Scrollbar (Refined Neutral) */
            ::-webkit-scrollbar {
                width: 10px;
            }
            ::-webkit-scrollbar-track {
                background: #f8fafc; /* slate-50 */
            }
            ::-webkit-scrollbar-thumb {
                background: #cbd5e1; /* slate-300 */
                border-radius: 0px;
                border: 3px solid #f8fafc; /* Content padding feel */
            }
            ::-webkit-scrollbar-thumb:hover {
                background: #94a3b8; /* slate-400 */
            }

            /* Firefox Support */
            .scrollbar-thin {
                scrollbar-width: thin;
                scrollbar-color: #000000 #111827;
            }
        </style>
    </head>
    <body class="font-sans antialiased text-gray-900 bg-gray-100 h-screen overflow-hidden" x-data="{ sidebarOpen: false }">
        <div class="flex h-screen overflow-hidden w-full">
            <!-- Left Sidebar Navigation -->
            <livewire:layout.navigation />

            <!-- Main Content Wrapper -->
            <div class="flex-1 flex flex-col overflow-y-auto w-full relative">
                
                <!-- Mobile Header (Visible only on small screens) -->
                <header class="bg-gray-900 border-b border-gray-800 sticky top-0 z-30 sm:hidden flex items-center justify-between px-4 h-14 shadow-lg">
                    <div class="flex items-center gap-3">
                        <button @click="sidebarOpen = true" class="text-gray-400 hover:text-blue-500 focus:outline-none">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                        <span class="font-bold tracking-tight text-white text-sm">{{ \App\Models\GlobalSetting::get('system_name', 'EMS Portal') }}</span>
                    </div>
                    <div class="h-8 w-8 bg-gray-800 rounded flex items-center justify-center text-white font-bold text-sm">
                        {{ substr(auth()->user()->first_name, 0, 1) }}
                    </div>
                </header>

                <!-- Page Heading (Top Header for contextual actions) -->
            @if (isset($header))
                <header class="bg-gray-900 border-b border-gray-800 sticky top-0 z-20 hidden sm:block shadow-lg">
                    <div class="max-w-full mx-auto px-6 h-16 flex items-center justify-between">
                        <div class="flex-1">
                            {{ $header }}
                        </div>
                        
                        <div class="flex items-center space-x-6 ml-4">
                        {{-- Removed Redundant User Profile from Top Header --}}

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
        
        <livewire:chatbot-widget />
        @stack('scripts')
    </body>
</html>
