@extends('layouts.app')
@section('title', 'Student Dashboard')
@section('page_title', 'Student Portal')

@section('content')
@if($student)
<div class="erp-card p-6 bg-gradient-to-r from-gray-900 to-gray-800 text-white flex flex-wrap justify-between items-center gap-4 border-0">
    <div>
        <div class="text-xs uppercase tracking-wider text-amber-400 font-semibold">Student Account</div>
        <h2 class="text-2xl font-bold mt-0.5">{{ auth()->user()->name }}</h2>
        <div class="text-sm text-gray-300 mt-1">
            ID: {{ $student->student_no }} · {{ $student->schoolClass->name }} ({{ $student->section->name }}) · Roll {{ $student->roll }}
        </div>
    </div>
    <a href="{{ route('students.id-card', $student) }}" class="erp-btn-primary text-xs">Print ID Card</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Present Days</div>
        <div class="text-3xl font-bold text-emerald-700 tabular-nums mt-2">{{ $attendanceSummary['present'] ?? 0 }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Absent Days</div>
        <div class="text-3xl font-bold text-rose-600 tabular-nums mt-2">{{ $attendanceSummary['absent'] ?? 0 }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Latest GPA</div>
        <div class="text-3xl font-bold text-gray-900 tabular-nums mt-2">{{ $latestResult ? $latestResult['gpa'] : '—' }}</div>
        <div class="text-xs text-amber-600 font-medium mt-1 flex items-center justify-between gap-2">
            <span>{{ $latestResult ? "Rank #{$latestResult['rank']} ({$latestResult['letter']})" : 'No published result' }}</span>
            @if($latestExam && $latestResult)
                <a href="{{ route('results.card', [$latestExam, $student]) }}" class="underline font-semibold">Result Card</a>
            @endif
        </div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Total Fee Due</div>
        @php($totalDue = $invoices->where('status', '!=', 'paid')->reduce(fn($c, $i) => bcadd($c, $i->dueAmount(), 2), '0.00'))
        <div class="text-2xl font-bold tabular-nums {{ bccomp($totalDue, '0.00', 2) > 0 ? 'text-rose-600' : 'text-emerald-700' }} mt-2">{{ \App\Support\Money::format($totalDue) }}</div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="erp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
            <h3 class="font-semibold text-gray-900 text-sm">Today's Routine ({{ now()->format('l') }})</h3>
            <a href="{{ route('student.timetable') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-500">Full weekly →</a>
        </div>
        <div class="divide-y divide-gray-100 text-sm">
            @forelse($todayRoutine as $r)
                <div class="px-5 py-3 flex justify-between items-center">
                    <div><div class="font-semibold text-gray-900">{{ $r->subject->name }}</div><div class="text-xs text-gray-500">{{ $r->employee->user->name }} {{ $r->room ? '· Room '.$r->room : '' }}</div></div>
                    <span class="text-xs font-semibold text-amber-700 bg-amber-50 ring-1 ring-amber-200 px-2 py-0.5 rounded-md">{{ $r->start_time }}–{{ $r->end_time }}</span>
                </div>
            @empty
                <div class="text-center py-8 text-gray-400">No classes scheduled today.</div>
            @endforelse
        </div>
    </div>

    <div class="erp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 font-semibold text-gray-900 text-sm">My Fee Invoices</div>
        <div class="divide-y divide-gray-100 text-sm">
            @forelse($invoices as $inv)
                <div class="px-5 py-3 flex justify-between items-center">
                    <div>
                        <div class="font-semibold text-gray-900">{{ $inv->title }} <span class="text-xs text-gray-400">({{ $inv->period }})</span></div>
                        <div class="text-xs text-gray-500">Due: {{ \App\Support\Money::format($inv->dueAmount()) }} · {{ $inv->invoice_no }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $inv->status === 'paid' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' }}">{{ ucfirst($inv->status) }}</span>
                        @if($inv->payments->first())
                            <a href="{{ route('receipts.show', $inv->payments->first()) }}" class="text-xs text-amber-600 font-semibold hover:underline">Receipt</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-8 text-gray-400">No invoices yet.</div>
            @endforelse
        </div>
    </div>
</div>
@else
    <div class="erp-card p-8 text-center text-gray-500">Student profile not linked to this account yet.</div>
@endif
@endsection
