@extends('layouts.app')
@section('title', 'Teacher Dashboard')
@section('page_title', 'Teacher Workspace')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Assigned Classes</div>
        <div class="text-3xl font-extrabold text-indigo-700 mt-1">{{ $assignments->pluck('section_id')->unique()->count() }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Today's Periods</div>
        <div class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $todaySchedule->count() }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Returned Marks</div>
        <div class="text-3xl font-extrabold text-amber-600 mt-1">{{ $returnedMarks }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5 flex flex-col justify-center gap-2">
        <a href="{{ route('teacher.attendance') }}" class="text-center py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">Mark Attendance</a>
        <a href="{{ route('teacher.marks') }}" class="text-center py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Enter Marks</a>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 mb-3">Today's Classes ({{ now()->format('l') }})</h2>
        <div class="space-y-2.5 text-sm">
            @forelse($todaySchedule as $period)
                <div class="flex justify-between items-center border border-slate-100 rounded-xl px-4 py-3">
                    <div>
                        <div class="font-semibold text-slate-900">{{ $period->subject->name }}</div>
                        <div class="text-xs text-slate-500">{{ $period->schoolClass->name }} ({{ $period->section->name }}) {{ $period->room ? '· Room '.$period->room : '' }}</div>
                    </div>
                    <span class="text-xs font-semibold bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-lg">{{ $period->start_time }} – {{ $period->end_time }}</span>
                </div>
            @empty
                <div class="py-8 text-center text-slate-400 text-sm">No classes scheduled today.</div>
            @endforelse
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 mb-3">My Assignments &amp; Notices</h2>
        <div class="space-y-2 mb-4">
            @forelse($assignments as $a)
                <div class="flex justify-between items-center text-sm border border-slate-100 rounded-xl px-3.5 py-2">
                    <span class="font-medium text-slate-800">{{ $a->schoolClass->name }} – {{ $a->section->name }}</span>
                    <span class="text-xs text-slate-500">{{ $a->subject?->name ?? 'All' }} {{ $a->is_class_teacher ? '· Class Teacher' : '' }}</span>
                </div>
            @empty
                <div class="text-sm text-slate-400">No class assignments yet.</div>
            @endforelse
        </div>
        <div class="border-t border-slate-100 pt-3 space-y-2">
            @foreach($notices as $n)
                <div class="text-xs"><span class="font-semibold text-slate-800">{{ $n->title }}</span> <span class="text-slate-400">· {{ optional($n->published_at)->format('d M') }}</span></div>
            @endforeach
        </div>
    </div>
</div>
@endsection
