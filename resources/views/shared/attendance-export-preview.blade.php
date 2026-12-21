@extends('layouts.app')
@section('title', 'Attendance Excel Preview')
@section('page_title', 'Attendance Excel Preview')

@section('content')
<div class="space-y-4">
    <!-- Top Action Bar -->
    <div class="erp-card p-4 flex flex-wrap items-center justify-between gap-3 no-print">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route($backRoute, ['section_id' => $section->id]) }}" class="erp-btn-secondary text-xs py-2 px-3">
                ← Back
            </a>
            <form method="GET" action="{{ route($exportRoute) }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="section_id" value="{{ $section->id }}">
                <input type="month" name="month" value="{{ $month }}" class="erp-input py-1.5 text-xs w-auto">
                <button type="submit" class="erp-btn-secondary text-xs py-2 px-3">Filter Month</button>
                @if($month)
                    <a href="{{ route($exportRoute, ['section_id' => $section->id]) }}" class="text-xs font-semibold text-amber-700 hover:underline">
                        Show All Dates
                    </a>
                @endif
            </form>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.print()" class="erp-btn-secondary text-xs py-2 px-3.5">
                Print
            </button>
            <a href="{{ $downloadUrl }}"
               class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-bold hover:bg-emerald-500 shadow-sm transition inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                </svg>
                <span>Download Excel (.xlsx)</span>
            </a>
        </div>
    </div>

    <!-- Summary KPI Row -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 no-print">
        <div class="erp-stat py-3">
            <div class="text-xs text-gray-500">Total Students</div>
            <div class="text-2xl font-bold text-gray-900 tabular-nums">{{ count($rows) }}</div>
        </div>
        <div class="erp-stat py-3">
            <div class="text-xs text-gray-500">Recorded Dates</div>
            <div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $dates->count() }}</div>
        </div>
        <div class="erp-stat py-3">
            <div class="text-xs text-gray-500">Avg. Attendance</div>
            <div class="text-2xl font-bold text-emerald-700 tabular-nums">{{ $totals['avg_percent'] }}%</div>
        </div>
        <div class="erp-stat py-3">
            <div class="text-xs text-gray-500">Total Marks</div>
            <div class="text-xs font-bold mt-2 flex flex-wrap gap-2">
                <span class="text-emerald-700">P: {{ $totals['present'] }}</span>
                <span class="text-rose-600">A: {{ $totals['absent'] }}</span>
                <span class="text-amber-600">L: {{ $totals['late'] }}</span>
                <span class="text-gray-600">Lv: {{ $totals['leave'] }}</span>
            </div>
        </div>
    </div>

    <!-- Sheet Preview Card -->
    <div class="erp-table-wrap overflow-hidden">
        <!-- Sheet Title Banner (Matches Excel A1 & A2) -->
        <div class="px-5 py-4 border-b border-gray-200 bg-gray-50/70 text-center">
            <h2 class="text-base sm:text-lg font-extrabold text-gray-900">{{ $schoolName }} — Total Attendance Sheet</h2>
            <p class="text-xs font-semibold text-gray-600 mt-1">
                Class: <span class="text-amber-700">{{ $label }}</span> · {{ $periodLabel }}
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs border-collapse">
                <thead>
                    <tr class="bg-amber-700 text-white uppercase tracking-wide">
                        <th class="px-3 py-2.5 text-center border-r border-amber-600 whitespace-nowrap sticky left-0 bg-amber-700 z-10 w-14">Serial</th>
                        <th class="px-3 py-2.5 text-left border-r border-amber-600 whitespace-nowrap min-w-[160px] sticky left-14 bg-amber-700 z-10">Student Name</th>
                        <th class="px-3 py-2.5 text-left border-r border-amber-600 whitespace-nowrap">Student ID</th>
                        @foreach($dates as $d)
                            <th class="px-2.5 py-2.5 text-center border-r border-amber-600 whitespace-nowrap">{{ date('d M', strtotime($d)) }}</th>
                        @endforeach
                        <th class="px-2.5 py-2.5 text-center border-r border-amber-600 whitespace-nowrap">Present</th>
                        <th class="px-2.5 py-2.5 text-center border-r border-amber-600 whitespace-nowrap">Absent</th>
                        <th class="px-2.5 py-2.5 text-center border-r border-amber-600 whitespace-nowrap">Late</th>
                        <th class="px-2.5 py-2.5 text-center border-r border-amber-600 whitespace-nowrap">Leave</th>
                        <th class="px-2.5 py-2.5 text-center border-r border-amber-600 whitespace-nowrap">Total</th>
                        <th class="px-3 py-2.5 text-center whitespace-nowrap">Attendance %</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 bg-white">
                    @forelse($rows as $row)
                        <tr class="hover:bg-amber-50/40">
                            <td class="px-3 py-2 text-center font-bold text-gray-700 border-r border-gray-100 tabular-nums sticky left-0 bg-white">{{ $row['serial'] }}</td>
                            <td class="px-3 py-2 font-semibold text-gray-900 border-r border-gray-100 whitespace-nowrap sticky left-14 bg-white">{{ $row['name'] }}</td>
                            <td class="px-3 py-2 font-mono text-gray-600 border-r border-gray-100 whitespace-nowrap">{{ $row['student_no'] }}</td>
                            @foreach($dates as $d)
                                @php
                                    $cell = $row['cells'][$d];
                                    $badgeClass = match ($cell['status']) {
                                        'present' => 'bg-emerald-50 text-emerald-700 font-bold',
                                        'absent' => 'bg-rose-50 text-rose-700 font-bold',
                                        'late' => 'bg-amber-50 text-amber-700 font-bold',
                                        'leave' => 'bg-gray-100 text-gray-700 font-bold',
                                        default => 'text-gray-300',
                                    };
                                @endphp
                                <td class="px-2 py-2 text-center border-r border-gray-100 {{ $badgeClass }}">{{ $cell['short'] }}</td>
                            @endforeach
                            <td class="px-2.5 py-2 text-center font-bold text-emerald-700 border-r border-gray-100 tabular-nums">{{ $row['present'] }}</td>
                            <td class="px-2.5 py-2 text-center font-bold text-rose-600 border-r border-gray-100 tabular-nums">{{ $row['absent'] }}</td>
                            <td class="px-2.5 py-2 text-center font-bold text-amber-600 border-r border-gray-100 tabular-nums">{{ $row['late'] }}</td>
                            <td class="px-2.5 py-2 text-center font-bold text-gray-700 border-r border-gray-100 tabular-nums">{{ $row['leave'] }}</td>
                            <td class="px-2.5 py-2 text-center font-semibold text-gray-800 border-r border-gray-100 tabular-nums">{{ $row['total_days'] }}</td>
                            <td class="px-3 py-2 text-center font-extrabold tabular-nums {{ $row['percent'] >= 75 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $row['percent'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 9 + $dates->count() }}" class="px-4 py-10 text-center text-gray-400">
                                No active students found for this class.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-3 border-t border-gray-100 bg-gray-50/70 flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-500 no-print">
            <div>Legend: <strong class="text-emerald-700">P</strong> = Present · <strong class="text-rose-600">A</strong> = Absent · <strong class="text-amber-600">L</strong> = Late · <strong class="text-gray-700">Lv</strong> = Leave</div>
            <div>ডাউনলোড করলে ঠিক এই ফরম্যাটেই <strong>.xlsx</strong> ফাইল সেভ হবে।</div>
        </div>
    </div>
</div>
@endsection
