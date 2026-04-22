<?php

use App\Models\CourseExamDetail;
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
    public $status_filter = '';

    public $isModalOpen = false;
    public $selectedExamDetailId = null;
    public $date_of_result = '';

    public function updatedSearch() { $this->resetPage(); }
    public function updatedStatusFilter() { $this->resetPage(); }

    public function mount()
    {
        $this->date_of_result = date('Y-m-d');
    }

    public function openDeclareModal($id)
    {
        $this->selectedExamDetailId = $id;
        $examDetail = CourseExamDetail::findOrFail($id);
        $this->date_of_result = $examDetail->date_of_result ? $examDetail->date_of_result : date('Y-m-d');
        $this->isModalOpen = true;
    }

    public function closeModal()
    {
        $this->isModalOpen = false;
        $this->selectedExamDetailId = null;
    }

    public function confirmDeclaration()
    {
        $this->validate([
            'date_of_result' => 'required|date'
        ]);

        $examDetail = CourseExamDetail::findOrFail($this->selectedExamDetailId);
        $examDetail->update([
            'date_of_result' => $this->date_of_result,
            'updated_by' => auth()->id(),
        ]);

        session()->flash('message', 'Course result visibility enabled.');
        $this->closeModal();
    }

    public function revokeResult($id)
    {
        $examDetail = CourseExamDetail::findOrFail($id);
        $examDetail->update([
            'date_of_result' => null,
            'updated_by' => auth()->id(),
        ]);
        session()->flash('message', 'Course result visibility disabled.');
    }

    public function with(): array
    {
        return [
            'courseExams' => CourseExamDetail::with(['exam', 'semester.courseAcademicYear.course', 'gradeSystem'])
                ->when($this->search, function ($query) {
                    $query->whereHas('semester.courseAcademicYear.course', function($q) {
                        $q->where('name', 'ilike', '%' . $this->search . '%');
                    })->orWhereHas('exam', function($q) {
                        $q->where('title', 'ilike', '%' . $this->search . '%');
                    });
                })
                ->when($this->status_filter, function ($query) {
                    if ($this->status_filter === 'declared') {
                        $query->whereNotNull('date_of_result');
                    } elseif ($this->status_filter === 'pending') {
                        $query->whereNull('date_of_result');
                    }
                })
                ->orderBy('created_at', 'desc')
                ->paginate(15)
        ];
    }
}; ?>

