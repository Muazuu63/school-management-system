@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('page_title', 'School Administrator Dashboard')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="erp-stat">
        <div class="flex items-center justify-between text-xs font-medium text-gray-500">
            <span>Active Students</span>
            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold">S</span>
        </div>
        <div class="text-3xl font-bold text-gray-900 tabular-nums mt-2">{{ $stats['students'] }}</div>
        <div class="text-xs text-gray-500 mt-1">Staff active: {{ $stats['teachers'] }}</div>
    </div>
    <div class="erp-stat">
        <div class="flex items-center justify-between text-xs font-medium text-gray-500">
            <span>Present Today</span>
            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">✓</span>
        </div>
        <div class="text-3xl font-bold text-emerald-700 tabular-nums mt-2">{{ $stats['present_today'] }}</div>
        <div class="text-xs text-rose-500 mt-1">Absent today: {{ $stats['absent_today'] }}</div>
    </div>
    <div class="erp-stat">
        <div class="flex items-center justify-between text-xs font-medium text-gray-500">
            <span>Fees Collected</span>
            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">৳</span>
        </div>
        <div class="text-2xl font-bold text-gray-900 tabular-nums mt-2">{{ \App\Support\Money::format($stats['fees_collected']) }}</div>
        <div class="text-xs text-emerald-600 font-medium mt-1">Total verified receipts</div>
    </div>
    <div class="erp-stat">
        <div class="flex items-center justify-between text-xs font-medium text-gray-500">
            <span>Fees Due</span>
            <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center font-bold">!</span>
        </div>
        <div class="text-2xl font-bold text-rose-600 tabular-nums mt-2">{{ \App\Support\Money::format($stats['fees_due']) }}</div>
        <div class="text-xs text-gray-500 mt-1">Unpaid &amp; partial</div>
    </div>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <a href="{{ route('admin.admissions') }}" class="erp-card p-4 hover:ring-amber-300 transition flex justify-between items-center">
        <div><div class="text-xs text-gray-500">Pending Admissions</div><div class="text-xl font-bold text-amber-600 tabular-nums">{{ $stats['pending_admissions'] }}</div></div>
        <span class="text-amber-600 font-semibold text-xs">Review →</span>
    </a>
    <a href="{{ route('admin.notices') }}" class="erp-card p-4 hover:ring-amber-300 transition flex justify-between items-center">
        <div><div class="text-xs text-gray-500">Unread Messages</div><div class="text-xl font-bold text-gray-900 tabular-nums">{{ $stats['unread_messages'] }}</div></div>
        <span class="text-amber-600 font-semibold text-xs">Inbox →</span>
    </a>
    <a href="{{ route('admin.exams') }}" class="erp-card p-4 hover:ring-amber-300 transition flex justify-between items-center">
        <div><div class="text-xs text-gray-500">Exams &amp; Marks</div><div class="text-sm font-semibold text-gray-900 mt-1">Approve / Publish</div></div>
        <span class="text-amber-600 font-semibold text-xs">Open →</span>
    </a>
    <a href="{{ route('admin.library') }}" class="erp-card p-4 hover:ring-amber-300 transition flex justify-between items-center">
        <div><div class="text-xs text-gray-500">Library Copies</div><div class="text-xl font-bold text-gray-900 tabular-nums">{{ $stats['books'] }}</div></div>
        <span class="text-amber-600 font-semibold text-xs">Books →</span>
    </a>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="erp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
            <h2 class="font-semibold text-gray-900 text-sm">Pending Admissions</h2>
            <a href="{{ route('admin.admissions') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-500">Manage all →</a>
        </div>
        <div class="divide-y divide-gray-100 text-sm">
            @forelse($pendingAdmissions as $adm)
                <div class="px-5 py-3 flex justify-between items-center hover:bg-gray-50/70">
                    <div>
                        <div class="font-semibold text-gray-900">{{ $adm->student_name }}</div>
                        <div class="text-xs text-gray-500">{{ $adm->appliedClass->name }} · {{ $adm->guardian_phone }}</div>
                    </div>
                    <span class="text-[11px] font-mono bg-amber-50 text-amber-700 ring-1 ring-amber-200 px-2 py-0.5 rounded-md">{{ $adm->application_no }}</span>
                </div>
            @empty
                <div class="text-center py-8 text-gray-400 text-sm">No pending admissions.</div>
            @endforelse
        </div>
    </div>

    <div class="erp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
            <h2 class="font-semibold text-gray-900 text-sm">Recent Notices</h2>
            <a href="{{ route('admin.notices') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-500">Publish new →</a>
        </div>
        <div class="divide-y divide-gray-100 text-sm">
            @forelse($recentNotices as $notice)
                <div class="px-5 py-3 hover:bg-gray-50/70">
                    <div class="font-semibold text-gray-900">{{ $notice->title }}</div>
                    <div class="text-xs text-gray-500 mt-0.5">Audience: {{ ucfirst($notice->audience) }} · {{ optional($notice->published_at)->format('d M Y') }}</div>
                </div>
            @empty
                <div class="text-center py-8 text-gray-400 text-sm">No notices published yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
