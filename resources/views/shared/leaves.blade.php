@extends('layouts.app')
@section('title', 'Leave Requests')
@section('page_title', $isManager ? 'Staff & Leave Management' : 'My Leave Applications')

@section('content')
@if(! $isReadOnly)
    <div class="erp-card p-5">
        <div class="font-bold text-sm text-gray-900 mb-3">Apply for Leave</div>
        <form action="{{ route('leaves.store') }}" method="POST" class="space-y-4">
            @csrf
            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Leave Type *</label>
                    <select name="leave_type" required class="erp-input">
                        <option value="casual">Casual Leave</option>
                        <option value="sick">Sick Leave</option>
                        <option value="annual">Annual Leave</option>
                        <option value="maternity">Maternity Leave</option>
                        <option value="emergency">Emergency Leave</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">From Date *</label>
                    <input type="date" name="from_date" required value="{{ today()->toDateString() }}" class="erp-input">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">To Date *</label>
                    <input type="date" name="to_date" required value="{{ today()->toDateString() }}" class="erp-input">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Reason for Leave *</label>
                <textarea name="reason" rows="5" required placeholder="ছুটির বিস্তারিত কারণ লিখুন..." class="erp-input min-h-[130px] resize-y text-sm leading-relaxed"></textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="erp-btn-primary">Submit Application</button>
            </div>
        </form>
    </div>
@endif

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <div class="font-bold text-sm text-gray-900">Leave Applications</div>
        @if($isReadOnly)
            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View</span>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Applicant</th>
                    <th class="px-4 py-2.5 text-left">Type &amp; Dates</th>
                    <th class="px-4 py-2.5 text-left">Reason</th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                    @if($isManager && ! $isReadOnly)
                        <th class="px-4 py-2.5 text-right">Review</th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($leaves as $lv)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $lv->user?->name }}</div>
                            <div class="text-xs text-gray-500">{{ ucfirst($lv->role) }} · {{ $lv->user?->login }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs whitespace-nowrap">
                            <div class="font-semibold text-gray-800">{{ ucfirst($lv->leave_type) }}</div>
                            <div class="text-gray-500">{{ $lv->from_date?->format('d M Y') }} → {{ $lv->to_date?->format('d M Y') }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-700 max-w-md whitespace-pre-line">{{ $lv->reason }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ match($lv->status){
                                'approved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                'rejected' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                default => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
                            } }}">{{ ucfirst($lv->status) }}</span>
                        </td>
                        @if($isManager && ! $isReadOnly)
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($lv->status === 'pending')
                                    <form action="{{ route('admin.leaves.review', $lv) }}" method="POST" class="inline-flex gap-1.5">
                                        @csrf
                                        <button name="decision" value="approved" class="rounded-md bg-emerald-600 px-2.5 py-1 text-white text-xs font-semibold hover:bg-emerald-500">Approve</button>
                                        <button name="decision" value="rejected" class="rounded-md bg-rose-600 px-2.5 py-1 text-white text-xs font-semibold hover:bg-rose-500">Reject</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">By {{ $lv->reviewer?->name ?? 'Admin' }}</span>
                                @endif
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No leave requests found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3 border-t border-gray-100">{{ $leaves->links() }}</div>
</div>
@endsection
