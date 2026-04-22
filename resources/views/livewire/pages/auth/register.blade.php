<?php

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Illuminate\Support\Str;

new #[Layout('layouts.guest')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public string $first_name = '';
    public string $middle_name = '';
    public string $last_name = '';
    public string $email = '';
    public string $mobile = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $role_id = '';

    public function mount()
    {
        $this->role_id = (string) \App\Models\GlobalSetting::get('default_role_id', '');
    }

    /**
     * Handle an incoming registration request.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'mobile' => ['required', 'string', 'digits:10', 'unique:users,mobile1'],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'id' => Str::ulid(),
            'first_name' => $this->first_name,
            'middle_name' => $this->middle_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'mobile1' => $this->mobile,
            'password' => Hash::make($this->password),
            'is_active' => true,
        ]);

        // Apply role based on settings
        $finalRoleId = $this->role_id ?: \App\Models\GlobalSetting::get('default_role_id');
        
        if ($finalRoleId) {
            $user->roles()->attach($finalRoleId, ['id' => (string) Str::ulid()]);
            
            // Assign default permissions from role directly to user as requested
            $role = \App\Models\Role::find($finalRoleId);
            if ($role) {
                $permissionIds = $role->permissions()->pluck('permissions.id')->toArray();
                foreach ($permissionIds as $permId) {
                    $user->directPermissions()->attach($permId, ['id' => (string) Str::ulid()]);
                }
            }
        }

        event(new Registered($user));

        Auth::login($user);

        $this->redirect(route('verification.notice', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-8 text-center">
        <h1 class="text-3xl font-black text-gray-900 uppercase tracking-tighter">
            Create <span class="text-blue-600">Account</span>
        </h1>
        <p class="text-gray-400 text-xs font-bold uppercase tracking-widest mt-2">Join the academic excellence portal</p>
    </div>

    <form wire:submit="register" class="space-y-6">
        @if(\App\Models\GlobalSetting::get('show_role_selection', false))
            <div class="mb-6">
                <x-input-label for="role_id" :value="__('Register As')" />
                <div class="grid grid-cols-2 gap-4 mt-1">
                    @foreach(\App\Models\Role::where('is_active', true)->where('name', '!=', 'Admin')->get() as $role)
                        <label class="cursor-pointer">
                            <input type="radio" wire:model="role_id" value="{{ $role->id }}" class="hidden peer">
                            <div class="p-4 border-2 border-gray-100 text-center peer-checked:border-blue-600 peer-checked:bg-blue-50 transition hover:bg-gray-50">
                                <p class="text-[10px] font-black uppercase tracking-widest">{{ $role->name }}</p>
                            </div>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('role_id')" class="mt-2" />
            </div>
        @endif

        <!-- Name Section -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- First Name -->
            <div>
                <x-input-label for="first_name" :value="__('First Name')" />
                <x-text-input wire:model="first_name" id="first_name" class="block mt-1 w-full" type="text" name="first_name" required autofocus autocomplete="given-name" />
                <x-input-error :messages="$errors->get('first_name')" class="mt-2" />
            </div>

            <!-- Middle Name -->
            <div>
                <x-input-label for="middle_name" :value="__('Middle Name')" />
                <x-text-input wire:model="middle_name" id="middle_name" class="block mt-1 w-full" type="text" name="middle_name" autocomplete="additional-name" />
                <x-input-error :messages="$errors->get('middle_name')" class="mt-2" />
            </div>

            <!-- Last Name -->
            <div>
                <x-input-label for="last_name" :value="__('Last Name')" />
                <x-text-input wire:model="last_name" id="last_name" class="block mt-1 w-full" type="text" name="last_name" required autocomplete="family-name" />
                <x-input-error :messages="$errors->get('last_name')" class="mt-2" />
            </div>
        </div>

        <!-- Contact Section -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
            <!-- Email Address -->
            <div>
                <x-input-label for="email" :value="__('Email')" />
                <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" required autocomplete="username" />
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            <!-- Mobile Number -->
            <div>
                <x-input-label for="mobile" :value="__('Mobile Number')" />
                <x-text-input wire:model="mobile" id="mobile" class="block mt-1 w-full" type="text" name="mobile" required placeholder="10 Digit Number" />
                <x-input-error :messages="$errors->get('mobile')" class="mt-2" />
            </div>
        </div>

        <!-- Password -->
        <div class="mt-4">
            <x-input-label for="password" :value="__('Password')" />

            <x-text-input wire:model="password" id="password" class="block mt-1 w-full"
                            type="password"
                            name="password"
                            required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Confirm Password -->
        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />

            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full"
                            type="password"
                            name="password_confirmation" required autocomplete="new-password" />

            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <a class="underline text-sm text-gray-600 hover:text-gray-900  focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500" href="{{ route('login') }}" wire:navigate>
                {{ __('Already registered?') }}
            </a>

            <x-primary-button class="ms-4">
                {{ __('Register') }}
            </x-primary-button>
        </div>
    </form>
</div>
