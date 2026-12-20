@extends('layouts.app')
@section('title', 'Payment Details')
@section('page_title', 'Payment Details & Receipts')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
    <div class="erp-stat"><div class="text-xs text-gray-500">Total Paid (৳)</div><div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">৳ {{ number_format((float) $totalPaid, 2) }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Completed Payments</div><div class="text-2xl font-bold text-gray-900 tabular-nums mt-1">{{ $payments->count() }}</div></div>
</div>

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <div class="font-bold text-sm text-gray-900">Payment History</div>
        <a href="{{ route('student.payment-dues') }}" class="erp-btn-secondary text-xs">View Payment Dues</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Receipt No</th>
                    <th class="px-4 py-2.5 text-left">Invoice</th>
                    <th class="px-4 py-2.5 text-left">Method / Ref</th>
                    <th class="px-4 py-2.5 text-left">Paid Date</th>
                    <th class="px-4 py-2.5 text-right">Amount (৳)</th>
                    <th class="px-4 py-2.5 text-right">Receipt</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($payments as $pay)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-800">{{ $pay->receipt_no }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $pay->invoice?->title ?? '—' }}</div>
                            <div class="text-xs font-mono text-gray-500">{{ $pay->invoice?->invoice_no }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-700">
                            <div>{{ \App\Models\FeePayment::METHODS[$pay->method] ?? ucfirst($pay->method) }}</div>
                            @if($pay->reference)
                                <div class="text-gray-400 font-mono">{{ $pay->reference }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $pay->paid_on?->format('d M Y') ?? '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs font-bold text-emerald-700">{{ number_format((float) $pay->amount, 2) }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('receipts.show', $pay) }}" target="_blank" class="text-xs font-semibold text-amber-600 hover:underline">Print Receipt</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No payments recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
