<?php

use App\Models\Role;
use App\Models\Permission;
use App\Models\PermissionCategory;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;
use Livewire\WithPagination;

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
    public $role_id;
    public $name;
    public $description;
    public $is_active = true;
    public $selectedPermissions = [];

    protected function rules()
    {
        return [
            'name' => 'required|string|max:100|unique:roles,name,' . $this->role_id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'selectedPermissions' => 'array',
        ];
    }

    public function updatedSearch() { $this->resetPage(); }

    public function create()
    {
        $this->resetForm();
        $this->isOpen = true;
        $this->selectedPermissions = [];
        $this->dispatch('open-modal', 'add-role');
    }

    public function edit($id)
    {
        $role = Role::with('permissions')->findOrFail($id);
        $this->role_id = $id;
        $this->name = $role->name;
        $this->description = $role->description;
        $this->is_active = $role->is_active;
        $this->selectedPermissions = $role->permissions->pluck('id')->toArray();
        $this->isOpen = true;
        $this->dispatch('open-modal', 'add-role');
    }

    public function store()
    {
        $this->validate();
        $role = Role::updateOrCreate(['id' => $this->role_id], [
            'name' => $this->name,
            'description' => $this->description,
            'is_active' => $this->is_active,
        ]);
        $role->permissions()->sync($this->selectedPermissions);
        session()->flash('message', $this->role_id ? 'Role updated successfully.' : 'New role created successfully.');
        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->role_id = $id;
        $this->confirmingDeletion = true;
        $this->dispatch('open-modal', 'confirm-role-deletion');
    }

    public function delete()
    {
        Role::findOrFail($this->role_id)->delete();
        session()->flash('message', 'Role moved to trash.');
        $this->closeModal();
        $this->resetForm();
    }

    public function restore($id)
    {
        Role::withTrashed()->findOrFail($id)->restore();
        session()->flash('message', 'Role restored successfully.');
    }

    public function confirmForceDelete($id)
    {
        $this->role_id = $id;
        $this->confirmingForceDeletion = true;
        $this->dispatch('open-modal', 'confirm-role-force-deletion');
    }

    public function forceDelete()
    {
        $role = Role::withTrashed()->findOrFail($this->role_id);
        $role->permissions()->detach();
        $role->forceDelete();
        session()->flash('message', 'Role deleted permanently.');
        $this->closeModal();
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->confirmingDeletion = false;
        $this->confirmingForceDeletion = false;
        $this->resetForm();
        $this->dispatch('close-modal', 'add-role');
        $this->dispatch('close-modal', 'confirm-role-deletion');
        $this->dispatch('close-modal', 'confirm-role-force-deletion');
    }

    private function resetForm()
    {
        $this->reset(['role_id', 'name', 'description', 'is_active', 'selectedPermissions']);
    }

    public function with(): array
    {
        $query = Role::query();
        if ($this->showTrash) $query->onlyTrashed();
        return [
            'roles' => $query->where('name', 'ilike', '%' . $this->search . '%')->orderBy('name')->paginate(10),
            'categories' => PermissionCategory::with(['permissions' => fn($q) => $q->where('is_active', true)])->get()
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- PAGE HEADER --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Manage Roles</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Create and Manage User Roles</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <button wire:click="$toggle('showTrash')"
                    class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-bold transition-all {{ $showTrash ? 'bg-blue-600 text-white' : 'bg-gray-800 text-gray-300 hover:bg-gray-700' }}">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                {{ $showTrash ? 'Show Active Roles' : 'View Trash' }}
            </button>
            @if(!$showTrash)
            <button wire:click="create"
                    class="flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add New Role
            </button>
            @endif
            <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider hidden lg:block">{{ now()->format('d M Y, h:i A') }}</span>
        </div>
    </header>

    <main class="p-5 space-y-4">

        {{-- Flash --}}
        @if(session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        @if($showTrash)
        <div class="bg-amber-50 border border-amber-200 text-amber-700 text-sm font-medium p-3 rounded-lg flex items-center gap-2">
            <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            You are viewing deleted roles. Restore them or delete them permanently.
        </div>
        @endif

        {{-- Table Card --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="p-4 border-b border-gray-100">
                <div class="relative max-w-sm">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd"/></svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search roles by name..."
                           class="w-full pl-10 pr-4 py-2.5 border border-gray-200 rounded-lg text-sm bg-gray-50 focus:ring-2 focus:ring-blue-100 focus:border-blue-400 outline-none transition-all">
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full">
                    <thead class="border-b border-gray-100 bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-black text-gray-400 uppercase tracking-wider">Role Name</th>
                            <th class="px-5 py-3 text-left text-xs font-black text-gray-400 uppercase tracking-wider">Description</th>
                            <th class="px-5 py-3 text-center text-xs font-black text-gray-400 uppercase tracking-wider">Status</th>
                            <th class="px-5 py-3 text-right text-xs font-black text-gray-400 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($roles as $role)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-5 py-4 font-bold text-sm text-gray-900">{{ $role->name }}</td>
                            <td class="px-5 py-4 text-sm text-gray-500">{{ $role->description ?? 'No description added.' }}</td>
                            <td class="px-5 py-4 text-center">
                                @if($role->is_active)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-green-500"></span> Active
                                </span>
                                @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-700">
                                    <span class="h-1.5 w-1.5 rounded-full bg-red-500"></span> Inactive
                                </span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap space-x-2">
                                @if($showTrash)
                                <button wire:click="restore('{{ $role->id }}')" class="px-3 py-1.5 bg-green-50 text-green-700 hover:bg-green-600 hover:text-white border border-green-200 rounded-lg text-sm font-bold transition-all">Restore</button>
                                <button wire:click="confirmForceDelete('{{ $role->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all">Delete Forever</button>
                                @else
                                <button wire:click="edit('{{ $role->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all">Edit</button>
                                <button wire:click="confirmDelete('{{ $role->id }}')" class="px-3 py-1.5 bg-red-50 text-red-700 hover:bg-red-600 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all">Delete</button>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-5 py-20 text-center">
                                <p class="text-sm font-bold text-gray-400">No roles found</p>
                                <p class="text-xs text-gray-400 mt-1">{{ $showTrash ? 'No deleted roles in trash.' : 'Click "Add New Role" to create the first one.' }}</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-5 py-3 border-t border-gray-100">{{ $roles->links() }}</div>
        </div>
    </main>

    {{-- CREATE / EDIT MODAL --}}
    <x-modal name="add-role" :show="$isOpen" focusable maxWidth="4xl">
        <form wire:submit="store" class="p-7">
            <div class="flex items-center gap-3 mb-6 pb-5 border-b border-gray-100">
                <div class="h-10 w-10 bg-blue-600 rounded-xl flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $role_id ? 'Edit Role' : 'Create New Role' }}</h2>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $role_id ? 'Update the role details and its permissions.' : 'Fill in the details and choose what this role can do.' }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-7">
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1.5">Role Name <span class="text-red-500">*</span></label>
                        <x-text-input wire:model="name" type="text" class="w-full" placeholder="e.g., Exam Controller, Senior Auditor" required/>
                        <x-input-error :messages="$errors->get('name')" class="mt-1.5"/>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1.5">Description</label>
                        <textarea wire:model="description" rows="4" class="w-full border-gray-300 rounded-lg focus:border-blue-500 focus:ring-blue-500 text-sm p-3" placeholder="What is this role responsible for?"></textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-1.5"/>
                    </div>
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                        <label class="flex items-center gap-3 cursor-pointer">
                            <input wire:model="is_active" type="checkbox" class="h-5 w-5 border-gray-300 text-blue-600 focus:ring-blue-500 rounded">
                            <div>
                                <span class="text-sm font-bold text-gray-700">Mark as Active</span>
                                <p class="text-xs text-gray-400 mt-0.5">Active roles can be assigned to users.</p>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="bg-blue-50 border border-blue-100 rounded-xl p-5">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="text-sm font-bold text-blue-900">Permissions for this Role</h4>
                        <span class="bg-blue-600 text-white text-xs font-bold px-2.5 py-0.5 rounded-full">{{ count($selectedPermissions) }} selected</span>
                    </div>
                    <p class="text-xs text-blue-700 mb-4">Choose what users with this role are allowed to do.</p>
                    <div class="space-y-4 max-h-80 overflow-y-auto pr-1">
                        @foreach($categories as $category)
                        <div class="border-b border-blue-100 pb-3 last:border-0">
                            <p class="text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">{{ $category->name }}</p>
                            <div class="space-y-1.5">
                                @foreach($category->permissions as $permission)
                                <label class="flex items-center gap-3 p-2.5 bg-white rounded-lg border border-transparent hover:border-blue-200 cursor-pointer transition-all">
                                    <input type="checkbox" wire:model="selectedPermissions" value="{{ $permission->id }}" class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-blue-500 rounded">
                                    <div>
                                        <span class="text-sm font-bold text-gray-800">{{ $permission->name }}</span>
                                        @if($permission->description)
                                        <p class="text-xs text-gray-400">{{ Str::limit($permission->description, 50) }}</p>
                                        @endif
                                    </div>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('selectedPermissions')" class="mt-2"/>
                </div>
            </div>

            <div class="flex justify-end gap-3 mt-7 pt-5 border-t border-gray-100">
                <x-secondary-button wire:click="closeModal" class="px-6 py-2.5 text-sm font-bold">Cancel</x-secondary-button>
                <button type="submit" class="px-8 py-2.5 bg-gray-900 hover:bg-gray-800 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                    {{ $role_id ? 'Save Changes' : 'Create Role' }}
                </button>
            </div>
        </form>
    </x-modal>

    {{-- TRASH CONFIRMATION --}}
    <x-modal name="confirm-role-deletion" :show="$confirmingDeletion" focusable>
        <div class="p-8 text-center">
            <div class="mx-auto h-16 w-16 bg-amber-100 rounded-full flex items-center justify-center mb-5">
                <svg class="h-8 w-8 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Move Role to Trash?</h2>
            <p class="text-sm text-gray-500 mb-6 max-w-sm mx-auto">This role will be deactivated and moved to trash. Users with this role will lose access. You can restore it later if needed.</p>
            <div class="flex justify-center gap-3">
                <x-secondary-button wire:click="closeModal" class="px-6 py-2.5 text-sm font-bold">Cancel</x-secondary-button>
                <x-danger-button wire:click="delete" class="px-6 py-2.5 text-sm font-bold">Move to Trash</x-danger-button>
            </div>
        </div>
    </x-modal>

    {{-- PERMANENT DELETE CONFIRMATION --}}
    <x-modal name="confirm-role-force-deletion" :show="$confirmingForceDeletion" focusable>
        <div class="p-8 text-center">
            <div class="mx-auto h-16 w-16 bg-red-100 rounded-full flex items-center justify-center mb-5 border-4 border-white shadow-lg">
                <svg class="h-8 w-8 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Delete Role Permanently?</h2>
            <p class="text-sm text-gray-500 mb-6 max-w-sm mx-auto">⚠️ This cannot be undone. This role and all its permission links will be completely removed from the system forever.</p>
            <div class="flex justify-center gap-3">
                <x-secondary-button wire:click="closeModal" class="px-6 py-2.5 text-sm font-bold">Cancel</x-secondary-button>
                <x-danger-button wire:click="forceDelete" class="px-6 py-2.5 text-sm font-bold">Yes, Delete Forever</x-danger-button>
            </div>
        </div>
    </x-modal>

</div>
