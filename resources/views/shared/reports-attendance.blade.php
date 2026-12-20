@extends('layouts.app')
@section('title', 'Attendance Report')
@section('page_title', 'Attendance Report')

@section('content')
@php
    $filterRoute = $isTeacher ? 'teacher.attendance.report' : 'admin.reports.attendance';
    $exportRoute = $isTeacher ? 'teacher.exports.attendance' : 'admin.exports.attendance';
    $takeRoute = $isTeacher ? 'teacher.attendance' : 'admin.attendance';
@endphp

<div class="erp-card p-5 no-print">
    <form action="{{ route($filterRoute) }}" method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section</label>
            <select name="section_id" required class="erp-input min-w-[200px]">
                <option value="">Select section</option>
                @foreach($sections as $sec)
                    @php
                        $secLabel = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                    @endphp
                    <option value="{{ $sec->id }}" @selected($selectedSection?->id === $sec->id)>{{ $secLabel }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Month</label>
            <input type="month" name="month" value="{{ $month }}" class="erp-input">
        </div>
        <button class="erp-btn-primary">Load Report</button>
        @if($canTakeAttendance)
            <a href="{{ route($takeRoute, $selectedSection ? ['section_id' => $selectedSection->id, 'mode' => 'take'] : []) }}" class="erp-btn-secondary">Take Attendance</a>
        @endif
        @if($selectedSection)
            <a href="{{ route($exportRoute, ['section_id' => $selectedSection->id, 'month' => $month]) }}" class="erp-btn-secondary">Export Monthly (.xlsx)</a>
            <a href="{{ route($exportRoute, ['section_id' => $selectedSection->id]) }}" class="erp-btn-secondary">Export Total (.xlsx)</a>
            <button type="button" onclick="window.print()" class="erp-btn-secondary">Print</button>
        @endif
    </form>
</div>

@if($selectedSection)
    @php
        $classLabel = $selectedSection->name === 'None'
            ? $selectedSection->schoolClass->name
            : $selectedSection->schoolClass->name.' – '.$selectedSection->name;
        $shortMap = ['present' => 'P', 'absent' => 'A', 'late' => 'L', 'leave' => 'Lv'];
    @endphp
    <div class="erp-table-wrap">
        <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2">
            <div class="font-bold text-gray-900 text-sm">{{ $classLabel }} · Month: {{ $month }}</div>
            <div class="text-xs text-gray-500">Legend: <strong class="text-emerald-700">P</strong>=Present · <strong class="text-rose-600">A</strong>=Absent · <strong class="text-amber-600">L</strong>=Late · <strong>Lv</strong>=Leave</div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead class="bg-gray-50/80 uppercase text-gray-500 border-b border-gray-100">
                    <tr>
                        <th class="px-3 py-2.5 text-center w-14">Serial</th>
                        <th class="px-3 py-2.5 text-left">Student</th>
                        <th class="px-3 py-2.5 text-left">Student ID</th>
                        @foreach($dates as $d)
                            <th class="px-2 py-2.5 text-center">{{ date('d', strtotime($d)) }}</th>
                        @endforeach
                        <th class="px-2 py-2.5 text-center text-emerald-700">P</th>
                        <th class="px-2 py-2.5 text-center text-rose-600">A</th>
                        <th class="px-2 py-2.5 text-center text-amber-600">L</th>
                        <th class="px-2 py-2.5 text-center">Lv</th>
                        <th class="px-3 py-2.5 text-right">Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($students as $st)
                        @php
                            $c = ['present' => 0, 'absent' => 0, 'late' => 0, 'leave' => 0];
                        @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-3 py-2.5 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-3 py-2.5 font-medium text-gray-900 whitespace-nowrap">{{ $st->user->name }}</td>
                            <td class="px-3 py-2.5 font-mono text-gray-600">{{ $st->student_no }}</td>
                            @foreach($dates as $d)
                                @php
                                    $status = $matrix[$st->id][$d] ?? null;
                                    if ($status && isset($c[$status])) {
                                        $c[$status]++;
                                    }
                                @endphp
                                <td class="px-2 py-2.5 text-center font-bold {{ match($status){ 'present' => 'text-emerald-700', 'absent' => 'text-rose-600', 'late' => 'text-amber-600', default => 'text-gray-400' } }}">
                                    {{ $status ? ($shortMap[$status] ?? '-') : '-' }}
                                </td>
                            @endforeach
                            @php
                                $totalDays = array_sum($c);
                                $pct = $totalDays > 0 ? round((($c['present'] + $c['late']) / $totalDays) * 100, 1) : 0;
                            @endphp
                            <td class="px-2 py-2.5 text-center font-semibold text-emerald-700 tabular-nums">{{ $c['present'] }}</td>
                            <td class="px-2 py-2.5 text-center font-semibold text-rose-600 tabular-nums">{{ $c['absent'] }}</td>
                            <td class="px-2 py-2.5 text-center font-semibold text-amber-600 tabular-nums">{{ $c['late'] }}</td>
                            <td class="px-2 py-2.5 text-center tabular-nums">{{ $c['leave'] }}</td>
                            <td class="px-3 py-2.5 text-right font-bold tabular-nums {{ $pct < 75 && $totalDays > 0 ? 'text-rose-600' : 'text-gray-900' }}">{{ $pct }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-8 text-center text-gray-400">No students found in this section.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
