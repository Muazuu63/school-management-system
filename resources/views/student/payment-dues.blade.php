@extends('layouts.app')
@section('title', 'Payment Dues')
@section('page_title', 'Payment Dues')

@section('content')
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <div class="erp-stat"><div class="text-xs text-gray-500">Total Due (৳)</div><div class="text-2xl font-bold text-rose-600 tabular-nums mt-1">৳ {{ number_format((float) $totalDue, 2) }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Unpaid Invoices</div><div class="text-2xl font-bold text-gray-900 tabular-nums mt-1">{{ $dues->count() }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Overdue</div><div class="text-2xl font-bold text-amber-600 tabular-nums mt-1">{{ $overdueCount }}</div></div>
</div>

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <div class="font-bold text-sm text-gray-900">Pending &amp; Partial Invoices</div>
        <a href="{{ route('student.payment-details') }}" class="erp-btn-secondary text-xs">View Payment History</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Invoice No</th>
                    <th class="px-4 py-2.5 text-left">Fee Title</th>
                    <th class="px-4 py-2.5 text-left">Due Date</th>
                    <th class="px-4 py-2.5 text-right">Total (৳)</th>
                    <th class="px-4 py-2.5 text-right">Paid (৳)</th>
                    <th class="px-4 py-2.5 text-right">Due (৳)</th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($dues as $inv)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-700">{{ $inv->invoice_no }}</td>
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $inv->title }}</div>
                            <div class="text-xs text-gray-500">{{ $inv->period ?? ($inv->feeHead?->name ?? '') }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs {{ $inv->due_date && $inv->due_date->isPast() ? 'text-rose-600 font-semibold' : 'text-gray-600' }}">
                            {{ $inv->due_date?->format('d M Y') ?? '—' }}
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format((float) $inv->amount, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-emerald-700">{{ number_format((float) $inv->paid_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs font-bold text-rose-600">{{ number_format((float) $inv->dueAmount(), 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $inv->status === 'partial' ? 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' }}">
                                {{ ucfirst($inv->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-emerald-700 font-medium">No dues pending — all fees are paid!</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
