<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\WithFileUploads;

new class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    use WithFileUploads;

    public $photo;

    public function updateProfilePhoto()
    {
        $this->validate([
            'photo' => ['nullable', 'image', 'max:1024'],
        ]);

        $user = Auth::user();

        if ($this->photo) {
            if ($user->photo_path) {
                Storage::disk('public')->delete($user->photo_path);
            }

            $user->update([
                'photo_path' => $this->photo->store('profile-photos', 'public'),
            ]);
        }

        $this->dispatch('profile-updated');
        $this->photo = null;
    }

    public function deleteProfilePhoto()
    {
        $user = Auth::user();

        if ($user->photo_path) {
            Storage::disk('public')->delete($user->photo_path);
            $user->update(['photo_path' => null]);
        }

        $this->dispatch('profile-updated');
    }
}; ?>

<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 font-bold tracking-tight">
            {{ __('Profile Photo') }}
        </h2>
        <p class="mt-1 text-sm text-gray-600">
            {{ __('Update your account profile photo to help others recognize you.') }}
        </p>
    </header>

    <div class="mt-6 flex items-center gap-6">
        <div class="relative">
            @if (auth()->user()->photo_path)
                <img src="{{ asset('storage/' . auth()->user()->photo_path) }}" alt="{{ auth()->user()->first_name }}" class="h-24 w-24 object-cover border-2 border-white shadow-sm">
            @else
                <div class="h-24 w-24 bg-indigo-600 flex items-center justify-center text-white text-3xl font-black shadow-sm">
                    {{ substr(auth()->user()->first_name, 0, 1) }}
                </div>
            @endif
        </div>

        <div class="space-y-3">
            <div class="flex items-center gap-3">
                <input type="file" wire:model="photo" class="hidden" id="photo-input">
                <x-secondary-button x-on:click.prevent="$('#photo-input').click()">
                    {{ __('Select New Photo') }}
                </x-secondary-button>

                @if (auth()->user()->photo_path)
                    <x-secondary-button wire:click="deleteProfilePhoto" class="text-red-600 border-red-200">
                        {{ __('Remove Photo') }}
                    </x-secondary-button>
                @endif
            </div>

            @if ($photo)
                <div class="flex items-center gap-2">
                    <x-primary-button wire:click="updateProfilePhoto" class="bg-green-600 hover:bg-green-700">
                        {{ __('Save New Photo') }}
                    </x-primary-button>
                    <span class="text-xs text-gray-500 font-medium italic">Click save to apply changes</span>
                </div>
            @endif

            <x-input-error :messages="$errors->get('photo')" class="mt-2" />
        </div>
    </div>
</section>
