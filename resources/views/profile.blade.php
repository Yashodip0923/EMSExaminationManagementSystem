<x-app-layout>
    <div class="min-h-screen bg-gray-100">
        {{-- ══ PAGE HEADER ══ --}}
        <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
            <div class="flex items-center gap-3">
                <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                    <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                </div>
                <div>
                    <p class="text-white font-bold text-sm leading-none">Profile Settings</p>
                </div>
            </div>
        </header>

        <main class="p-5 max-w-7xl mx-auto space-y-5">
            {{-- Profile Photo --}}
            <div class="p-6 bg-white shadow-sm border border-gray-200 rounded-xl">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-photo-form />
                </div>
            </div>

            {{-- Profile Info --}}
            <div class="p-6 bg-white shadow-sm border border-gray-200 rounded-xl">
                <div class="max-w-xl">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            {{-- Security / Password --}}
            <div class="p-6 bg-white shadow-sm border border-gray-200 rounded-xl">
                <div class="max-w-xl">
                    <livewire:profile.update-password-form />
                </div>
            </div>

            {{-- Browser Sessions --}}
            <div class="p-6 bg-white shadow-sm border border-gray-200 rounded-xl">
                <div class="max-w-xl">
                    <livewire:profile.logout-other-browser-sessions-form />
                </div>
            </div>

            {{-- Recent Activity --}}
            <div class="p-6 bg-white shadow-sm border border-gray-200 rounded-xl">
                <div class="max-w-xl">
                    <livewire:profile.recent-activity-log />
                </div>
            </div>

            {{-- Danger Zone --}}
            <div class="p-6 bg-red-50 shadow-sm border border-red-200 rounded-xl">
                <div class="max-w-xl">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </main>
    </div>
</x-app-layout>
