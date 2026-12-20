@extends('layouts.app')
@section('title', 'Fees & Invoices')
@section('page_title', 'Fee Management & Payment Ledger')

@section('content')
@php($prefix = auth()->user()->hasRole('accountant') ? 'accountant.fees' : 'admin.fees')

<div class="grid sm:grid-cols-2 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex justify-between items-center">
        <div><div class="text-xs font-semibold text-slate-500 uppercase">Total Collected</div><div class="text-2xl font-extrabold text-emerald-700">{{ \App\Support\Money::format($collected) }}</div></div>
        <span class="text-xs text-slate-400">Cash · bKash · Nagad · Bank</span>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex justify-between items-center">
        <div><div class="text-xs font-semibold text-slate-500 uppercase">Outstanding Due</div><div class="text-2xl font-extrabold text-rose-600">{{ \App\Support\Money::format($outstanding) }}</div></div>
        <span class="text-xs text-slate-400">bcmath locked</span>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 text-sm mb-3">Create Fee Head</h2>
        <form action="{{ route($prefix.'.heads.store') }}" method="POST" class="grid sm:grid-cols-4 gap-2.5">
            @csrf
            <input type="text" name="name" required placeholder="e.g. Monthly Tuition" class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="number" step="0.01" name="default_amount" required placeholder="Amount" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <select name="frequency" class="rounded-xl border border-slate-300 px-2.5 py-2 text-sm bg-white">
                <option value="monthly">Monthly</option><option value="term">Term</option><option value="one_time">One-time</option>
            </select>
            <button class="sm:col-span-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-semibold">Add Fee Head</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 text-sm mb-3">Bulk Generate Monthly Invoices</h2>
        <form action="{{ route($prefix.'.generate') }}" method="POST" class="grid sm:grid-cols-4 gap-2.5">
            @csrf
            <select name="fee_head_id" required class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($heads as $h)<option value="{{ $h->id }}">{{ $h->name }} ({{ \App\Support\Money::format($h->default_amount) }})</option>@endforeach
            </select>
            <input type="text" name="period" required value="{{ now()->format('Y-m') }}" placeholder="2026-12" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="date" name="due_date" required value="{{ now()->addDays(10)->toDateString() }}" class="rounded-xl border border-slate-300 px-2 py-2 text-xs">
            <select name="school_class_id" class="sm:col-span-2 rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">All Active Classes</option>
                @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            <button class="sm:col-span-2 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Generate Invoices</button>
        </form>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="text-left px-4 py-3">Invoice</th>
                    <th class="text-left px-4 py-3">Student</th>
                    <th class="text-right px-4 py-3">Amount</th>
                    <th class="text-right px-4 py-3">Due</th>
                    <th class="text-center px-4 py-3">Status</th>
                    <th class="text-right px-4 py-3">Collect Payment</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($invoices as $inv)
                    <tr>
                        <td class="px-4 py-3"><div class="font-mono text-xs font-semibold">{{ $inv->invoice_no }}</div><div class="text-xs text-slate-500">{{ $inv->title }} ({{ $inv->period }})</div></td>
                        <td class="px-4 py-3">{{ $inv->student->user->name }}<div class="text-xs text-slate-400">{{ $inv->student->student_no }} · {{ $inv->student->schoolClass->name }}</div></td>
                        <td class="px-4 py-3 text-right">{{ \App\Support\Money::format($inv->amount) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ bccomp($inv->dueAmount(), '0.00', 2) > 0 ? 'text-rose-600' : 'text-emerald-700' }}">{{ \App\Support\Money::format($inv->dueAmount()) }}</td>
                        <td class="px-4 py-3 text-center"><span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ match($inv->status){ 'paid' => 'bg-emerald-100 text-emerald-700', 'partial' => 'bg-amber-100 text-amber-800', default => 'bg-rose-100 text-rose-700' } }}">{{ ucfirst($inv->status) }}</span></td>
                        <td class="px-4 py-3 text-right">
                            @if($inv->status !== 'paid')
                                <form action="{{ route($prefix.'.collect', $inv) }}" method="POST" class="flex justify-end gap-1.5 items-center">
                                    @csrf
                                    <input type="hidden" name="paid_on" value="{{ today()->toDateString() }}">
                                    <input type="number" step="0.01" name="amount" value="{{ $inv->dueAmount() }}" max="{{ $inv->dueAmount() }}" required class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                    <select name="method" class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                        @foreach($methods as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                                    </select>
                                    <button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Pay</button>
                                </form>
                            @elseif($inv->payments->first())
                                <a href="{{ route('receipts.show', $inv->payments->first()) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Receipt</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No invoices created yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $invoices->links() }}</div>
</div>
@endsection
