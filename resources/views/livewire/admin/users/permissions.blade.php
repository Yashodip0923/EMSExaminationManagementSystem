<?php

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
    public function handleSystemDataUpdate()
    {
        // Reverb automatically re-renders view
    }

    use WithPagination;

    public $search = '';
    public $category_filter = '';
    public $isOpen = false;
    public $confirmingDeletion = false;

    // Form fields
    public $permission_id;
    public $name = '';
    public $description = '';
    public $category_id = '';
    public $is_active = true;

    // Category form
    public $showCategoryForm = false;
    public $category_name = '';
    public $category_view_name = '';
    public $editing_category_id;

    protected function rules()
    {
        return [
            'name'        => 'required|string|max:100',
            'description' => 'nullable|string',
            'category_id' => 'required|exists:permission_categories,id',
            'is_active'   => 'boolean',
        ];
    }

    public function updatedSearch() { $this->resetPage(); }
    public function updatedCategoryFilter() { $this->resetPage(); }

    public function create()
    {
        $this->resetForm();
        $this->isOpen = true;
    }

    public function edit($id)
    {
        $p = Permission::findOrFail($id);
        $this->permission_id = $p->id;
        $this->name          = $p->name;
        $this->description   = $p->description;
        $this->category_id   = $p->category_id;
        $this->is_active     = $p->is_active;
        $this->isOpen        = true;
    }

    public function store()
    {
        $this->validate();
        Permission::updateOrCreate(['id' => $this->permission_id], [
            'name'        => $this->name,
            'description' => $this->description,
            'category_id' => $this->category_id,
            'is_active'   => $this->is_active,
            'created_by'  => auth()->id(),
        ]);
        session()->flash('message', $this->permission_id ? 'Permission updated.' : 'Permission created.');
        $this->closeModal();
    }

    public function confirmDelete($id)
    {
        $this->permission_id   = $id;
        $this->confirmingDeletion = true;
    }

    public function delete()
    {
        Permission::findOrFail($this->permission_id)->delete();
        session()->flash('message', 'Permission deleted.');
        $this->confirmingDeletion = false;
        $this->resetForm();
    }

    public function closeModal()
    {
        $this->isOpen = $this->confirmingDeletion = false;
        $this->resetForm();
    }

    private function resetForm()
    {
        $this->reset(['permission_id','name','description','category_id','is_active']);
    }

    // ── Category helpers ──────────────────────────────────────────────────────
    public function createCategory()
    {
        $this->category_name      = '';
        $this->category_view_name = '';
        $this->editing_category_id = null;
        $this->showCategoryForm   = true;
    }

    public function editCategory($id)
    {
        $cat = PermissionCategory::findOrFail($id);
        $this->editing_category_id = $cat->id;
        $this->category_name       = $cat->name;
        $this->category_view_name  = $cat->view_name;
        $this->showCategoryForm    = true;
    }

    public function saveCategory()
    {
        $this->validate([
            'category_name'      => 'required|string|max:100',
            'category_view_name' => 'nullable|string|max:100',
        ]);
        PermissionCategory::updateOrCreate(['id' => $this->editing_category_id], [
            'name'       => $this->category_name,
            'view_name'  => $this->category_view_name,
            'is_active'  => true,
            'created_by' => auth()->id(),
        ]);
        session()->flash('message', 'Category saved.');
        $this->showCategoryForm = false;
    }

    public function deleteCategory($id)
    {
        PermissionCategory::findOrFail($id)->delete();
        session()->flash('message', 'Category deleted.');
    }

    public function with(): array
    {
        return [
            'permissions' => Permission::with('category')
                ->when($this->search, fn($q) => $q->where('name', 'ilike', "%{$this->search}%")
                    ->orWhere('description', 'ilike', "%{$this->search}%"))
                ->when($this->category_filter, fn($q) => $q->where('category_id', $this->category_filter))
                ->orderBy('category_id')
                ->orderBy('name')
                ->paginate(20),
            'categories' => PermissionCategory::orderBy('name')->get(),
        ];
    }
}; ?>

