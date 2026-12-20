@extends('layouts.app')
@section('title', 'Student Dashboard')
@section('page_title', 'Student Portal')

@section('content')
@if($student)
<div class="bg-gradient-to-r from-indigo-700 to-emerald-600 text-white rounded-2xl p-6 flex flex-wrap justify-between items-center gap-4">
    <div>
        <div class="text-xs uppercase tracking-wider text-indigo-100">Welcome back</div>
        <h2 class="text-2xl font-extrabold mt-0.5">{{ auth()->user()->name }}</h2>
        <div class="text-sm text-indigo-100 mt-1">
            ID: {{ $student->student_no }} · {{ $student->schoolClass->name }} ({{ $student->section->name }}) · Roll {{ $student->roll }}
        </div>
    </div>
    <a href="{{ route('students.id-card', $student) }}" class="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 border border-white/30 text-sm font-semibold">Print ID Card</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Present Days</div>
        <div class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $attendanceSummary['present'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Absent Days</div>
        <div class="text-3xl font-extrabold text-rose-600 mt-1">{{ $attendanceSummary['absent'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Latest GPA</div>
        <div class="text-3xl font-extrabold text-indigo-700 mt-1">{{ $latestResult ? $latestResult['gpa'] : '—' }}</div>
        <div class="text-[11px] text-slate-500">{{ $latestResult ? "Rank #{$latestResult['rank']} ({$latestResult['letter']})" : 'No published result' }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Total Fee Due</div>
        @php($totalDue = $invoices->where('status', '!=', 'paid')->reduce(fn($c, $i) => bcadd($c, $i->dueAmount(), 2), '0.00'))
        <div class="text-2xl font-extrabold {{ bccomp($totalDue, '0.00', 2) > 0 ? 'text-rose-600' : 'text-emerald-700' }} mt-1">{{ \App\Support\Money::format($totalDue) }}</div>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex justify-between items-center mb-3">
            <h3 class="font-bold text-slate-900">Today's Routine ({{ now()->format('l') }})</h3>
            <a href="{{ route('student.timetable') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Full weekly</a>
        </div>
        <div class="space-y-2 text-sm">
            @forelse($todayRoutine as $r)
                <div class="flex justify-between border border-slate-100 rounded-xl px-3.5 py-2.5">
                    <div><div class="font-semibold">{{ $r->subject->name }}</div><div class="text-xs text-slate-500">{{ $r->employee->user->name }} {{ $r->room ? '· Room '.$r->room : '' }}</div></div>
                    <span class="text-xs font-semibold text-indigo-700">{{ $r->start_time }}–{{ $r->end_time }}</span>
                </div>
            @empty
                <div class="text-center py-6 text-slate-400">No classes scheduled today.</div>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h3 class="font-bold text-slate-900 mb-3">My Fee Invoices</h3>
        <div class="space-y-2 text-sm">
            @forelse($invoices as $inv)
                <div class="flex justify-between items-center border border-slate-100 rounded-xl px-3.5 py-2.5">
                    <div>
                        <div class="font-semibold">{{ $inv->title }} <span class="text-xs text-slate-400">({{ $inv->period }})</span></div>
                        <div class="text-xs text-slate-500">Due: {{ \App\Support\Money::format($inv->dueAmount()) }} · {{ $inv->invoice_no }}</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $inv->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">{{ ucfirst($inv->status) }}</span>
                        @if($inv->payments->first())
                            <a href="{{ route('receipts.show', $inv->payments->first()) }}" class="text-xs text-indigo-600 font-semibold hover:underline">Receipt</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center py-6 text-slate-400">No invoices yet.</div>
            @endforelse
        </div>
    </div>
</div>
@else
    <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500">Student profile not linked to this account yet.</div>
@endif
@endsection
