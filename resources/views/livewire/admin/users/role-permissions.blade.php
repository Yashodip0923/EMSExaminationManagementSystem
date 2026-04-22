<?php

use App\Models\Permission;
use App\Models\PermissionCategory;
use App\Models\Role;
use Livewire\Volt\Component;
use Livewire\Attributes\On;
use App\Events\SystemDataUpdated;
use Livewire\Attributes\Layout;

new #[Layout('layouts.app')] class extends Component
{
    #[On('echo:system-updates,SystemDataUpdated')]
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    public $selected_role_id = '';
    public $selectedPermissions = [];

    public function mount()
    {
        $firstRole = Role::where('is_active', true)->orderBy('name')->first();
        if ($firstRole) {
            $this->selected_role_id = $firstRole->id;
            $this->loadPermissions();
        }
    }

    public function updatedSelectedRoleId()
    {
        $this->loadPermissions();
    }

    private function loadPermissions()
    {
        if (!$this->selected_role_id) {
            $this->selectedPermissions = [];
            return;
        }
        $role = Role::with('permissions')->find($this->selected_role_id);
        $this->selectedPermissions = $role ? $role->permissions->pluck('id')->toArray() : [];
    }

    public function togglePermission($permissionId)
    {
        if (in_array($permissionId, $this->selectedPermissions)) {
            $this->selectedPermissions = array_values(array_filter(
                $this->selectedPermissions,
                fn($id) => $id !== $permissionId
            ));
        } else {
            $this->selectedPermissions[] = $permissionId;
        }
    }

    public function toggleCategory($categoryId)
    {
        $categoryPermIds = Permission::where('category_id', $categoryId)
            ->where('is_active', true)
            ->pluck('id')
            ->toArray();

        $allSelected = count(array_intersect($categoryPermIds, $this->selectedPermissions)) === count($categoryPermIds) && count($categoryPermIds) > 0;

        if ($allSelected) {
            $this->selectedPermissions = array_values(array_diff($this->selectedPermissions, $categoryPermIds));
        } else {
            $this->selectedPermissions = array_values(array_unique(array_merge($this->selectedPermissions, $categoryPermIds)));
        }
    }

    public function selectAll()
    {
        $this->selectedPermissions = Permission::where('is_active', true)->pluck('id')->toArray();
    }

    public function deselectAll()
    {
        $this->selectedPermissions = [];
    }

    public function save()
    {
        if (!$this->selected_role_id) return;

        $role = Role::findOrFail($this->selected_role_id);
        $role->permissions()->sync($this->selectedPermissions);

        session()->flash('message', "Permissions for \"{$role->name}\" have been saved successfully.");
    }

    public function with(): array
    {
        return [
            'roles'      => Role::where('is_active', true)->orderBy('name')->get(),
            'categories' => PermissionCategory::with(['permissions' => fn($q) => $q->where('is_active', true)->orderBy('name')])
                ->orderBy('name')
                ->get(),
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Role Permissions</p>
                <p class="text-[10px] text-gray-400 uppercase tracking-wider font-semibold mt-0.5">Control What Each Role Can Do in the System</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            @if($selected_role_id)
            <button wire:click="save"
                    class="flex items-center gap-2 px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                Save Changes
            </button>
            @endif
            <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider">{{ now()->format('d M Y, h:i A') }}</span>
        </div>
    </header>

    {{-- ══ MAIN LAYOUT ══ --}}
    <div class="flex gap-0" style="min-height: calc(100vh - 56px);">

        {{-- ── SIDEBAR: Role List ── --}}
        <nav class="w-60 flex-shrink-0 bg-white border-r border-gray-200 flex flex-col">
            <div class="p-3 border-b border-gray-100">
                <p class="text-[9px] font-black text-gray-400 uppercase tracking-widest px-2">Select a Role</p>
                <p class="text-xs text-gray-500 px-2 mt-1">Click a role on the left to see and change what it can do.</p>
            </div>

            <div class="flex-1 overflow-y-auto p-2 space-y-1">
                @foreach($roles as $role)
                <button wire:click="$set('selected_role_id', '{{ $role->id }}')"
                        class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-left transition-all
                               {{ $selected_role_id === $role->id ? 'bg-blue-600 text-white shadow-md' : 'text-gray-600 hover:bg-gray-50' }}">
                    <span class="text-sm font-bold truncate">{{ $role->name }}</span>
                    @if($selected_role_id === $role->id)
                    <svg class="h-4 w-4 text-white flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                    </svg>
                    @endif
                </button>
                @endforeach
            </div>

            {{-- Permission Count + Bulk Actions --}}
            @if($selected_role_id)
            <div class="p-3 border-t border-gray-100 space-y-2">
                <div class="bg-gray-50 rounded-lg p-3 text-center border border-gray-100">
                    <p class="text-2xl font-black text-gray-900">{{ count($selectedPermissions) }}</p>
                    <p class="text-xs text-gray-400 font-bold mt-0.5">Permissions Enabled</p>
                </div>
                <button wire:click="selectAll"
                        class="w-full py-2 bg-blue-50 border border-blue-100 text-blue-700 text-sm font-bold rounded-lg hover:bg-blue-100 transition-all">
                    ✅ Enable All
                </button>
                <button wire:click="deselectAll"
                        class="w-full py-2 bg-red-50 border border-red-100 text-red-600 text-sm font-bold rounded-lg hover:bg-red-100 transition-all">
                    🚫 Remove All
                </button>
            </div>
            @endif
        </nav>

        {{-- ── MAIN CONTENT: Permission Grid ── --}}
        <main class="flex-1 p-5 space-y-4 overflow-y-auto">

            {{-- ══ FLASH MESSAGE (inside content only) ══ --}}
            @if(session()->has('message'))
            <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    {{ session('message') }}
                </div>
                <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
            </div>
            @endif

            @if(!$selected_role_id)
            {{-- ── Empty state: no role selected ── --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm py-32 text-center">
                <div class="mx-auto h-16 w-16 bg-blue-50 rounded-full flex items-center justify-center mb-4">
                    <svg class="w-8 h-8 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <h3 class="text-base font-bold text-gray-400">No Role Selected Yet</h3>
                <p class="text-sm text-gray-400 mt-1">Please click any role from the left panel to see and manage its permissions.</p>
            </div>

            @else

            @forelse($categories as $category)
                @if($category->permissions->isNotEmpty())
                @php
                    $catPermIds   = $category->permissions->pluck('id')->toArray();
                    $enabledCount = count(array_intersect($catPermIds, $selectedPermissions));
                    $totalCount   = count($catPermIds);
                    $allSelected  = $enabledCount === $totalCount && $totalCount > 0;
                    $someSelected = $enabledCount > 0 && !$allSelected;
                @endphp

                <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                    {{-- Coloured top accent bar --}}
                    <div class="h-1 {{ $allSelected ? 'bg-blue-600' : ($someSelected ? 'bg-blue-300' : 'bg-gray-200') }}"></div>

                    {{-- Category Header --}}
                    <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100 bg-gray-50">
                        <div>
                            <h4 class="text-sm font-bold text-gray-900">{{ $category->name }}</h4>
                            <p class="text-xs text-gray-400 mt-0.5">
                                {{ $enabledCount }} of {{ $totalCount }} permissions turned on
                            </p>
                        </div>
                        <button wire:click="toggleCategory('{{ $category->id }}')"
                                class="px-4 py-1.5 rounded-lg text-sm font-bold transition-all
                                       {{ $allSelected
                                            ? 'bg-red-50 text-red-600 border border-red-100 hover:bg-red-100'
                                            : 'bg-blue-50 text-blue-600 border border-blue-100 hover:bg-blue-100' }}">
                            {{ $allSelected ? 'Turn All Off' : 'Turn All On' }}
                        </button>
                    </div>

                    {{-- Permission Checkboxes --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-px bg-gray-100">
                        @foreach($category->permissions as $permission)
                        @php $isChecked = in_array($permission->id, $selectedPermissions); @endphp
                        <label wire:click="togglePermission('{{ $permission->id }}')"
                               class="flex items-start gap-3 p-4 cursor-pointer transition-all bg-white group
                                      {{ $isChecked ? 'bg-blue-50/40' : 'hover:bg-gray-50' }}">

                            {{-- Checkbox --}}
                            <div class="mt-0.5 flex-shrink-0 w-5 h-5 rounded border-2 flex items-center justify-center transition-all
                                        {{ $isChecked ? 'bg-blue-600 border-blue-600' : 'border-gray-300 bg-white group-hover:border-blue-400' }}">
                                @if($isChecked)
                                <svg class="w-3 h-3 text-white" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                                </svg>
                                @endif
                            </div>

                            {{-- Permission Name + Description --}}
                            <div class="flex flex-col min-w-0">
                                <span class="text-sm font-bold {{ $isChecked ? 'text-blue-700' : 'text-gray-800 group-hover:text-gray-900' }}">
                                    {{ $permission->name }}
                                </span>
                                @if($permission->description)
                                <span class="text-xs text-gray-400 mt-0.5 leading-snug">
                                    {{ Str::limit($permission->description, 70) }}
                                </span>
                                @endif
                            </div>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif
            @empty
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm py-24 text-center">
                <div class="mx-auto h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                    <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <h5 class="text-sm font-bold text-gray-500">No Permissions Found</h5>
                <p class="text-sm text-gray-400 mt-1">No permissions have been created in the system yet.</p>
                <a href="{{ route('admin.users.permissions') }}"
                   class="mt-4 inline-flex items-center gap-2 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold rounded-lg transition-all">
                    Go to Permissions Setup
                </a>
            </div>
            @endforelse

            {{-- ── Save Button (bottom) ── --}}
            @if($categories->isNotEmpty())
            <div class="flex justify-end pb-4">
                <button wire:click="save"
                        class="flex items-center gap-2 px-6 py-2.5 bg-gray-900 hover:bg-gray-800 text-white rounded-lg text-sm font-bold transition-all shadow-md">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                    Save All Changes
                </button>
            </div>
            @endif

            @endif

        </main>
    </div>
</div>