<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('User Management: Permissions') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">

            {{-- ── Categories Panel ───────────────────────────────── --}}
            <div class="bg-white shadow-sm sm:border border-gray-100 overflow-hidden">
                <div class="flex justify-between items-center bg-gray-50 px-6 py-4 border-b">
                    <h3 class="text-xs font-bold text-gray-600 uppercase tracking-widest">Permission Categories</h3>
                    <button wire:click="createCategory"
                        class="text-xs font-bold bg-gray-800 text-white px-4 py-2 hover:bg-gray-700 transition active:scale-95">
                        + Add Category
                    </button>
                </div>
                <div class="p-6 flex flex-wrap gap-3">
                    @forelse($categories as $cat)
                        <div class="flex items-center gap-2 bg-blue-50 border border-blue-100 px-4 py-2">
                            <span class="text-sm font-bold text-blue-800">{{ $cat->name }}</span>
                            @if($cat->view_name)
                                <span class="text-[10px] text-blue-400 font-mono">{{ $cat->view_name }}</span>
                            @endif
                            <button wire:click="editCategory('{{ $cat->id }}')" class="text-gray-400 hover:text-blue-600 transition ml-1">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.172-1.172a4 4 0 115.656 5.656L12 17l-4 1 1-4 9.707-9.707z"/>
                                </svg>
                            </button>
                            <button wire:click="deleteCategory('{{ $cat->id }}')" wire:confirm="Delete this category and all its permissions?" class="text-gray-400 hover:text-red-500 transition">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    @empty
                        <p class="text-sm text-gray-400 italic">No categories yet. Create one to start organising permissions.</p>
                    @endforelse
                </div>
            </div>

            {{-- ── Permissions Table ──────────────────────────────── --}}
            <div class="bg-white shadow-sm sm:border border-gray-100 overflow-hidden">

                {{-- Toolbar --}}
                <div class="flex flex-col md:flex-row justify-between items-center bg-gray-50 border-b px-6 py-4 gap-4">
                    <div class="flex gap-3 w-full md:w-auto">
                        <div class="relative flex-1 md:w-72">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <input wire:model.live.debounce.300ms="search" type="text"
                                placeholder="Search permissions..."
                                class="pl-9 w-full border-gray-200 shadow-sm text-sm">
                        </div>
                        <select wire:model.live="category_filter" class="border-gray-200 shadow-sm text-sm">
                            <option value="">All Categories</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button wire:click="create"
                        class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                        </svg>
                        New Permission
                    </button>
                </div>

                @if (session()->has('message'))
                    <div class="bg-green-50 border-l-4 border-green-500 text-green-700 py-3 px-6 text-sm font-bold flex items-center gap-2">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                        </svg>
                        {{ session('message') }}
                    </div>
                @endif

                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-gray-900 text-white text-xs uppercase tracking-widest">
                            <tr>
                                <th class="px-6 py-4 -tl-none">Permission Name</th>
                                <th class="px-6 py-4">Category</th>
                                <th class="px-6 py-4">Description</th>
                                <th class="px-6 py-4 text-center">Status</th>
                                <th class="px-6 py-4 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-50">
                            @forelse($permissions as $permission)
                                <tr class="hover:bg-blue-50/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <span class="font-mono font-bold text-sm text-gray-900">{{ $permission->name }}</span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="text-xs font-bold bg-blue-50 text-blue-700 px-2 py-1 rounded-full border border-blue-100">
                                            {{ $permission->category->name ?? '—' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500">
                                        {{ $permission->description ?? '—' }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase border {{ $permission->is_active ? 'bg-green-50 text-green-700 border-green-200' : 'bg-red-50 text-red-700 border-red-200' }}">
                                            {{ $permission->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right whitespace-nowrap">
                                        <button wire:click="edit('{{ $permission->id }}')" class="text-blue-600 hover:text-blue-900 font-bold text-sm mr-4">Edit</button>
                                        <button wire:click="confirmDelete('{{ $permission->id }}')" class="text-red-600 hover:text-red-900 font-bold text-sm">Delete</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-16 text-center text-gray-400 italic">
                                        No permissions found. Create your first permission above.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4">
                    {{ $permissions->links() }}
                </div>
            </div>
        </div>
    </div>

    {{-- Permission Form Modal --}}
    <x-modal name="permission-form" :show="$isOpen" maxWidth="md">
        <div class="p-8">
            <h2 class="text-2xl font-bold text-gray-900 border-b pb-4 mb-6">
                {{ $permission_id ? 'Edit Permission' : 'Create New Permission' }}
            </h2>

            <div class="space-y-5">
                <div>
                    <x-input-label value="Category" />
                    <select wire:model="category_id" class="w-full border-gray-300 shadow-sm mt-1">
                        <option value="">-- Select Category --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('category_id')" class="mt-1" />
                </div>

                <div>
                    <x-input-label value="Permission Key (e.g. manage.users, view.reports)" />
                    <x-text-input wire:model="name" type="text" class="w-full mt-1" placeholder="module.action" />
                    <x-input-error :messages="$errors->get('name')" class="mt-1" />
                </div>

                <div>
                    <x-input-label value="Description" />
                    <textarea wire:model="description" rows="2"
                        class="w-full border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm mt-1"
                        placeholder="Briefly describe what this permission allows..."></textarea>
                </div>

                <div class="flex items-center gap-3 p-3 bg-gray-50 border border-dashed">
                    <input type="checkbox" wire:model="is_active" id="p_active" class="text-blue-600 border-gray-300">
                    <label for="p_active" class="text-sm font-bold text-gray-700 cursor-pointer">Permission is Active</label>
                </div>
            </div>

            <div class="mt-8 flex justify-end gap-3">
                <x-secondary-button wire:click="closeModal">Cancel</x-secondary-button>
                <button wire:click="store" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                    Save Permission
                </button>
            </div>
        </div>
    </x-modal>

    {{-- Category Form Modal --}}
    <x-modal name="category-form" :show="$showCategoryForm" maxWidth="sm">
        <div class="p-8">
            <h2 class="text-xl font-bold text-gray-900 border-b pb-4 mb-6">
                {{ $editing_category_id ? 'Edit Category' : 'New Permission Category' }}
            </h2>
            <div class="space-y-4">
                <div>
                    <x-input-label value="Category Name" />
                    <x-text-input wire:model="category_name" type="text" class="w-full mt-1" placeholder="e.g. User Management" />
                    <x-input-error :messages="$errors->get('category_name')" class="mt-1" />
                </div>
                <div>
                    <x-input-label value="View Name (optional slug/key)" />
                    <x-text-input wire:model="category_view_name" type="text" class="w-full mt-1" placeholder="e.g. user_management" />
                </div>
            </div>
            <div class="mt-8 flex justify-end gap-3">
                <x-secondary-button wire:click="$set('showCategoryForm', false)">Cancel</x-secondary-button>
                <button wire:click="saveCategory" class="bg-gray-800 text-white font-bold px-8 py-2 shadow hover:bg-gray-700 transition">
                    Save Category
                </button>
            </div>
        </div>
    </x-modal>

    {{-- Delete Confirmation Modal --}}
    <x-modal name="confirm-permission-delete" :show="$confirmingDeletion" maxWidth="sm">
        <div class="p-8 text-center">
            <div class="mx-auto flex items-center justify-center h-16 w-16 rounded-full bg-red-100 mb-4">
                <svg class="w-10 h-10 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <h2 class="text-xl font-bold text-gray-900 mb-2">Delete Permission?</h2>
            <p class="text-sm text-gray-500 mb-8">This will remove the permission from all roles and users that have it assigned.</p>
            <div class="flex justify-center gap-3">
                <x-secondary-button wire:click="closeModal">Cancel</x-secondary-button>
                <x-danger-button wire:click="delete">Yes, Delete</x-danger-button>
            </div>
        </div>
    </x-modal>

</div>
