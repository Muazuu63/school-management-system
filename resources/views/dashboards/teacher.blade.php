@extends('layouts.app')
@section('title', 'Teacher Dashboard')
@section('page_title', 'Teacher Workspace')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Assigned Classes</div>
        <div class="text-3xl font-bold text-gray-900 tabular-nums mt-2">{{ $assignments->pluck('section_id')->unique()->count() }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Today's Periods</div>
        <div class="text-3xl font-bold text-emerald-700 tabular-nums mt-2">{{ $todaySchedule->count() }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Returned Marks</div>
        <div class="text-3xl font-bold text-amber-600 tabular-nums mt-2">{{ $returnedMarks }}</div>
    </div>
    <div class="erp-stat gap-2">
        <a href="{{ route('teacher.attendance') }}" class="erp-btn-primary text-xs w-full">Mark Attendance</a>
        <a href="{{ route('teacher.attendance', ['import' => 1]) }}" class="erp-btn-secondary text-xs w-full">+ Import Class &amp; Students</a>
        <a href="{{ route('teacher.marks') }}" class="erp-btn-secondary text-xs w-full">Enter Marks</a>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="erp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 font-semibold text-sm text-gray-900">Today's Classes ({{ now()->format('l') }})</div>
        <div class="divide-y divide-gray-100 text-sm">
            @forelse($todaySchedule as $period)
                <div class="px-5 py-3.5 flex justify-between items-center hover:bg-gray-50/70">
                    <div>
                        <div class="font-semibold text-gray-900">{{ $period->subject->name }}</div>
                        <div class="text-xs text-gray-500">{{ $period->schoolClass->name }} ({{ $period->section->name }}) {{ $period->room ? '· Room '.$period->room : '' }}</div>
                    </div>
                    <span class="text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-200 px-2.5 py-1 rounded-md">{{ $period->start_time }} – {{ $period->end_time }}</span>
                </div>
            @empty
                <div class="py-10 text-center text-gray-400 text-sm">No classes scheduled today.</div>
            @endforelse
        </div>
    </div>

    <div class="erp-card p-5 space-y-4">
        <h2 class="font-semibold text-gray-900 text-sm">My Assignments &amp; Notices</h2>
        <div class="space-y-2">
            @forelse($assignments as $a)
                <div class="flex justify-between items-center text-sm bg-gray-50 rounded-lg px-3.5 py-2.5">
                    <span class="font-medium text-gray-900">{{ $a->schoolClass->name }} – {{ $a->section->name }}</span>
                    <span class="text-xs text-gray-500">{{ $a->subject?->name ?? 'All' }} {{ $a->is_class_teacher ? '· Class Teacher' : '' }}</span>
                </div>
            @empty
                <div class="text-sm text-gray-400">No class assignments yet.</div>
            @endforelse
        </div>
        <div class="border-t border-gray-100 pt-3 space-y-2">
            @foreach($notices as $n)
                <div class="text-xs"><span class="font-semibold text-gray-800">{{ $n->title }}</span> <span class="text-gray-400">· {{ optional($n->published_at)->format('d M') }}</span></div>
            @endforeach
        </div>
    </div>
</div>
@endsection
