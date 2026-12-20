@extends('layouts.app')
@section('title', 'Timetable')
@section('page_title', $mode === 'admin' ? 'Timetable & Clash Detection' : 'Weekly Class Routine')

@section('content')
@if($mode === 'admin')
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="font-bold text-slate-900 text-sm">Add Class Period (Auto Clash Detection)</h2>
            <form method="GET" class="flex gap-2">
                <select name="section_id" onchange="this.form.submit()" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
                    <option value="">All Sections</option>
                    @foreach($sections as $s)<option value="{{ $s->id }}" @selected($selectedSectionId == $s->id)>{{ $s->schoolClass->name }} – {{ $s->name }}</option>@endforeach
                </select>
            </form>
        </div>

        <form action="{{ route('admin.timetable.store') }}" method="POST" class="grid sm:grid-cols-3 lg:grid-cols-7 gap-2.5">
            @csrf
            <select name="section_id" required class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                @foreach($sections as $s)<option value="{{ $s->id }}">{{ $s->schoolClass->name }} – {{ $s->name }}</option>@endforeach
            </select>
            <select name="subject_id" required class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                @foreach($subjects as $sub)<option value="{{ $sub->id }}">{{ $sub->schoolClass->name }}: {{ $sub->name }}</option>@endforeach
            </select>
            <select name="employee_id" required class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                @foreach($teachers as $t)<option value="{{ $t->id }}">{{ $t->user->name }}</option>@endforeach
            </select>
            <select name="day_of_week" required class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs bg-white">
                @foreach($days as $d)<option value="{{ $d }}">{{ $d }}</option>@endforeach
            </select>
            <input type="time" name="start_time" required value="09:00" class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
            <input type="time" name="end_time" required value="09:45" class="rounded-xl border border-slate-300 px-2.5 py-2 text-xs">
            <div class="flex gap-1.5">
                <input type="text" name="room" placeholder="Room" class="w-16 rounded-xl border border-slate-300 px-2 py-2 text-xs">
                <button class="flex-1 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Add</button>
            </div>
        </form>
    </div>
@endif

<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4">
    @foreach($days as $day)
        <div class="bg-white rounded-2xl border border-slate-200 p-4">
            <h3 class="font-bold text-slate-900 border-b border-slate-100 pb-2 mb-3">{{ $day }}</h3>
            <div class="space-y-2 text-sm">
                @forelse($entries->get($day, collect()) as $e)
                    <div class="border border-slate-100 rounded-xl p-3 flex justify-between gap-2">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $e->subject->name }}</div>
                            <div class="text-xs text-slate-500">
                                @if($mode !== 'student') {{ $e->schoolClass->name }} ({{ $e->section->name }}) · @endif
                                @if($mode !== 'teacher') {{ $e->employee->user->name }} @endif
                                {{ $e->room ? '· Room '.$e->room : '' }}
                            </div>
                            <div class="text-[11px] font-semibold text-indigo-600 mt-1">{{ $e->start_time }} – {{ $e->end_time }}</div>
                        </div>
                        @if($mode === 'admin')
                            <form action="{{ route('admin.timetable.destroy', $e) }}" method="POST">@csrf @method('DELETE')
                                <button class="text-rose-500 text-xs font-bold hover:text-rose-700">×</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="text-xs text-slate-400 py-3">No periods scheduled.</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection
