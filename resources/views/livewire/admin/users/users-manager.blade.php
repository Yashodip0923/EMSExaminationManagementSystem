<?php

use App\Models\User;
use App\Models\Role;
use App\Models\Permission;
use App\Models\PermissionCategory;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate() {}

    use WithPagination;

    public $search = '';
    public $isOpen = false;
    public $confirmingDeletion = false;
    public $confirmingForceDeletion = false;
    public $showTrash = false;

    public $user_id;
    public $first_name;
    public $middle_name;
    public $last_name;
    public $email;
    public $password;
    public $mobile1;
    public $gender;
    public $date_of_birth;
    public $default_role_id = '';
    public $selectedRoles = [];
    public $selectedPermissions = []; // Direct permissions (Global)
    public $localized_permissions = []; // Overrides per role {role_id: [perm_names]}
    public $is_active = true;
    public $activeTab = 'details'; // details, permissions

    public function mount()
    {
        if (!auth()->user()->hasPermissionTo('manage-users')) abort(403);
    }

    protected function rules()
    {
        $rules = [
            'first_name'      => 'required|string|max:100',
            'middle_name'     => 'nullable|string|max:100',
            'last_name'       => 'required|string|max:100',
            'email'           => ['required','email','max:255', Rule::unique('users')->ignore($this->user_id)],
            'mobile1'         => 'nullable|string|max:20',
            'gender'          => 'nullable|in:Male,Female,Other',
            'date_of_birth'   => 'nullable|date',
            'default_role_id' => ['required', 'exists:roles,id', Rule::in($this->selectedRoles)],
            'is_active'       => 'boolean',
        ];
        $rules['password'] = $this->user_id ? 'nullable|min:8' : 'required|min:8';
        return $rules;
    }

    public function updatedSearch() { $this->resetPage(); }

    public function create()
    {
        $this->resetForm();
        $this->isOpen = true;
        $this->dispatch('open-modal', 'user-modal');
    }

    public function edit($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        $this->user_id       = $id;
        $this->first_name    = $user->first_name;
        $this->middle_name   = $user->middle_name;
        $this->last_name     = $user->last_name;
        $this->email         = $user->email;
        $this->mobile1       = $user->mobile1;
        $this->gender        = $user->gender;
        $this->date_of_birth = $user->date_of_birth ? $user->date_of_birth->format('Y-m-d') : null;
        $this->default_role_id = $user->default_role_id;
        $this->selectedRoles = $user->roles->pluck('id')->toArray();
        $this->selectedPermissions = $user->directPermissions->pluck('id')->toArray();
        $this->localized_permissions = $user->localized_permissions ?? [];
        $this->is_active     = $user->is_active;
        $this->password      = '';
        $this->activeTab     = 'details';
        $this->isOpen        = true;
        $this->dispatch('open-modal', 'user-modal');
    }

    public function store()
    {
        $this->validate();
        $data = [
            'first_name'      => $this->first_name,
            'middle_name'     => $this->middle_name,
            'last_name'       => $this->last_name,
            'email'           => $this->email,
            'mobile1'         => $this->mobile1,
            'gender'          => $this->gender,
            'date_of_birth'   => $this->date_of_birth ?: null,
            'default_role_id' => $this->default_role_id,
            'is_active'       => $this->is_active,
            'localized_permissions' => $this->localized_permissions,
        ];
        if (!empty($this->password)) $data['password'] = Hash::make($this->password);
        $user = User::updateOrCreate(['id' => $this->user_id], $data);
        $user->roles()->sync($this->selectedRoles);
        $user->directPermissions()->sync($this->selectedPermissions);
        
        if ($user->id === auth()->id()) {
            $user->load('roles.permissions', 'directPermissions');
            session(['active_role_id' => $user->default_role_id]);
        }

        session()->flash('message', $this->user_id ? 'User updated successfully.' : 'New user created successfully.');
        $this->closeModal();
    }

    public function turnAllOn($roleId)
    {
        $role = Role::with('permissions')->find($roleId);
        if ($role) {
            $this->localized_permissions[$roleId] = $role->permissions->pluck('name')->toArray();
        }
    }

    public function toggleDefault($roleId)
    {
        if (isset($this->localized_permissions[$roleId])) {
            unset($this->localized_permissions[$roleId]);
        } else {
            $this->localized_permissions[$roleId] = Role::find($roleId)->permissions->pluck('name')->toArray();
        }
    }

    public function confirmDelete($id)
    {
        $this->user_id = $id;
        $this->confirmingDeletion = true;
        $this->dispatch('open-modal', 'confirm-deletion');
    }

    public function delete()
    {
        $user = User::findOrFail($this->user_id);
        if ($user->id === auth()->id()) {
            session()->flash('error', 'You cannot delete your own account.');
            $this->closeModal();
            return;
        }
        $user->delete();
        session()->flash('message', 'User moved to trash successfully.');
        $this->closeModal();
    }

    public function restore($id)
    {
        User::withTrashed()->findOrFail($id)->restore();
        session()->flash('message', 'User restored successfully.');
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->confirmingDeletion = false;
        $this->confirmingForceDeletion = false;
        $this->resetForm();
        $this->dispatch('close-modal', 'user-modal');
        $this->dispatch('close-modal', 'confirm-deletion');
    }

    private function resetForm()
    {
        $this->reset(['user_id','first_name','middle_name','last_name','email','password','mobile1','gender','date_of_birth','default_role_id','selectedRoles','selectedPermissions','localized_permissions','is_active','activeTab']);
    }

    public function with(): array
    {
        $query = User::with(['roles', 'defaultRole']);
        if ($this->showTrash) $query->onlyTrashed();
        return [
            'users' => $query->where(fn($q) =>
                    $q->where('first_name','ilike','%'.$this->search.'%')
                      ->orWhere('last_name','ilike','%'.$this->search.'%')
                      ->orWhere('email','ilike','%'.$this->search.'%')
                )->orderBy('first_name')->paginate(10),
            'all_roles' => Role::where('is_active', true)->with('permissions')->orderBy('name')->get(),
            'permissionCategories' => PermissionCategory::with(['permissions' => fn($q) => $q->where('is_active', true)])->get()
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100 pb-10">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Manage Users</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">View, Add, and Manage System Users</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="$toggle('showTrash')"
                    class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-bold transition-all
                           {{ $showTrash ? 'bg-blue-600 text-white' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                </svg>
                {{ $showTrash ? 'Show Active Users' : 'View Trash' }}
            </button>
            @if(!$showTrash)
            <button wire:click="create"
                    class="flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                Add New User
            </button>
            @endif
        </div>
    </header>

    <main class="p-5 space-y-4">

        {{-- Flash Messages --}}
        @if(session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4 font-black">✕</button>
        </div>
        @endif
        @if(session()->has('error'))
        <div class="bg-red-50 border border-red-200 text-red-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor font-bold"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                {{ session('error') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-red-400 hover:text-red-700 ml-4 font-black">✕</button>
        </div>
        @endif

        {{-- Users Table Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="p-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
                <div class="relative w-full max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/>
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text"
                           placeholder="Search users..."
                           class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm bg-white focus:ring-2 focus:ring-blue-100 focus:border-blue-400 outline-none transition-all shadow-inner">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-black text-gray-500 uppercase tracking-widest">Name</th>
                            <th class="px-6 py-4 text-left text-xs font-black text-gray-500 uppercase tracking-widest">Email & Contact</th>
                            <th class="px-6 py-4 text-left text-xs font-black text-gray-500 uppercase tracking-widest">Role</th>
                            <th class="px-6 py-4 text-center text-xs font-black text-gray-500 uppercase tracking-widest">Status</th>
                            <th class="px-6 py-4 text-right text-xs font-black text-gray-500 uppercase tracking-widest">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50 bg-white">
                        @forelse($users as $user)
                        <tr class="hover:bg-gray-50 transition group">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="h-8 w-8 bg-blue-600 rounded-lg flex items-center justify-center text-white text-sm font-bold">
                                        {{ strtoupper(substr($user->first_name, 0, 1)) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-gray-900 leading-tight">{{ $user->full_name }}</p>
                                        <p class="text-[10px] text-gray-400 font-bold mt-1 uppercase">{{ $user->gender ?? 'N/A' }} · {{ $user->date_of_birth ? $user->date_of_birth->format('d M Y') : 'N/A' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-sm text-gray-700 font-bold">{{ $user->email }}</p>
                                <p class="text-xs text-gray-400 mt-1 font-bold">{{ $user->mobile1 ?? 'No Phone' }}</p>
                            </td>
                            <td class="px-6 py-4 text-sm font-bold text-blue-600">
                                <span class="bg-blue-50 px-2 py-1 rounded text-xs">{{ $user->defaultRole->name ?? 'N/A' }}</span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase
                                      {{ $user->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                @if($showTrash)
                                <button wire:click="restore('{{ $user->id }}')" class="px-3 py-1 bg-green-50 text-green-700 hover:bg-green-600 hover:text-white rounded text-xs font-bold transition-all border border-green-200">Restore</button>
                                @else
                                <button wire:click="edit('{{ $user->id }}')" class="px-3 py-1 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white rounded text-xs font-bold transition-all border border-blue-200">Edit</button>
                                <button wire:click="confirmDelete('{{ $user->id }}')" class="px-3 py-1 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white rounded text-xs font-bold transition-all border border-red-200">Delete</button>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-20 text-center text-gray-400 italic">No users found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-4 border-t border-gray-100">{{ $users->links() }}</div>
        </div>
    </main>

    {{-- ══ CREATE / EDIT USER MODAL ══ --}}
    <x-modal name="user-modal" :show="$isOpen" focusable maxWidth="4xl">
        <form wire:submit="store" class="p-7">
            {{-- Header --}}
            <div class="flex items-center gap-3 mb-6 pb-5 border-b border-gray-100">
                <div class="h-10 w-10 bg-blue-600 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $user_id ? 'Edit User' : 'Add New User' }}</h2>
                    <p class="text-xs text-gray-500">Fill in the details below to manage this account.</p>
                </div>
            </div>

            @if($user_id)
            <div class="flex items-center gap-1 mb-6 bg-gray-50 p-1 rounded-xl w-fit border border-gray-100">
                <button type="button" wire:click="$set('activeTab', 'details')" 
                        class="px-4 py-2 text-xs font-bold rounded-lg transition-all {{ $activeTab === 'details' ? 'bg-white text-blue-600 shadow-sm' : 'text-gray-500 hover:text-gray-900' }}">
                    General Details
                </button>
                <button type="button" wire:click="$set('activeTab', 'permissions')" 
                        class="px-4 py-2 text-xs font-bold rounded-lg transition-all {{ $activeTab === 'permissions' ? 'bg-white text-blue-600 shadow-sm' : 'text-gray-500 hover:text-gray-900' }}">
                    Custom Permissions
                </button>
            </div>
            @endif

            <div x-show="$wire.activeTab === 'details'" class="space-y-6">
                {{-- Names --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-1">First Name</label>
                        <x-text-input wire:model="first_name" class="w-full text-sm font-bold" required/>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-1">Middle Name</label>
                        <x-text-input wire:model="middle_name" class="w-full text-sm font-bold"/>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-1">Last Name</label>
                        <x-text-input wire:model="last_name" class="w-full text-sm font-bold" required/>
                    </div>
                </div>

                {{-- Contacts --}}
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-1">Email Address</label>
                        <x-text-input wire:model="email" type="email" class="w-full text-sm font-bold" required/>
                    </div>
                    <div>
                        <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-1">Mobile Number</label>
                        <x-text-input wire:model="mobile1" class="w-full text-sm font-bold"/>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-black text-gray-500 uppercase tracking-widest mb-1">Password {{ $user_id ? '(Leave blank to keep current)' : '' }}</label>
                    <x-text-input wire:model="password" type="password" class="w-full text-sm font-bold"/>
                </div>

                {{-- Roles Section --}}
                <div class="bg-gray-50 rounded-xl p-5 border border-gray-100">
                    <h4 class="text-xs font-black text-gray-400 uppercase tracking-widest mb-4">Role Configuration</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-2">Assign Roles</label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach($all_roles as $role)
                                <label class="flex items-center gap-2 p-2 bg-white rounded-lg border border-gray-100 cursor-pointer hover:border-blue-200 transition-all">
                                    <input type="checkbox" wire:model.live="selectedRoles" value="{{ $role->id }}" class="rounded text-blue-600">
                                    <span class="text-xs font-bold text-gray-700">{{ $role->name }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Main System Role (Default)</label>
                                <select wire:model="default_role_id" class="w-full border-gray-200 rounded-lg text-sm font-bold focus:ring-blue-500 focus:border-blue-500 {{ count($selectedRoles) === 0 ? 'bg-gray-100' : '' }}" required {{ count($selectedRoles) === 0 ? 'disabled' : '' }}>
                                    <option value="">-- Select Role --</option>
                                    @foreach($all_roles as $role)
                                        @if(in_array($role->id, $selectedRoles))
                                        <option value="{{ $role->id }}">{{ $role->name }}</option>
                                        @endif
                                    @endforeach
                                </select>
                            </div>
                            <label class="flex items-center gap-3 cursor-pointer group">
                                <input type="checkbox" wire:model="is_active" class="h-5 w-5 rounded text-blue-600 border-gray-300">
                                <span class="text-xs font-bold text-gray-700 uppercase">Account is Active</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Permissions Section --}}
            <div x-show="$wire.activeTab === 'permissions'" class="space-y-8">
                <div class="bg-blue-50 p-4 rounded-xl border border-blue-100 flex gap-3">
                    <svg class="h-5 w-5 text-blue-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div>
                        <p class="text-sm font-bold text-blue-900 leading-none">Permission Overrides</p>
                        <p class="text-xs text-blue-700 mt-1 leading-relaxed">Untick "Use Default" to manually choose which permissions a user should have for each role.</p>
                    </div>
                </div>

                @if(count($selectedRoles) === 0)
                    <div class="py-12 text-center bg-gray-50 rounded-xl border-2 border-dashed border-gray-200 text-gray-400 font-bold uppercase tracking-widest text-xs">
                        Assign roles in the "Details" tab first.
                    </div>
                @endif

                @foreach($all_roles as $role)
                    @if(in_array($role->id, $selectedRoles))
                    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden shadow-sm">
                        <div class="px-6 py-4 bg-gray-50 border-b border-gray-100 flex items-center justify-between">
                            <div>
                                <h4 class="text-sm font-bold text-gray-900">{{ $role->name }} Role</h4>
                                @php
                                    $isCustom = isset($localized_permissions[$role->id]);
                                    $count = $isCustom ? count($localized_permissions[$role->id]) : $role->permissions->count();
                                @endphp
                                <p class="text-[10px] text-gray-400 font-bold mt-1 uppercase">{{ $count }} Permissions Active</p>
                            </div>
                            <div class="flex items-center gap-3">
                                @if($isCustom)
                                    <button type="button" wire:click="turnAllOn('{{ $role->id }}')" class="text-[10px] font-black text-blue-600 uppercase hover:text-blue-800 underline decoration-2 underline-offset-4">Turn All On</button>
                                @endif
                                <label class="flex items-center gap-2 bg-white px-3 py-1.5 rounded-lg border border-gray-200 cursor-pointer shadow-sm">
                                    <span class="text-[10px] font-black text-gray-500 uppercase">Use Default</span>
                                    <input type="checkbox" wire:click="toggleDefault('{{ $role->id }}')" {{ !$isCustom ? 'checked' : '' }} class="h-4 w-4 rounded text-blue-600 border-gray-300">
                                </label>
                            </div>
                        </div>
                        <div class="p-6 grid grid-cols-2 md:grid-cols-3 gap-4">
                            @foreach($role->permissions as $p)
                            <label class="flex items-start gap-2 group {{ $isCustom ? 'cursor-pointer' : 'opacity-40 grayscale pointer-events-none' }}">
                                <input type="checkbox" 
                                       wire:model="localized_permissions.{{ $role->id }}" 
                                       value="{{ $p->name }}"
                                       class="h-4 w-4 rounded text-blue-600 border-gray-300 mt-0.5">
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold text-gray-800 line-clamp-1 group-hover:text-blue-600">{{ $p->view_name ?: $p->name }}</p>
                                    <p class="text-[9px] text-gray-400 font-bold truncate">{{ $p->name }}</p>
                                </div>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    @endif
                @endforeach

                {{-- Direct Permissions --}}
                <div class="bg-gray-900 rounded-2xl p-6 text-white shadow-lg">
                    <h4 class="text-xs font-black uppercase tracking-widest text-gray-400 mb-6 border-b border-gray-800 pb-4">Global Overrides (Always Active)</h4>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        @foreach($permissionCategories as $category)
                        <div>
                            <p class="text-[10px] font-black text-blue-400 uppercase mb-3">{{ $category->view_name ?: $category->name }}</p>
                            <div class="space-y-1">
                                @foreach($category->permissions as $perm)
                                <label class="flex items-center gap-3 p-2 hover:bg-gray-800 rounded transition-colors cursor-pointer group">
                                    <input type="checkbox" wire:model="selectedPermissions" value="{{ $perm->id }}" class="h-4 w-4 rounded text-blue-500 bg-gray-950 border-gray-700">
                                    <span class="text-[11px] font-bold text-gray-300 group-hover:text-white">{{ $perm->view_name ?: $perm->name }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-8 pt-5 border-t border-gray-100">
                <button type="button" wire:click="closeModal" class="px-6 py-2 text-sm font-bold text-gray-500 hover:text-gray-900">Cancel</button>
                <button type="submit" class="px-8 py-2 bg-gray-900 hover:bg-gray-800 text-white rounded-lg font-bold text-sm transition-all shadow-md">
                    {{ $user_id ? 'Update User' : 'Create User' }}
                </button>
            </div>
        </form>
    </x-modal>

    {{-- Delete Confirmation --}}
    <x-modal name="confirm-deletion" :show="$confirmingDeletion" focusable>
        <div class="p-8 text-center">
            <div class="mx-auto h-12 w-12 bg-red-100 rounded-full flex items-center justify-center mb-4 text-red-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h2 class="text-lg font-bold text-gray-900 mb-2">Delete this User?</h2>
            <p class="text-sm text-gray-500 mb-6">This user will be moved to the trash and will not be able to log in.</p>
            <div class="flex justify-center gap-3">
                <button type="button" wire:click="closeModal" class="px-6 py-2 text-sm font-bold text-gray-500 hover:text-gray-900">Cancel</button>
                <button type="button" wire:click="delete" class="px-6 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg font-bold text-sm shadow-md">Yes, Delete</button>
            </div>
        </div>
    </x-modal>

</div>
