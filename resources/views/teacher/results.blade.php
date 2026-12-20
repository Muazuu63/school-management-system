@extends('layouts.app')
@section('title', 'Results & Merit List')
@section('page_title', 'Class Results & Merit List')

@section('content')
<div class="erp-card p-5">
    <form action="{{ route('teacher.results') }}" method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Exam</label>
            <select name="exam_id" required class="erp-input min-w-[200px]">
                <option value="">Select Exam</option>
                @foreach($exams as $ex)
                    <option value="{{ $ex->id }}" @selected($selectedExam?->id === $ex->id)>{{ $ex->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section</label>
            <select name="section_id" required class="erp-input min-w-[180px]">
                <option value="">Select Section</option>
                @foreach($sections as $sec)
                    @php
                        $secLabel = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                    @endphp
                    <option value="{{ $sec->id }}" @selected($selectedSection?->id === $sec->id)>{{ $secLabel }}</option>
                @endforeach
            </select>
        </div>
        <button class="erp-btn-primary">View Results</button>
        @if($selectedExam && $selectedSection)
            <a href="{{ route('teacher.exports.results', ['exam' => $selectedExam->id, 'section_id' => $selectedSection->id]) }}" class="erp-btn-secondary">Export Result Sheet (.xlsx)</a>
        @endif
    </form>
</div>

@if($selectedExam && $selectedSection)
    @php
        $classLabel = $selectedSection->name === 'None'
            ? $selectedSection->schoolClass->name
            : $selectedSection->schoolClass->name.' – '.$selectedSection->name;
    @endphp
    <div class="erp-table-wrap">
        <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
            <div class="font-bold text-gray-900 text-sm">{{ $selectedExam->name }} · {{ $classLabel }}</div>
            <span class="text-xs text-gray-500">{{ count($rows) }} student(s) with marks</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                    <tr>
                        <th class="text-center px-4 py-2.5 w-16">Rank</th>
                        <th class="text-left px-4 py-2.5">Student</th>
                        <th class="text-left px-4 py-2.5">Student ID</th>
                        <th class="text-right px-4 py-2.5">Total</th>
                        <th class="text-center px-4 py-2.5">GPA</th>
                        <th class="text-center px-4 py-2.5">Status</th>
                        <th class="text-right px-4 py-2.5">Result Card</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3 text-center font-bold text-amber-700 tabular-nums">#{{ $row['rank'] }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $row['student']->user->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row['student']->student_no }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['total_obtained'] }} / {{ $row['total_full'] }}</td>
                            <td class="px-4 py-3 text-center font-bold tabular-nums">{{ $row['gpa'] }} ({{ $row['letter'] }})</td>
                            <td class="px-4 py-3 text-center">
                                <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $row['passed'] ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' }}">
                                    {{ $row['passed'] ? 'Passed' : 'Failed' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('results.card', [$selectedExam, $row['student']]) }}" class="text-xs font-semibold text-amber-600 hover:underline">View Card →</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">No marks entered for this exam and section yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
