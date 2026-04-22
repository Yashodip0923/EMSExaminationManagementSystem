<?php

use App\Models\CourseExamDetail;
use App\Models\ExamTimetable;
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

    public CourseExamDetail $courseExamDetail;
    public $timetableData = [];
    public $subjects = [];

    public function mount(CourseExamDetail $courseExamDetail)
    {
        $this->courseExamDetail = $courseExamDetail->load(['exam.examType', 'semester.course', 'semester.verticals.subjects.subjectTypes.subjectType']);
        
        $this->loadSubjects();
        $this->loadExistingTimetable();
    }

    private function loadSubjects()
    {
        $this->subjects = [];
        foreach ($this->courseExamDetail->semester->verticals as $vertical) {
            foreach ($vertical->subjects as $subject) {
                foreach ($subject->subjectTypes as $stLink) {
                    $this->subjects[] = [
                        'link_id' => $stLink->id,
                        'subject_name' => $subject->subject->name,
                        'subject_code' => $subject->subject_code ?: $subject->subject->short_name,
                        'type_name' => $stLink->subjectType->name,
                    ];
                }
            }
        }
    }

    private function loadExistingTimetable()
    {
        $existing = ExamTimetable::where('course_exam_detail_id', $this->courseExamDetail->id)->get()->keyBy('semester_vertical_subject_type_id');

        foreach ($this->subjects as $subj) {
            $linkId = $subj['link_id'];
            $this->timetableData[$linkId] = [
                'date' => isset($existing[$linkId]) ? $existing[$linkId]->exam_date : '',
                'time' => isset($existing[$linkId]) ? $existing[$linkId]->exam_time : '',
                'is_active' => isset($existing[$linkId]) ? $existing[$linkId]->is_active : true,
            ];
        }
    }

    public function save()
    {
        foreach ($this->timetableData as $linkId => $data) {
            if ($data['date']) {
                ExamTimetable::updateOrCreate(
                    [
                        'course_exam_detail_id' => $this->courseExamDetail->id,
                        'semester_vertical_subject_type_id' => $linkId
                    ],
                    [
                        'exam_date' => $data['date'],
                        'exam_time' => $data['time'] ?: null,
                        'is_active' => $data['is_active'],
                        'created_by' => auth()->id(),
                    ]
                );
            }
        }

        session()->flash('message', 'Timetable Saved Successfully.');
    }
}; ?>

<div>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Timetable Manager') }}
            </h2>
            <a href="{{ route('admin.exams.scheduling') }}" class="text-blue-600 hover:text-blue-900 font-bold flex items-center">
                <svg class="w-5 h-5 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                Back to Scheduling
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm ">
                <div class="p-8 text-gray-900">
                    
                    <div class="mb-8 bg-gradient-to-r from-blue-600 to-blue-700 p-8 text-white shadow-sm">
                        <div class="flex flex-col md:flex-row justify-between items-start md:items-center">
                            <div>
                                <h3 class="text-3xl font-extrabold">{{ $courseExamDetail->semester->course->name }}</h3>
                                <div class="mt-2 flex items-center space-x-4 text-blue-100">
                                    <span class="bg-white/20 px-3 py-1 rounded-full text-sm font-bold uppercase tracking-wider">Semester {{ $courseExamDetail->semester->semester_number }}</span>
                                    <span class="text-2xl opacity-30">|</span>
                                    <span class="text-lg font-semibold">{{ $courseExamDetail->exam->examType->name }} - {{ $courseExamDetail->exam->month }} {{ $courseExamDetail->exam->year }}</span>
                                </div>
                            </div>
                            <div class="mt-6 md:mt-0 text-right">
                                <div class="text-sm font-bold uppercase tracking-widest text-blue-200">Commencement Date</div>
                                <div class="text-2xl font-bold mt-1">{{ $courseExamDetail->date_of_commencement ? \Carbon\Carbon::parse($courseExamDetail->date_of_commencement)->format('d F, Y') : 'Not Set' }}</div>
                            </div>
                        </div>
                    </div>

                    @if (session()->has('message'))
                        <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 shadow-sm flex items-center" role="alert">
                            <svg class="w-6 h-6 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                            </svg>
                            <p class="font-bold">{{ session('message') }}</p>
                        </div>
                    @endif

                    <div class="bg-white shadow-sm overflow-hidden border border-gray-100">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="bg-gray-50 border-b border-gray-200">
                                    <th class="px-8 py-5 text-gray-500 font-bold uppercase text-xs tracking-wider">Subject Details</th>
                                    <th class="px-8 py-5 text-gray-500 font-bold uppercase text-xs tracking-wider">Exam Date</th>
                                    <th class="px-8 py-5 text-gray-500 font-bold uppercase text-xs tracking-wider">Exam Time</th>
                                    <th class="px-8 py-5 text-gray-500 font-bold uppercase text-xs tracking-wider text-center">Active</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($subjects as $subj)
                                    <tr class="hover:bg-blue-50/30 transition-colors">
                                        <td class="px-8 py-6">
                                            <div class="font-bold text-gray-900 text-lg">{{ $subj['subject_name'] }}</div>
                                            <div class="flex items-center mt-1 space-x-3">
                                                <span class="text-xs font-bold text-blue-600 bg-blue-50 px-2 py-0.5 border border-blue-100">{{ $subj['subject_code'] }}</span>
                                                <span class="text-xs font-bold text-gray-400 uppercase tracking-tighter">{{ $subj['type_name'] }}</span>
                                            </div>
                                        </td>
                                        <td class="px-8 py-6">
                                            <input type="date" wire:model="timetableData.{{ $subj['link_id'] }}.date" class="border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm w-full py-2.5">
                                        </td>
                                        <td class="px-8 py-6">
                                            <input type="time" wire:model="timetableData.{{ $subj['link_id'] }}.time" class="border-gray-300 focus:border-blue-500 focus:ring-blue-500 shadow-sm w-full py-2.5">
                                        </td>
                                        <td class="px-8 py-6 text-center">
                                            <input type="checkbox" wire:model="timetableData.{{ $subj['link_id'] }}.is_active" class="h-6 w-6 border-gray-300 text-blue-600 focus:ring-blue-500">
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-8 py-12 text-center text-gray-500">
                                            <div class="bg-yellow-50 p-6 border border-yellow-100">
                                                <svg class="w-12 h-12 text-yellow-400 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                                </svg>
                                                <p class="text-lg font-bold text-yellow-800">No Subjects Linked to this Semester!</p>
                                                <p class="text-yellow-700 mt-1">Please link subjects in the Master Data module before creating a timetable.</p>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if(count($subjects) > 0)
                        <div class="mt-10 flex justify-end">
                            <button wire:click="save" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:bg-gray-700 active:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"></path>
                                </svg>
                                Save Timetable
                            </button>
                        </div>
                    @endif

                </div>
            </div>
        </div>
    </div>
</div>
