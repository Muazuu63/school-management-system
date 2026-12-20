@extends('layouts.app')
@section('title', 'Staff Payroll')
@section('page_title', 'Staff Payroll & Salary Sheet')

@section('content')
<div class="erp-card p-5 flex flex-wrap justify-between items-end gap-3">
    <form action="{{ route('admin.payroll') }}" method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Month</label>
            <input type="month" name="month" value="{{ $month }}" class="erp-input">
        </div>
        <button class="erp-btn-primary">Load Sheet</button>
    </form>

    @if(! $isReadOnly)
        <form action="{{ route('admin.payroll.generate') }}" method="POST">
            @csrf
            <input type="hidden" name="month" value="{{ $month }}">
            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
                Generate Monthly Payroll ({{ $month }})
            </button>
        </form>
    @endif
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
    <div class="erp-stat"><div class="text-xs text-gray-500">Salary Slips</div><div class="text-2xl font-bold text-gray-900 tabular-nums mt-1">{{ $payrolls->count() }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Total Payable (৳)</div><div class="text-2xl font-bold text-amber-700 tabular-nums mt-1">{{ number_format($totalNet, 2) }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Total Paid (৳)</div><div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">{{ number_format($paidTotal, 2) }}</div></div>
</div>

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <div class="font-bold text-sm text-gray-900">Payroll Register · {{ $month }}</div>
        @if($isReadOnly)
            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View</span>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Employee</th>
                    <th class="px-4 py-2.5 text-right">Basic (৳)</th>
                    <th class="px-4 py-2.5 text-right">Allowance</th>
                    <th class="px-4 py-2.5 text-right">Deduction</th>
                    <th class="px-4 py-2.5 text-right">Net Pay (৳)</th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                    @if(! $isReadOnly)
                        <th class="px-4 py-2.5 text-right">Action</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($payrolls as $p)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $p->employee?->user?->name }}</div>
                            <div class="text-xs text-gray-500">{{ $p->employee?->employee_no }} · {{ $p->employee?->designation }}</div>
                        </td>
                        <td class="px-4 py-3 text-right font-mono text-xs">{{ number_format($p->basic_salary, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-emerald-700">{{ number_format($p->allowance, 2) }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-rose-600">{{ number_format($p->deduction, 2) }}</td>
                        <td class="px-4 py-3 text-right font-bold font-mono text-gray-900">{{ number_format($p->net_salary, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $p->status === 'paid' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' }}">
                                {{ ucfirst($p->status) }}
                            </span>
                        </td>
                        @if(! $isReadOnly)
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($p->status === 'pending')
                                    <form action="{{ route('admin.payroll.pay', $p) }}" method="POST" class="inline-flex gap-1 items-center">
                                        @csrf
                                        <input type="number" step="0.01" min="0" name="allowance" value="{{ (float) $p->allowance }}" class="erp-input text-xs py-1 w-20" title="Allowance">
                                        <input type="number" step="0.01" min="0" name="deduction" value="{{ (float) $p->deduction }}" class="erp-input text-xs py-1 w-20" title="Deduction">
                                        <button type="submit" class="rounded-md bg-emerald-600 px-2.5 py-1.5 text-white text-xs font-semibold hover:bg-emerald-500">Mark Paid</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">Paid {{ $p->paid_on?->format('d M') }}</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">No payroll generated for {{ $month }}. Click "Generate Monthly Payroll" above.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
