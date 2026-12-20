@extends('layouts.app')
@section('title', $isReadOnly ? 'Marks Report' : 'Marks Entry')
@section('page_title', $isReadOnly ? 'Exam Marks Report (Read-Only)' : 'Exam Marks Entry & Results')

@section('content')
@php
    $baseRoute = $isTeacher ? 'teacher.marks' : 'admin.marks';
    $storeRoute = $isTeacher ? 'teacher.marks.store' : 'admin.marks.store';
    $marksExportRoute = $isTeacher ? 'teacher.exports.marks' : 'admin.exports.marks';
    $resultsExportRoute = $isTeacher ? 'teacher.exports.results' : 'admin.exports.results';
@endphp

<div class="erp-card p-5">
    <form action="{{ route($baseRoute) }}" method="GET" class="grid sm:grid-cols-4 gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Exam</label>
            <select name="exam_id" required class="erp-input">
                <option value="">Select Exam</option>
                @foreach($exams as $ex)<option value="{{ $ex->id }}" @selected($selectedExam?->id === $ex->id)>{{ $ex->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Section</label>
            <select name="section_id" required class="erp-input">
                <option value="">Select Section</option>
                @foreach($sections as $s)<option value="{{ $s->id }}" @selected($selectedSection?->id === $s->id)>{{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject</label>
            <select name="subject_id" required class="erp-input">
                <option value="">Select Subject</option>
                @foreach($subjects as $sub)<option value="{{ $sub->id }}" @selected($selectedSubject?->id === $sub->id)>{{ $sub->schoolClass->name }}: {{ $sub->name }}</option>@endforeach
            </select>
        </div>
        <button class="erp-btn-primary">{{ $isReadOnly ? 'View Marks' : 'Load Sheet' }}</button>
    </form>
</div>

@if($selectedExam && $selectedSection && $selectedSubject)
    <!-- Export Toolbar -->
    <div class="flex flex-wrap justify-between items-center gap-2">
        <div class="text-xs text-gray-500">
            Showing <strong class="text-gray-800">{{ $selectedSection->name === 'None' ? $selectedSection->schoolClass->name : $selectedSection->schoolClass->name.' – '.$selectedSection->name }}</strong>
            · <strong class="text-gray-800">{{ $selectedSubject->name }}</strong>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route($marksExportRoute, ['exam_id' => $selectedExam->id, 'section_id' => $selectedSection->id, 'subject_id' => $selectedSubject->id]) }}"
               class="erp-btn-secondary text-xs">
                Export Subject Marks (.xlsx)
            </a>
            <a href="{{ route($resultsExportRoute, ['exam' => $selectedExam->id, 'section_id' => $selectedSection->id]) }}"
               class="erp-btn-secondary text-xs">
                Export Class Result Sheet (.xlsx)
            </a>
        </div>
    </div>

    @if($isReadOnly)
        <div class="erp-table-wrap">
            <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                <div class="text-sm font-bold text-gray-900">{{ $selectedExam->name }} · {{ $selectedSubject->name }} (Full: {{ $selectedSubject->full_marks }})</div>
                <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View · Entered by Teachers / Admin</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                        <tr>
                            <th class="px-4 py-2.5 text-center w-20">Serial No</th>
                            <th class="px-4 py-2.5 text-left">Student</th>
                            <th class="px-4 py-2.5 text-left">Student ID</th>
                            <th class="px-4 py-2.5 text-right w-24">Marks</th>
                            <th class="px-4 py-2.5 text-center w-28">Status</th>
                            <th class="px-4 py-2.5 text-left">Entered By</th>
                            <th class="px-4 py-2.5 text-right w-28">Result</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($students as $st)
                            @php
                                $m = $existingMarks->get($st->id);
                            @endphp
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-2.5 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2.5 font-medium text-gray-900">{{ $st->user->name }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs text-gray-600">{{ $st->student_no }}</td>
                                <td class="px-4 py-2.5 text-right font-bold tabular-nums text-gray-900">
                                    {{ $m ? $m->marks_obtained : '—' }}
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    @if($m)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ match($m->status){
                                            'approved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                            'submitted' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
                                            'returned' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                            default => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200'
                                        } }}">{{ ucfirst($m->status) }}</span>
                                    @else
                                        <span class="text-xs text-gray-400">Pending</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-xs text-gray-500">{{ $m?->enteredBy?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <a href="{{ route('results.card', [$selectedExam, $st]) }}" class="text-xs font-semibold text-amber-600 hover:underline">Result Card</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">No active students in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="erp-table-wrap">
            <form action="{{ route($storeRoute) }}" method="POST">
                @csrf
                <input type="hidden" name="exam_id" value="{{ $selectedExam->id }}">
                <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
                <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">

                <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                    <div class="text-sm font-bold text-gray-900">{{ $selectedExam->name }} · {{ $selectedSubject->name }} (Full: {{ $selectedSubject->full_marks }})</div>
                    <div class="flex flex-wrap gap-2">
                        <button name="submit_action" value="draft" class="erp-btn-secondary text-xs">Save Draft</button>
                        <button name="submit_action" value="submitted" class="rounded-lg bg-amber-500 px-3.5 py-2 text-white text-xs font-semibold hover:bg-amber-400 shadow-sm">Submit for Approval</button>
                        @if(!$isTeacher)
                            <button name="submit_action" value="approved" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">Save &amp; Approve</button>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-2.5 text-center w-20">Serial No</th>
                                <th class="px-4 py-2.5 text-left">Student</th>
                                <th class="px-4 py-2.5 text-left">Student ID</th>
                                <th class="px-4 py-2.5 text-left w-36">Marks</th>
                                <th class="px-4 py-2.5 text-center w-28">Status</th>
                                <th class="px-4 py-2.5 text-right w-28">Result</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($students as $st)
                                @php
                                    $m = $existingMarks->get($st->id);
                                @endphp
                                <tr class="hover:bg-gray-50/60">
                                    <td class="px-4 py-2.5 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-2.5 font-medium text-gray-900">{{ $st->user->name }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs text-gray-600">{{ $st->student_no }}</td>
                                    <td class="px-4 py-2.5">
                                        <input type="number" step="0.01" min="0" max="{{ $selectedSubject->full_marks }}" name="marks[{{ $st->id }}]" value="{{ $m?->marks_obtained }}"
                                               @disabled($isTeacher && $m?->status === 'approved')
                                               class="w-28 rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm disabled:bg-gray-100 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                                    </td>
                                    <td class="px-4 py-2.5 text-center">
                                        @if($m)
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ match($m->status){
                                                'approved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                                'submitted' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
                                                'returned' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                                default => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200'
                                            } }}">{{ ucfirst($m->status) }}</span>
                                        @else
                                            <span class="text-xs text-gray-400">New</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <a href="{{ route('results.card', [$selectedExam, $st]) }}" class="text-xs font-semibold text-amber-600 hover:underline">Result Card</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </form>
        </div>
    @endif
@endif
@endsection
