@extends('layouts.app')
@section('title', 'Admin Dashboard')
@section('page_title', 'School Administrator Dashboard')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Students</div>
        <div class="text-3xl font-extrabold text-indigo-700 mt-1">{{ $stats['students'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Present Today</div>
        <div class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $stats['present_today'] }}</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Absent: {{ $stats['absent_today'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Fees Collected</div>
        <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ \App\Support\Money::format($stats['fees_collected']) }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Fees Due</div>
        <div class="text-2xl font-extrabold text-rose-600 mt-1">{{ \App\Support\Money::format($stats['fees_due']) }}</div>
    </div>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <a href="{{ route('admin.admissions') }}" class="bg-white rounded-xl border border-slate-200 p-4 hover:border-indigo-300 transition flex justify-between items-center">
        <div><div class="text-xs text-slate-500">Pending Admissions</div><div class="text-xl font-bold text-amber-600">{{ $stats['pending_admissions'] }}</div></div>
        <span class="text-indigo-600 font-bold text-sm">Review →</span>
    </a>
    <a href="{{ route('admin.notices') }}" class="bg-white rounded-xl border border-slate-200 p-4 hover:border-indigo-300 transition flex justify-between items-center">
        <div><div class="text-xs text-slate-500">Unread Messages</div><div class="text-xl font-bold text-indigo-600">{{ $stats['unread_messages'] }}</div></div>
        <span class="text-indigo-600 font-bold text-sm">Inbox →</span>
    </a>
    <a href="{{ route('admin.exams') }}" class="bg-white rounded-xl border border-slate-200 p-4 hover:border-indigo-300 transition flex justify-between items-center">
        <div><div class="text-xs text-slate-500">Active Staff</div><div class="text-xl font-bold text-slate-900">{{ $stats['teachers'] }}</div></div>
        <span class="text-indigo-600 font-bold text-sm">Exams →</span>
    </a>
    <a href="{{ route('admin.library') }}" class="bg-white rounded-xl border border-slate-200 p-4 hover:border-indigo-300 transition flex justify-between items-center">
        <div><div class="text-xs text-slate-500">Library Copies</div><div class="text-xl font-bold text-slate-900">{{ $stats['books'] }}</div></div>
        <span class="text-indigo-600 font-bold text-sm">Books →</span>
    </a>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex justify-between items-center mb-3">
            <h2 class="font-bold text-slate-900">Pending Admissions</h2>
            <a href="{{ route('admin.admissions') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Manage all</a>
        </div>
        <div class="space-y-2.5 text-sm">
            @forelse($pendingAdmissions as $adm)
                <div class="flex justify-between items-center border border-slate-100 rounded-xl px-3.5 py-2.5">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $adm->student_name }}</div>
                        <div class="text-xs text-slate-500">{{ $adm->appliedClass->name }} · {{ $adm->guardian_phone }}</div>
                    </div>
                    <span class="text-[11px] font-mono bg-amber-50 text-amber-700 px-2 py-0.5 rounded-full">{{ $adm->application_no }}</span>
                </div>
            @empty
                <div class="text-center py-6 text-slate-400 text-sm">No pending admissions.</div>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex justify-between items-center mb-3">
            <h2 class="font-bold text-slate-900">Recent Notices</h2>
            <a href="{{ route('admin.notices') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Publish new</a>
        </div>
        <div class="space-y-2.5 text-sm">
            @forelse($recentNotices as $notice)
                <div class="border border-slate-100 rounded-xl px-3.5 py-2.5">
                    <div class="font-semibold text-slate-900">{{ $notice->title }}</div>
                    <div class="text-xs text-slate-500 mt-0.5">Audience: {{ ucfirst($notice->audience) }} · {{ optional($notice->published_at)->format('d M Y') }}</div>
                </div>
            @empty
                <div class="text-center py-6 text-slate-400 text-sm">No notices published yet.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
