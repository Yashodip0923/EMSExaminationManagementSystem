<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithFileUploads;

new #[Layout('layouts.app')] class extends Component {
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    use WithFileUploads;

    public $first_name;
    public $middle_name;
    public $last_name;
    public $mother_name;
    public $email;
    public $mobile1;
    public $mobile2;
    public $gender;
    public $date_of_birth;
    public $photo;
    public $signature;

    public function mount()
    {
        $user = Auth::user();
        $this->first_name = $user->first_name;
        $this->middle_name = $user->middle_name;
        $this->last_name = $user->last_name;
        $this->mother_name = $user->mother_name;
        $this->email = $user->email;
        $this->mobile1 = $user->mobile1;
        $this->mobile2 = $user->mobile2;
        $this->gender = $user->gender;
        $this->date_of_birth = $user->date_of_birth;
    }

    public function save()
    {
        $user = Auth::user();

        $validated = $this->validate([
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'mother_name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,' . $user->id,
            'mobile1' => 'required|digits:10',
            'mobile2' => 'nullable|digits:10',
            'gender' => 'required|in:Male,Female,Other',
            'date_of_birth' => 'required|date',
            'photo' => 'nullable|image|max:1024',
            'signature' => 'nullable|image|max:512',
        ]);

        $updateData = [
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'last_name' => $this->last_name,
            'mother_name' => $this->mother_name,
            'email' => $this->email,
            'mobile1' => $this->mobile1,
            'mobile2' => $this->mobile2,
            'gender' => $this->gender,
            'date_of_birth' => $this->date_of_birth,
        ];

        if ($this->photo) {
            $updateData['photo_path'] = $this->photo->store('photos', 'public');
        }

        if ($this->signature) {
            $updateData['signature_path'] = $this->signature->store('signatures', 'public');
        }

        $user->update($updateData);

        session()->flash('message', 'Personal details updated successfully!');
        $this->dispatch('profile-updated');
    }
}; ?>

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
                <p class="text-white font-bold text-sm leading-none">Personal Details</p>
            </div>
        </div>
    </header>

    <main class="p-5 max-w-5xl mx-auto space-y-5">
        @if (session()->has('message'))
            <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-xl flex items-center justify-between shadow-sm mb-5">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    {{ session('message') }}
                </div>
                <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
            </div>
        @endif

        <div class="bg-white border text-gray-800 border-gray-200 rounded-xl p-6 shadow-sm flex flex-col justify-between">
            <form wire:submit="save" class="space-y-6">

                {{-- Identity Section --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <x-input-label value="First Name" />
                        <x-text-input wire:model="first_name" class="w-full mt-1 border border-gray-200 shadow-sm" />
                        <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label value="Middle Name" />
                        <x-text-input wire:model="middle_name" class="w-full mt-1 border border-gray-200 shadow-sm" />
                        <x-input-error :messages="$errors->get('middle_name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label value="Last Name" />
                        <x-text-input wire:model="last_name" class="w-full mt-1 border border-gray-200 shadow-sm" />
                        <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-6 border-t border-gray-100">
                    <div>
                        <x-input-label value="Mother's Name" />
                        <x-text-input wire:model="mother_name" class="w-full mt-1 border border-gray-200 shadow-sm" />
                        <x-input-error :messages="$errors->get('mother_name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label value="Email Address" />
                        <x-text-input wire:model="email" type="email" class="w-full mt-1 border border-gray-200 shadow-sm bg-gray-50" readonly />
                        <x-input-error :messages="$errors->get('email')" class="mt-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-6 border-t border-gray-100">
                    <div>
                        <x-input-label value="Primary Mobile" />
                        <x-text-input wire:model="mobile1" class="w-full mt-1 border border-gray-200 shadow-sm" />
                        <x-input-error :messages="$errors->get('mobile1')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label value="Secondary Mobile" />
                        <x-text-input wire:model="mobile2" class="w-full mt-1 border border-gray-200 shadow-sm" />
                        <x-input-error :messages="$errors->get('mobile2')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label value="Gender" />
                        <select wire:model="gender" class="w-full mt-1 border border-gray-200 rounded-lg focus:border-blue-500 focus:ring-blue-500 shadow-sm">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                        <x-input-error :messages="$errors->get('gender')" class="mt-2" />
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-6 border-t border-gray-100">
                    <div>
                        <x-input-label value="Date of Birth" />
                        <x-text-input wire:model="date_of_birth" type="date" class="w-full mt-1 border border-gray-200 shadow-sm" />
                        <x-input-error :messages="$errors->get('date_of_birth')" class="mt-2" />
                    </div>
                    <div class="md:col-span-2 flex flex-col md:flex-row gap-6">
                        <div class="flex-1">
                            <x-input-label value="Passport Photo" />
                            <input type="file" wire:model="photo" class="mt-2 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
                            <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                        </div>
                        <div class="flex-1">
                            <x-input-label value="Digital Signature" />
                            <input type="file" wire:model="signature" class="mt-2 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" />
                            <x-input-error :messages="$errors->get('signature')" class="mt-2" />
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-4 pt-6 border-t border-gray-100">
                    <button type="submit" class="bg-gray-900 hover:bg-gray-800 text-white font-bold py-2.5 px-6 rounded-lg shadow-md transition-all">
                        Update Details
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>
