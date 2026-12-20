@extends('layouts.app')
@section('title', 'Money Receipt')
@section('page_title', 'Money Receipt — '.$payment->receipt_no)

@section('content')
<div class="max-w-xl mx-auto bg-white rounded-2xl border border-slate-200 p-8 shadow-sm space-y-5">
    <div class="text-center border-b border-slate-200 pb-4">
        <h2 class="text-xl font-extrabold text-slate-900">{{ $school['school_name'] ?? 'Sunrise Model School' }}</h2>
        <p class="text-xs text-slate-500">{{ $school['address'] ?? '' }} · {{ $school['phone'] ?? '' }}</p>
        <div class="inline-block mt-2 px-3 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold uppercase tracking-wider">Money Receipt</div>
    </div>

    <div class="grid grid-cols-2 gap-3 text-sm">
        <div><span class="text-slate-500 text-xs block">Receipt No</span><span class="font-mono font-bold">{{ $payment->receipt_no }}</span></div>
        <div class="text-right"><span class="text-slate-500 text-xs block">Date</span><span class="font-semibold">{{ $payment->paid_on->format('d M Y') }}</span></div>
        <div><span class="text-slate-500 text-xs block">Student</span><span class="font-bold">{{ $payment->invoice->student->user->name }}</span><div class="text-xs text-slate-400">ID: {{ $payment->invoice->student->student_no }}</div></div>
        <div class="text-right"><span class="text-slate-500 text-xs block">Class</span><span>{{ $payment->invoice->student->schoolClass->name }} ({{ $payment->invoice->student->section->name }})</span></div>
    </div>

    <div class="border rounded-xl p-4 bg-slate-50 text-sm space-y-2">
        <div class="flex justify-between"><span>{{ $payment->invoice->title }} ({{ $payment->invoice->period }})</span><span class="font-semibold">{{ \App\Support\Money::format($payment->invoice->amount) }}</span></div>
        <div class="flex justify-between text-emerald-700 font-bold text-base border-t border-slate-200 pt-2"><span>Paid This Receipt ({{ strtoupper($payment->method) }})</span><span>{{ \App\Support\Money::format($payment->amount) }}</span></div>
        <div class="flex justify-between text-xs text-slate-500"><span>Remaining Due</span><span>{{ \App\Support\Money::format($payment->invoice->dueAmount()) }}</span></div>
    </div>

    <div class="flex justify-between items-center text-xs text-slate-400 pt-4">
        <span>Received by: {{ $payment->receiver?->name }}</span>
        <button onclick="window.print()" class="no-print px-4 py-2 rounded-lg bg-indigo-600 text-white font-semibold hover:bg-indigo-700">Print Receipt</button>
    </div>
</div>
@endsection