<div class="min-h-screen bg-gray-100">

    {{-- ══ PAGE HEADER ══ --}}
    <header class="bg-gray-900 border-b border-gray-800 px-6 h-16 flex items-center justify-between shadow-lg">
        <div class="flex items-center gap-3">
            <div class="h-8 w-8 bg-blue-600 flex items-center justify-center rounded-lg">
                <svg class="h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.092 2.022-.273 3m-1.514 1.14A13.91 13.91 0 0112 181.56 1.44" />
                </svg>
            </div>
            <div>
                <p class="text-white font-bold text-sm leading-none">Declare Results</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
        </div>
    </header>

    <main class="p-5 space-y-5">
        
        @if (session()->has('message'))
        <div class="bg-green-50 border border-green-200 text-green-700 text-sm font-medium p-3 rounded-lg flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-2">
                <svg class="h-4 w-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                {{ session('message') }}
            </div>
            <button @click="$el.parentElement.remove()" class="text-green-400 hover:text-green-700 ml-4">✕</button>
        </div>
        @endif

        {{-- Filters Bar --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
            <div class="flex flex-col md:flex-row gap-4">
                <div class="flex-1 relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search specific exam schedules..." class="w-full pl-10 pr-4 py-2.5 border-gray-200 rounded-lg text-sm bg-gray-50 focus:border-blue-500 focus:ring-blue-500 font-medium transition-all">
                </div>
                
                <div class="w-full md:w-56">
                    <select wire:model.live="status_filter" class="w-full border-gray-200 rounded-lg text-sm bg-gray-50 py-2.5 focus:ring-blue-500 focus:border-blue-500 font-bold text-gray-700 transition-all">
                        <option value="">Sort by Pipeline</option>
                        <option value="pending">Awaiting Declaration</option>
                        <option value="declared">Successfully Declared</option>
                    </select>
                </div>
            </div>
        </div>

        {{-- Main Table View --}}
        <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
            <div class="h-1 bg-blue-600"></div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider pl-6">Course Framework</th>
                            <th class="px-5 py-3 text-left text-xs font-bold text-gray-500 uppercase tracking-wider">Exam Period</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Timeline Date</th>
                            <th class="px-5 py-3 text-center text-xs font-bold text-gray-500 uppercase tracking-wider">Published</th>
                            <th class="px-5 py-3 text-right text-xs font-bold text-gray-500 uppercase tracking-wider pr-6">Manage Portal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @forelse($courseExams as $ce)
                            <tr class="hover:bg-blue-50/30 transition-colors group">
                                <td class="px-5 py-4 pl-6">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">
                                        {{ optional(optional(optional($ce->semester)->courseAcademicYear)->course)->name ?? 'Missing Data' }}
                                    </div>
                                    <div class="text-[11px] text-gray-500 font-bold mt-1 uppercase tracking-widest bg-gray-100 inline-block px-2 py-0.5 rounded shadow-sm border border-gray-200">
                                        Subdivision {{ optional($ce->semester)->semester_number }}
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="text-sm font-bold text-gray-900 leading-tight">
                                        {{ optional($ce->exam)->title ?? 'Blank Title' }}
                                    </div>
                                    <div class="text-xs text-gray-500 font-medium mt-0.5">
                                        {{ optional($ce->exam)->exam_type }} ({{ optional($ce->exam)->year }})
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    <span class="text-xs font-bold text-gray-600">
                                        {{ $ce->date_of_commencement ? \Carbon\Carbon::parse($ce->date_of_commencement)->format('M d') : 'Unscheduled' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-center">
                                    @if($ce->date_of_result)
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-green-100 text-green-700 border border-green-200 shadow-sm">
                                            {{ \Carbon\Carbon::parse($ce->date_of_result)->format('M d') }}
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-yellow-100 text-yellow-700 border border-yellow-200 shadow-sm">
                                            Not Decided
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 pr-6 text-right space-x-2 whitespace-nowrap">
                                    @if(!$ce->date_of_result)
                                        <button wire:click="openDeclareModal('{{ $ce->id }}')" class="px-3 py-1.5 bg-blue-50 text-blue-700 hover:bg-blue-600 hover:text-white border border-blue-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                            Declare Public
                                        </button>
                                    @else
                                        <button wire:click="revokeResult('{{ $ce->id }}')" class="px-3 py-1.5 bg-red-50 hover:bg-red-600 text-red-700 hover:text-white border border-red-200 rounded-lg text-sm font-bold transition-all shadow-sm">
                                            Unpublish
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-16 text-center">
                                    <div class="flex flex-col items-center">
                                        <div class="h-14 w-14 bg-gray-50 rounded-full flex items-center justify-center mb-3 border border-gray-100">
                                            <svg class="h-7 w-7 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                        </div>
                                        <p class="text-sm font-bold text-gray-400">No scheduled exam tracks found.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($courseExams->hasPages())
                <div class="p-4 border-t border-gray-100 bg-gray-50">
                    {{ $courseExams->links() }}
                </div>
            @endif
        </div>

        {{-- Declaration Setting Modal --}}
        <x-modal name="add-declaration" :show="$isModalOpen" maxWidth="sm">
            <div class="relative overflow-hidden bg-white max-h-[90vh] flex flex-col">
                <div class="h-1.5 bg-blue-600 w-full shrink-0"></div>
                <div class="p-6 border-b border-gray-100 flex justify-between items-center shrink-0">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 bg-blue-50 rounded-lg text-blue-600 border border-blue-100">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                            </svg>
                        </div>
                        <h2 class="text-lg font-bold text-gray-900 leading-none">
                            Release Data
                        </h2>
                    </div>
                </div>

                <div class="overflow-y-auto flex-1 custom-scrollbar">
                    <form wire:submit="confirmDeclaration" class="p-6 space-y-6 shrink-0">
                        <p class="text-sm text-gray-500 font-medium">Entering an announcement date below flags these student marks as visible on the public student dashboard.</p>
                        
                        <div>
                            <x-input-label for="date_of_result" value="Announcement Release Date" />
                            <x-text-input wire:model="date_of_result" id="date_of_result" type="date" class="mt-1 block w-full bg-gray-50 border-gray-200 text-sm font-bold text-gray-900 shadow-sm" required />
                            <x-input-error :messages="$errors->get('date_of_result')" class="mt-2" />
                        </div>

                        <div class="flex justify-end gap-3 pt-6 shrink-0 mt-6 border-t border-gray-100">
                            <button type="button" wire:click="closeModal" class="px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-bold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                                Go Back
                            </button>
                            <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded-lg text-sm font-bold hover:bg-green-700 transition-colors shadow-md">
                                Set Date Ready
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </x-modal>
    </main>
</div>
