@extends('layouts.app')
@section('title', 'Result Card — '.$student->user->name)
@section('page_title', 'Student Result Card / Marksheet')

@section('content')
<div class="max-w-3xl mx-auto space-y-4">
    <div class="flex justify-between items-center no-print">
        <a href="javascript:history.back()" class="erp-btn-secondary text-xs">← Back</a>
        <button onclick="window.print()" class="erp-btn-primary text-xs">Print / Save PDF</button>
    </div>

    <div class="bg-white rounded-2xl border-2 border-gray-800 shadow-sm p-6 sm:p-8 space-y-6">
        <!-- School Header -->
        <div class="text-center border-b-2 border-gray-200 pb-4">
            <h1 class="text-2xl font-extrabold text-gray-900">{{ $school['school_name'] ?? 'Sunrise Model School' }}</h1>
            <p class="text-xs text-gray-500 mt-0.5">{{ $school['address'] ?? '' }} · EIIN: {{ $school['eiin'] ?? '' }} · {{ $school['phone'] ?? '' }}</p>
            <div class="inline-block mt-3 px-4 py-1 rounded-full bg-amber-50 text-amber-800 ring-1 ring-amber-300 text-xs font-bold uppercase tracking-wider">
                Academic Progress Report — {{ $exam->name }}
            </div>
        </div>

        <!-- Student Details -->
        @php
            $classLabel = $student->section->name === 'None'
                ? $student->schoolClass->name
                : $student->schoolClass->name.' – '.$student->section->name;
        @endphp
        <div class="grid sm:grid-cols-2 gap-3 text-sm bg-gray-50 rounded-xl p-4 ring-1 ring-gray-950/5">
            <div><span class="text-gray-500 text-xs block">Student Name</span><span class="font-bold text-gray-900">{{ $student->user->name }}</span></div>
            <div class="sm:text-right"><span class="text-gray-500 text-xs block">Student ID</span><span class="font-mono font-bold text-gray-900">{{ $student->student_no }}</span></div>
            <div><span class="text-gray-500 text-xs block">Class / Section</span><span class="font-semibold text-gray-800">{{ $classLabel }}</span></div>
            <div class="sm:text-right"><span class="text-gray-500 text-xs block">Academic Session</span><span class="font-semibold text-gray-800">{{ $student->academicYear->name }}</span></div>
        </div>

        @if($result)
            <!-- Result Summary Strip -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                <div class="rounded-xl p-3 {{ $result['passed'] ? 'bg-emerald-50 ring-1 ring-emerald-200' : 'bg-rose-50 ring-1 ring-rose-200' }}">
                    <div class="text-[11px] uppercase font-semibold text-gray-500">Status</div>
                    <div class="text-lg font-extrabold {{ $result['passed'] ? 'text-emerald-700' : 'text-rose-700' }}">{{ $result['passed'] ? 'PASSED' : 'FAILED' }}</div>
                </div>
                <div class="rounded-xl p-3 bg-gray-50 ring-1 ring-gray-200">
                    <div class="text-[11px] uppercase font-semibold text-gray-500">GPA</div>
                    <div class="text-lg font-extrabold text-gray-900 tabular-nums">{{ $result['gpa'] }}</div>
                </div>
                <div class="rounded-xl p-3 bg-gray-50 ring-1 ring-gray-200">
                    <div class="text-[11px] uppercase font-semibold text-gray-500">Letter Grade</div>
                    <div class="text-lg font-extrabold text-amber-700">{{ $result['letter'] }}</div>
                </div>
                <div class="rounded-xl p-3 bg-gray-50 ring-1 ring-gray-200">
                    <div class="text-[11px] uppercase font-semibold text-gray-500">Merit Rank</div>
                    <div class="text-lg font-extrabold text-gray-900 tabular-nums">#{{ $result['rank'] }}</div>
                </div>
            </div>

            <!-- Subject-wise Marks Table -->
            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-gray-100 text-xs uppercase text-gray-600 border-b border-gray-200">
                        <tr>
                            <th class="text-left px-3.5 py-2.5">Subject</th>
                            <th class="text-right px-3.5 py-2.5">Marks</th>
                            <th class="text-right px-3.5 py-2.5">Full</th>
                            <th class="text-right px-3.5 py-2.5">%</th>
                            <th class="text-center px-3.5 py-2.5">Grade</th>
                            <th class="text-right px-3.5 py-2.5">GPA</th>
                            <th class="text-center px-3.5 py-2.5">Approval</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($result['subjects'] as $sub)
                            <tr>
                                <td class="px-3.5 py-2.5 font-medium text-gray-900">{{ $sub['subject'] }} <span class="text-xs text-gray-400">({{ $sub['code'] }})</span></td>
                                <td class="px-3.5 py-2.5 text-right font-semibold tabular-nums">{{ $sub['obtained'] }}</td>
                                <td class="px-3.5 py-2.5 text-right text-gray-500 tabular-nums">{{ $sub['full'] }}</td>
                                <td class="px-3.5 py-2.5 text-right text-gray-600 tabular-nums">{{ $sub['percent'] }}%</td>
                                <td class="px-3.5 py-2.5 text-center font-bold {{ $sub['passed'] ? 'text-emerald-700' : 'text-rose-700' }}">{{ $sub['letter'] }}</td>
                                <td class="px-3.5 py-2.5 text-right tabular-nums">{{ $sub['gpa_point'] }}</td>
                                <td class="px-3.5 py-2.5 text-center text-xs text-gray-500 capitalize">{{ $sub['status'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-gray-50 border-t-2 border-gray-300 font-bold">
                        <tr>
                            <td class="px-3.5 py-2.5">Grand Total</td>
                            <td class="px-3.5 py-2.5 text-right tabular-nums">{{ $result['total_obtained'] }}</td>
                            <td class="px-3.5 py-2.5 text-right tabular-nums">{{ $result['total_full'] }}</td>
                            <td colspan="2" class="px-3.5 py-2.5 text-center">{{ $result['letter'] }}</td>
                            <td class="px-3.5 py-2.5 text-right tabular-nums">{{ $result['gpa'] }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @else
            <div class="rounded-xl bg-amber-50 ring-1 ring-amber-200 text-amber-800 px-4 py-6 text-center text-sm">
                No marks have been entered for this student in <strong>{{ $exam->name }}</strong> yet.
            </div>
        @endif

        <!-- Attendance Summary -->
        <div class="rounded-xl bg-gray-50 p-4 ring-1 ring-gray-200 flex flex-wrap justify-between items-center gap-3 text-xs">
            <div class="font-semibold text-gray-700">Attendance Summary</div>
            <div class="flex flex-wrap gap-4 tabular-nums">
                <span>Total Days: <strong>{{ $totalAtt }}</strong></span>
                <span class="text-emerald-700">Present: <strong>{{ $attendanceCounts['present'] ?? 0 }}</strong></span>
                <span class="text-rose-600">Absent: <strong>{{ $attendanceCounts['absent'] ?? 0 }}</strong></span>
                <span class="text-amber-600">Late: <strong>{{ $attendanceCounts['late'] ?? 0 }}</strong></span>
                <span>Leave: <strong>{{ $attendanceCounts['leave'] ?? 0 }}</strong></span>
                <span class="font-bold text-gray-900">Rate: {{ $attendancePct }}%</span>
            </div>
        </div>

        <!-- Signatures -->
        <div class="grid grid-cols-3 gap-6 pt-10 text-center text-xs text-gray-500">
            <div class="border-t border-gray-400 pt-2">Class Teacher</div>
            <div class="border-t border-gray-400 pt-2">Guardian Signature</div>
            <div class="border-t border-gray-400 pt-2">Headmaster / Principal</div>
        </div>
    </div>
</div>
@endsection
