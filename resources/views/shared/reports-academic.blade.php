@extends('layouts.app')
@section('title', 'Academic Report')
@section('page_title', 'Academic Performance Report')

@section('content')
@php
    $filterRoute = $isTeacher ? 'teacher.reports.academic' : 'admin.reports.academic';
    $exportRoute = $isTeacher ? 'teacher.exports.results' : 'admin.exports.results';
@endphp

<div class="erp-card p-5 no-print">
    <form action="{{ route($filterRoute) }}" method="GET" class="flex flex-wrap gap-3 items-end">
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
        <button class="erp-btn-primary">Generate Report</button>
        @if($selectedExam && $selectedSection)
            <a href="{{ route($exportRoute, ['exam' => $selectedExam->id, 'section_id' => $selectedSection->id]) }}" class="erp-btn-secondary">Export Excel (.xlsx)</a>
            <button type="button" onclick="window.print()" class="erp-btn-secondary">Print</button>
        @endif
    </form>
</div>

@if($selectedExam && $selectedSection && $summary)
    @php
        $classLabel = $selectedSection->name === 'None'
            ? $selectedSection->schoolClass->name
            : $selectedSection->schoolClass->name.' – '.$selectedSection->name;
    @endphp

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="erp-stat py-3.5">
            <div class="text-xs text-gray-500">Evaluated</div>
            <div class="text-2xl font-bold text-gray-900 tabular-nums mt-1">{{ $summary['evaluated'] }}</div>
        </div>
        <div class="erp-stat py-3.5">
            <div class="text-xs text-gray-500">Pass Rate</div>
            <div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">{{ $summary['pass_rate'] }}%</div>
            <div class="text-[11px] text-gray-500">Pass: {{ $summary['passed'] }} · Fail: {{ $summary['failed'] }}</div>
        </div>
        <div class="erp-stat py-3.5">
            <div class="text-xs text-gray-500">Average GPA</div>
            <div class="text-2xl font-bold text-amber-700 tabular-nums mt-1">{{ $summary['avg_gpa'] }}</div>
        </div>
        <div class="erp-stat py-3.5 lg:col-span-2">
            <div class="text-xs text-gray-500">Top Performer</div>
            <div class="text-lg font-bold text-gray-900 truncate mt-1">{{ $summary['topper_name'] }}</div>
            <div class="text-xs text-emerald-700 font-semibold">GPA {{ $summary['topper_gpa'] }}</div>
        </div>
    </div>

    <!-- Subject-wise Breakdown -->
    @if(!empty($subjectStats))
        <div class="erp-table-wrap">
            <div class="px-5 py-3.5 border-b border-gray-100 font-semibold text-gray-900 text-sm">
                Subject-wise Performance — {{ $selectedExam->name }} ({{ $classLabel }})
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                        <tr>
                            <th class="text-left px-4 py-2.5">Subject</th>
                            <th class="text-center px-4 py-2.5">Appeared</th>
                            <th class="text-center px-4 py-2.5">Passed</th>
                            <th class="text-center px-4 py-2.5">Failed</th>
                            <th class="text-right px-4 py-2.5">Avg</th>
                            <th class="text-right px-4 py-2.5">High / Low</th>
                            <th class="text-right px-4 py-2.5">Pass %</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($subjectStats as $ss)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-2.5 font-medium text-gray-900">{{ $ss['name'] }} <span class="text-xs text-gray-400 font-mono">({{ $ss['code'] }})</span></td>
                                <td class="px-4 py-2.5 text-center tabular-nums">{{ $ss['appeared'] }}</td>
                                <td class="px-4 py-2.5 text-center font-semibold text-emerald-700 tabular-nums">{{ $ss['passed'] }}</td>
                                <td class="px-4 py-2.5 text-center font-semibold text-rose-600 tabular-nums">{{ $ss['failed'] }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold tabular-nums">{{ $ss['avg'] }}</td>
                                <td class="px-4 py-2.5 text-right text-xs text-gray-600 tabular-nums">{{ $ss['highest'] }} / {{ $ss['lowest'] }}</td>
                                <td class="px-4 py-2.5 text-right font-bold tabular-nums {{ $ss['pass_rate'] < 70 ? 'text-rose-600' : 'text-emerald-700' }}">{{ $ss['pass_rate'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Student Performance Table -->
    <div class="erp-table-wrap">
        <div class="px-5 py-3.5 border-b border-gray-100 font-semibold text-gray-900 text-sm">
            Student Academic &amp; Attendance Performance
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
                        <th class="text-center px-4 py-2.5">Attendance</th>
                        <th class="text-center px-4 py-2.5">Standing</th>
                        <th class="text-right px-4 py-2.5 no-print">Result</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($rows as $row)
                        @php
                            $attPct = $attendancePctByStudent[$row['student']->id] ?? null;
                            $atRisk = ! $row['passed'] || ($attPct !== null && $attPct < 75);
                        @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3 text-center font-bold text-amber-700 tabular-nums">#{{ $row['rank'] }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $row['student']->user->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $row['student']->student_no }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $row['total_obtained'] }} / {{ $row['total_full'] }}</td>
                            <td class="px-4 py-3 text-center font-bold tabular-nums">{{ $row['gpa'] }} ({{ $row['letter'] }})</td>
                            <td class="px-4 py-3 text-center font-semibold tabular-nums {{ $attPct !== null && $attPct < 75 ? 'text-rose-600' : 'text-gray-700' }}">
                                {{ $attPct !== null ? $attPct.'%' : '—' }}
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if($atRisk)
                                    <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 ring-1 ring-rose-200">Needs Support</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">On Track</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right no-print">
                                <a href="{{ route('results.card', [$selectedExam, $row['student']]) }}" class="text-xs font-semibold text-amber-600 hover:underline">Result Card</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-8 text-center text-gray-400">No marks entered for this exam and section yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
