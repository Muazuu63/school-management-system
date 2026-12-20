@extends('layouts.app')
@section('title', 'Accountant Dashboard')
@section('page_title', 'Accounts & Fee Collection')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Total Collected</div>
        <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ \App\Support\Money::format($stats['collected']) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Today's Collection</div>
        <div class="text-2xl font-extrabold text-indigo-700 mt-1">{{ \App\Support\Money::format($stats['today_collected']) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Outstanding Due</div>
        <div class="text-2xl font-extrabold text-rose-600 mt-1">{{ \App\Support\Money::format($stats['outstanding']) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Open Invoices</div>
        <div class="text-3xl font-extrabold text-amber-600 mt-1">{{ $stats['unpaid_count'] }}</div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="font-bold text-slate-900">Collection by Method</h2>
        @foreach($methods as $key => $label)
            <div class="flex justify-between text-sm py-1.5 border-b border-slate-100 last:border-0">
                <span class="text-slate-600">{{ $label }}</span>
                <span class="font-bold text-slate-900">{{ \App\Support\Money::format($byMethod[$key] ?? 0) }}</span>
            </div>
        @endforeach
        <a href="{{ route('accountant.fees') }}" class="block text-center mt-3 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">Open Fee Ledger</a>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 mb-3">Recent Payments</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr><th class="text-left px-3 py-2">Receipt</th><th class="text-left px-3 py-2">Student</th><th class="text-left px-3 py-2">Method</th><th class="text-right px-3 py-2">Amount</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentPayments as $p)
                        <tr>
                            <td class="px-3 py-2 font-mono text-xs"><a href="{{ route('receipts.show', $p) }}" class="text-indigo-600 hover:underline">{{ $p->receipt_no }}</a></td>
                            <td class="px-3 py-2">{{ $p->invoice->student->user->name }}</td>
                            <td class="px-3 py-2 capitalize">{{ $p->method }}</td>
                            <td class="px-3 py-2 text-right font-semibold text-emerald-700">{{ \App\Support\Money::format($p->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
