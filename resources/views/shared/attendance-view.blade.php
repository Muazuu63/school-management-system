@extends('layouts.app')
@section('title', 'View Attendance')
@section('page_title', 'View Attendance (Monthly)')

@section('content')
@php
    $viewRoute = $isTeacher ? 'teacher.attendance.view' : 'admin.attendance.view';
    $takeRoute = $isTeacher ? 'teacher.attendance' : 'admin.attendance';
    $exportRoute = $isTeacher ? 'teacher.exports.attendance' : 'admin.exports.attendance';
    $monthLabel = date('F Y', strtotime($month.'-01'));
@endphp

@if(! $selectedSection)
    <!-- Step 1: Class-wise Monthly Attendance Summary Cards -->
    <div class="space-y-4">
        <div class="erp-card p-4 flex flex-wrap items-end justify-between gap-3">
            <form action="{{ route($viewRoute) }}" method="GET" class="flex flex-wrap items-end gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Select Month</label>
                    <input type="month" name="month" value="{{ $month }}" class="erp-input">
                </div>
                <button type="submit" class="erp-btn-primary">Show Month</button>
            </form>
            <div class="text-xs text-gray-500">
                Showing: <strong class="text-gray-800">{{ $monthLabel }}</strong> · Click a class to view full monthly attendance.
            </div>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($sections as $sec)
                @php
                    $label = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                    $stats = $monthlySummary[$sec->id] ?? ['sessions' => 0, 'present' => 0, 'absent' => 0, 'late' => 0, 'leave' => 0, 'rate' => null];
                @endphp
                <a href="{{ route($viewRoute, ['section_id' => $sec->id, 'month' => $month]) }}"
                   class="erp-card p-5 space-y-3 hover:ring-2 hover:ring-amber-400 transition group">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold text-gray-900 group-hover:text-amber-700 transition truncate">{{ $label }}</h2>
                            <div class="text-xs text-gray-500 mt-0.5">{{ $sec->students_count }} active student(s)</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold tabular-nums {{ $stats['rate'] === null ? 'bg-gray-100 text-gray-500' : ($stats['rate'] < 75 ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200') }}">
                            {{ $stats['rate'] !== null ? $stats['rate'].'%' : 'No Data' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 text-center text-xs">
                        <div>
                            <div class="font-bold text-gray-900 text-sm tabular-nums">{{ $stats['sessions'] }}</div>
                            <div class="text-[10px] text-gray-400 uppercase">Sessions</div>
                        </div>
                        <div>
                            <div class="font-bold text-emerald-700 text-sm tabular-nums">{{ $stats['present'] }}</div>
                            <div class="text-[10px] text-gray-400 uppercase">Present</div>
                        </div>
                        <div>
                            <div class="font-bold text-rose-600 text-sm tabular-nums">{{ $stats['absent'] }}</div>
                            <div class="text-[10px] text-gray-400 uppercase">Absent</div>
                        </div>
                    </div>

                    <div class="text-xs font-semibold text-amber-600 pt-1">
                        View {{ $monthLabel }} Attendance →
                    </div>
                </a>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 erp-card p-10 text-center text-gray-400 text-sm">
                    No classes found.
                </div>
            @endforelse
        </div>
    </div>
@else
    <!-- Step 2: Class-wise Monthly Attendance Matrix -->
    @php
        $classLabel = $selectedSection->name === 'None'
            ? $selectedSection->schoolClass->name
            : $selectedSection->schoolClass->name.' – '.$selectedSection->name;
        $shortMap = ['present' => 'P', 'absent' => 'A', 'late' => 'L', 'leave' => 'Lv'];
    @endphp
    <div class="space-y-4">
        <div class="erp-card p-4 no-print">
            <form action="{{ route($viewRoute) }}" method="GET" class="flex flex-wrap gap-3 items-end justify-between">
                <div class="flex flex-wrap gap-3 items-end">
                    <a href="{{ route($viewRoute, ['month' => $month]) }}" class="erp-btn-secondary text-xs py-2">← All Classes</a>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section</label>
                        <select name="section_id" class="erp-input min-w-[180px]" onchange="this.form.submit()">
                            @foreach($sections as $sec)
                                @php
                                    $secLabel = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                                @endphp
                                <option value="{{ $sec->id }}" @selected($selectedSection->id === $sec->id)>{{ $secLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Month</label>
                        <input type="month" name="month" value="{{ $month }}" class="erp-input">
                    </div>
                    <button type="submit" class="erp-btn-primary text-xs py-2">Load Month</button>
                </div>

                <div class="flex flex-wrap gap-2">
                    @if($canTakeAttendance)
                        <a href="{{ route($takeRoute, ['section_id' => $selectedSection->id, 'mode' => 'take']) }}" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
                            Take Attendance
                        </a>
                    @endif
                    <a href="{{ route($exportRoute, ['section_id' => $selectedSection->id, 'month' => $month]) }}" class="erp-btn-secondary text-xs py-2">Export Excel</a>
                    <button type="button" onclick="window.print()" class="erp-btn-secondary text-xs py-2">Print</button>
                </div>
            </form>
        </div>

        <div class="erp-table-wrap">
            <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2">
                <div>
                    <h2 class="font-bold text-gray-900 text-sm">{{ $classLabel }} — Monthly Attendance ({{ $monthLabel }})</h2>
                    <div class="text-xs text-gray-500 mt-0.5">{{ $students->count() }} student(s) · {{ count($sessionColumns) }} session(s) recorded</div>
                </div>
                <div class="text-xs text-gray-500">
                    Legend: <strong class="text-emerald-700">P</strong>=Present · <strong class="text-rose-600">A</strong>=Absent · <strong class="text-amber-600">L</strong>=Late · <strong>Lv</strong>=Leave
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead class="bg-gray-50/80 uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-3 py-2.5 text-center w-12">Serial</th>
                            <th class="px-3 py-2.5 text-left min-w-[160px]">Student</th>
                            <th class="px-3 py-2.5 text-left">Student ID</th>
                            @foreach($sessionColumns as $col)
                                <th class="px-2 py-2 text-center whitespace-nowrap border-l border-gray-100">
                                    <a href="{{ route($takeRoute, array_filter(['section_id' => $selectedSection->id, 'date' => $col['date'], 'time' => $col['time'], 'subject_id' => $col['subject_id']])) }}"
                                       title="Open {{ $col['day_label'] }} ({{ $col['time_label'] }}{{ $col['subject_name'] ? ' · '.$col['subject_name'] : '' }})"
                                       class="hover:text-amber-600 transition block">
                                        <div class="font-bold">{{ $col['day_short'] }}</div>
                                        @if($col['show_time'])
                                            <div class="text-[9px] font-medium text-amber-600 normal-case">{{ $col['time_label'] }}</div>
                                        @endif
                                        @if($col['subject_name'])
                                            <div class="text-[9px] font-medium text-gray-500 normal-case max-w-[70px] truncate mx-auto">{{ $col['subject_name'] }}</div>
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                            <th class="px-2 py-2.5 text-center text-emerald-700 border-l border-gray-200">P</th>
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
                                @foreach($sessionColumns as $col)
                                    @php
                                        $status = $matrix[$st->id][$col['key']] ?? null;
                                        if ($status && isset($c[$status])) {
                                            $c[$status]++;
                                        }
                                    @endphp
                                    <td class="px-2 py-2.5 text-center border-l border-gray-50 font-bold {{ match($status){ 'present' => 'text-emerald-700', 'absent' => 'text-rose-600', 'late' => 'text-amber-600', default => 'text-gray-300' } }}">
                                        {{ $status ? ($shortMap[$status] ?? '-') : '-' }}
                                    </td>
                                @endforeach
                                @php
                                    $totalSessions = array_sum($c);
                                    $pct = $totalSessions > 0 ? round((($c['present'] + $c['late']) / $totalSessions) * 100, 1) : 0;
                                @endphp
                                <td class="px-2 py-2.5 text-center font-semibold text-emerald-700 tabular-nums border-l border-gray-100">{{ $c['present'] }}</td>
                                <td class="px-2 py-2.5 text-center font-semibold text-rose-600 tabular-nums">{{ $c['absent'] }}</td>
                                <td class="px-2 py-2.5 text-center font-semibold text-amber-600 tabular-nums">{{ $c['late'] }}</td>
                                <td class="px-2 py-2.5 text-center tabular-nums">{{ $c['leave'] }}</td>
                                <td class="px-3 py-2.5 text-right font-bold tabular-nums {{ $pct < 75 && $totalSessions > 0 ? 'text-rose-600' : 'text-gray-900' }}">{{ $totalSessions > 0 ? $pct.'%' : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-4 py-8 text-center text-gray-400">No active students in this class.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif
@endsection
