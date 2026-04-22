<?php

use App\Models\SubjectTeachingRequest;
use App\Models\SemesterVerticalSubjectType;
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

    public $requests = [];
    public $availableSubjects = [];
    
    // Form fields
    public $selected_subject_link_id = '';
    public $request_notes = '';

    public function mount()
    {
        $this->loadRequests();
        $this->loadAvailableSubjects();
    }

    public function loadRequests()
    {
        $this->requests = SubjectTeachingRequest::with(['subjectTypeLink.subject', 'subjectTypeLink.semester.courseAcademicYear.course'])
            ->where('teacher_id', auth()->id())
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function loadAvailableSubjects()
    {
        // For demonstration, we'll get mapping that is not already requested or assigned
        $this->availableSubjects = SemesterVerticalSubjectType::with(['subject', 'semester.courseAcademicYear.course'])
            ->where('is_active', true)
            ->get();
    }

    public function submitRequest()
    {
        $this->validate([
            'selected_subject_link_id' => 'required|exists:semester_vertical_subject_types,id',
            'request_notes' => 'nullable|string|max:500'
        ]);

        // Check if already requested
        $exists = SubjectTeachingRequest::where('teacher_id', auth()->id())
            ->where('semester_vertical_subject_type_id', $this->selected_subject_link_id)
            ->whereIn('hod_approval', ['Pending', 'Approved'])
            ->exists();

        if ($exists) {
            session()->flash('error', 'You have already requested or been assigned to this subject.');
            return;
        }

        SubjectTeachingRequest::create([
            'id' => \Illuminate\Support\Str::ulid(),
            'teacher_id' => auth()->id(),
            'semester_vertical_subject_type_id' => $this->selected_subject_link_id,
            'request_notes' => $this->request_notes,
            'hod_approval' => 'Pending',
            'exam_committee_approval' => 'Pending',
        ]);

        $this->reset(['selected_subject_link_id', 'request_notes']);
        $this->loadRequests();
        session()->flash('message', 'Teaching request submitted to HoD successfully.');
    }
}; ?>

<div class="py-12">
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-8">
        
        {{-- Request Form --}}
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6 bg-white border-b border-gray-200">
                <h3 class="text-lg font-bold text-gray-900 mb-6 flex items-center gap-2">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    New Teaching Assignment Request
                </h3>

                @if (session()->has('message'))
                    <div class="mb-4 bg-green-100 border-l-4 border-green-500 text-green-700 p-4 font-bold text-sm">
                        {{ session('message') }}
                    </div>
                @endif

                @if (session()->has('error'))
                    <div class="mb-4 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 font-bold text-sm">
                        {{ session('error') }}
                    </div>
                @endif

                <form wire:submit.prevent="submitRequest" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Target Subject & Class</label>
                        <select wire:model="selected_subject_link_id" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 font-bold text-gray-800">
                            <option value="">-- Select Subject Mapping --</option>
                            @foreach($availableSubjects as $link)
                                <option value="{{ $link->id }}">
                                    [{{ $link->semester->courseAcademicYear->course->name }} - Sem {{ $link->semester->semester_number }}] 
                                    {{ $link->subject->code }} - {{ $link->subject->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('selected_subject_link_id') <span class="text-red-500 text-xs mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-xs font-black uppercase tracking-widest text-gray-500 mb-2">Request notes (Optional)</label>
                        <textarea wire:model="request_notes" rows="3" class="w-full border-gray-300 rounded-lg shadow-sm focus:border-blue-500 focus:ring-blue-500 font-medium" placeholder="Mention your experience or preferred topics..."></textarea>
                    </div>

                    <div class="md:col-span-2 flex justify-end">
                        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-2.5 rounded-lg shadow-md font-black uppercase text-xs tracking-widest transition transform active:scale-95">
                            Submit Request to HoD
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- My Requests List --}}
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
            <div class="p-6">
                <h3 class="text-lg font-bold text-gray-900 mb-6 uppercase tracking-widest text-xs border-b pb-4">My Request History</h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left bg-white">
                        <thead>
                            <tr class="text-gray-400 text-[10px] uppercase font-black border-b">
                                <th class="pb-3 px-4">Subject Mapping</th>
                                <th class="pb-3 px-4 text-center">HoD Approval</th>
                                <th class="pb-3 px-4 text-center">Exam Committee</th>
                                <th class="pb-3 px-4 text-center">Examiner Role</th>
                                <th class="pb-3 px-4 text-right">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($requests as $req)
                                <tr class="hover:bg-gray-50 transition-colors">
                                    <td class="py-4 px-4">
                                        <div class="text-sm font-bold text-gray-900">{{ $req->subjectTypeLink->subject->name }}</div>
                                        <div class="text-[10px] text-gray-500 font-bold uppercase">{{ $req->subjectTypeLink->semester->courseAcademicYear->course->name }} | Sem {{ $req->subjectTypeLink->semester->semester_number }}</div>
                                    </td>
                                    <td class="py-4 px-4 text-center">
                                        @php
                                            $hColors = ['Pending' => 'bg-yellow-100 text-yellow-800', 'Approved' => 'bg-green-100 text-green-800', 'Rejected' => 'bg-red-100 text-red-800'];
                                        @endphp
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $hColors[$req->hod_approval] ?? '' }}">
                                            {{ $req->hod_approval }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 text-center">
                                        <span class="px-2 py-0.5 rounded text-[10px] font-black uppercase {{ $hColors[$req->exam_committee_approval] ?? '' }}">
                                            {{ $req->exam_committee_approval }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4 text-center">
                                        @if($req->is_assigned_as_examiner)
                                            <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 text-[10px] font-black uppercase">Assigned</span>
                                        @else
                                            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-widest">Wating Approval</span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 text-right text-xs text-gray-500 font-bold">
                                        {{ $req->created_at->format('d/m/Y') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-gray-400 font-bold uppercase tracking-widest italic">
                                        No request history found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>
