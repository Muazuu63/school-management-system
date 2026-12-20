@extends('layouts.app')
@section('title', 'Accountant Dashboard')
@section('page_title', 'Accounts & Fee Collection')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Total Collected</div>
        <div class="text-2xl font-bold text-emerald-700 tabular-nums mt-2">{{ \App\Support\Money::format($stats['collected']) }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Today's Collection</div>
        <div class="text-2xl font-bold text-gray-900 tabular-nums mt-2">{{ \App\Support\Money::format($stats['today_collected']) }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Outstanding Due</div>
        <div class="text-2xl font-bold text-rose-600 tabular-nums mt-2">{{ \App\Support\Money::format($stats['outstanding']) }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Open Invoices</div>
        <div class="text-3xl font-bold text-amber-600 tabular-nums mt-2">{{ $stats['unpaid_count'] }}</div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-5">
    <div class="erp-card p-5 space-y-3">
        <h2 class="font-semibold text-gray-900 text-sm">Collection by Method</h2>
        <div class="divide-y divide-gray-100 text-sm">
            @foreach($methods as $key => $label)
                <div class="flex justify-between py-2.5">
                    <span class="text-gray-600">{{ $label }}</span>
                    <span class="font-semibold text-gray-900 tabular-nums">{{ \App\Support\Money::format($byMethod[$key] ?? 0) }}</span>
                </div>
            @endforeach
        </div>
        <a href="{{ route('accountant.fees') }}" class="erp-btn-primary w-full text-xs mt-2">Open Fee Ledger</a>
    </div>

    <div class="lg:col-span-2 erp-table-wrap">
        <div class="px-5 py-3.5 border-b border-gray-100 font-semibold text-gray-900 text-sm">Recent Payments</div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 text-xs font-medium text-gray-500 border-b border-gray-100">
                    <tr><th class="text-left px-4 py-2.5">Receipt</th><th class="text-left px-4 py-2.5">Student</th><th class="text-left px-4 py-2.5">Method</th><th class="text-right px-4 py-2.5">Amount</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recentPayments as $p)
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-2.5 font-mono text-xs"><a href="{{ route('receipts.show', $p) }}" class="text-amber-600 font-semibold hover:underline">{{ $p->receipt_no }}</a></td>
                            <td class="px-4 py-2.5">{{ $p->invoice->student->user->name }}</td>
                            <td class="px-4 py-2.5 capitalize">{{ $p->method }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold text-emerald-700 tabular-nums">{{ \App\Support\Money::format($p->amount) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No payments yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
