@extends('layouts.app')
@section('title', 'Exam Schedule')
@section('page_title', 'Examination Schedule')

@section('content')
@if(! $selectedClass)
    <!-- Step 1: Class-wise Cards -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900">Select a Class to View Exam Schedule</h2>
            <span class="text-xs text-gray-500">{{ $classes->count() }} class(es)</span>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($classes as $cls)
                @php
                    $subCount = $subjectCountByClass->get($cls->id, 0);
                    $secNames = $sectionsByClass->get($cls->id, collect())
                        ->map(fn ($s) => $s->name === 'None' ? 'No Section' : 'Sec '.$s->name)
                        ->join(', ');
                @endphp
                <a href="{{ route('teacher.exams', ['class_id' => $cls->id]) }}"
                   class="erp-card p-5 hover:ring-2 hover:ring-amber-400 transition group flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <div class="text-lg font-bold text-gray-900 group-hover:text-amber-700 transition truncate">{{ $cls->name }}</div>
                        <div class="text-xs text-gray-500 mt-1 truncate">{{ $secNames ?: 'Assigned' }} · {{ $subCount }} subject(s)</div>
                        <div class="text-xs font-medium text-amber-600 mt-1.5">Click to view exam schedule →</div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $exams->count() }}</div>
                        <div class="text-[11px] font-medium text-gray-400">exam(s)</div>
                    </div>
                </a>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 erp-card p-10 text-center text-gray-400 text-sm">
                    No classes assigned yet.
                </div>
            @endforelse
        </div>
    </div>
@else
    <!-- Step 2: Class-wise Exam Schedule -->
    <div class="space-y-4">
        <div class="erp-card p-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('teacher.exams') }}" class="erp-btn-secondary text-xs py-1.5 px-3">← All Classes</a>
                <div>
                    <h2 class="font-bold text-gray-900 text-sm">{{ $selectedClass->name }} — Exam Schedule</h2>
                    <div class="text-xs text-gray-500">{{ $exams->count() }} exam(s) · {{ $classSubjects->count() }} subject(s)</div>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('teacher.subjects', ['class_id' => $selectedClass->id]) }}" class="erp-btn-secondary text-xs">View Subjects</a>
                @if($firstSection)
                    <a href="{{ route('teacher.students', ['section_id' => $firstSection->id]) }}" class="erp-btn-secondary text-xs">View Students</a>
                @endif
            </div>
        </div>

        @if($classSubjects->isNotEmpty())
            <div class="erp-card px-5 py-3 flex flex-wrap items-center gap-2 text-xs">
                <span class="font-semibold text-gray-500 uppercase mr-1">Subjects:</span>
                @foreach($classSubjects as $sub)
                    <span class="px-2.5 py-1 rounded-md bg-gray-100 text-gray-700 font-medium">
                        {{ $sub->name }} <span class="text-gray-400">({{ (float) $sub->full_marks }})</span>
                    </span>
                @endforeach
            </div>
        @endif

        <div class="erp-table-wrap">
            <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
                <h3 class="font-semibold text-gray-900 text-sm">Examinations ({{ $exams->count() }})</h3>
                <span class="text-xs text-gray-500">Read-Only Schedule</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                        <tr>
                            <th class="text-left px-4 py-2.5">Exam Name</th>
                            <th class="text-left px-4 py-2.5">Session</th>
                            <th class="text-left px-4 py-2.5">Dates</th>
                            <th class="text-center px-4 py-2.5">Status</th>
                            <th class="text-right px-4 py-2.5">Actions for {{ $selectedClass->name }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($exams as $exam)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-3 font-semibold text-gray-900">
                                    {{ $exam->name }}
                                    @if($exam->term)<div class="text-xs font-normal text-gray-500">{{ $exam->term }} Term</div>@endif
                                </td>
                                <td class="px-4 py-3 text-gray-600">{{ $exam->academicYear?->name }}</td>
                                <td class="px-4 py-3 text-xs text-gray-600">{{ $exam->starts_on->format('d M') }} – {{ $exam->ends_on->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $exam->is_published ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">
                                        {{ $exam->is_published ? 'Published' : 'Upcoming / Draft' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                    <a href="{{ route('teacher.marks', array_filter(['exam_id' => $exam->id, 'section_id' => $firstSection?->id])) }}"
                                       class="text-xs font-semibold text-amber-600 hover:underline">Enter Marks</a>
                                    <a href="{{ route('teacher.results', array_filter(['exam_id' => $exam->id, 'section_id' => $firstSection?->id])) }}"
                                       class="text-xs font-semibold text-gray-700 hover:underline">Results</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No exams scheduled yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
