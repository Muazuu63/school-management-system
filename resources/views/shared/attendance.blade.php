@extends('layouts.app')
@section('title', 'Attendance')
@section('page_title', 'Class Attendance Register')

@section('content')
@php($baseRoute = $isTeacher ? 'teacher.attendance' : 'admin.attendance')
@php($storeRoute = $isTeacher ? 'teacher.attendance.store' : 'admin.attendance.store')

<div class="bg-white rounded-2xl border border-slate-200 p-5">
    <form action="{{ route($baseRoute) }}" method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Class &amp; Section</label>
            <select name="section_id" required class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white min-w-[200px]">
                <option value="">Select section</option>
                @foreach($sections as $sec)
                    <option value="{{ $sec->id }}" @selected($selectedSection?->id === $sec->id)>{{ $sec->schoolClass->name }} – {{ $sec->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Date</label>
            <input type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <button class="px-5 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">Load Students</button>
    </form>
</div>

@if($selectedSection)
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <form action="{{ route($storeRoute) }}" method="POST">
            @csrf
            <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
            <input type="hidden" name="date" value="{{ $date }}">

            <div class="px-5 py-3.5 border-b border-slate-100 flex justify-between items-center">
                <div class="font-bold text-slate-900 text-sm">{{ $selectedSection->schoolClass->name }} – {{ $selectedSection->name }} · {{ $date }}</div>
                <button class="px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Save Attendance</button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr><th class="text-center px-4 py-2.5 w-16">Roll</th><th class="text-left px-4 py-2.5">Student</th><th class="text-left px-4 py-2.5">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($students as $st)
                            @php($current = $existing[$st->id] ?? 'present')
                            <tr>
                                <td class="px-4 py-3 text-center font-bold text-slate-700">{{ $st->roll }}</td>
                                <td class="px-4 py-3"><div class="font-medium text-slate-900">{{ $st->user->name }}</div><div class="text-xs text-slate-400">{{ $st->student_no }}</div></td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-3 text-xs font-semibold">
                                        @foreach(['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'leave' => 'Leave'] as $val => $lbl)
                                            <label class="flex items-center gap-1.5 cursor-pointer">
                                                <input type="radio" name="status[{{ $st->id }}]" value="{{ $val }}" @checked($current === $val)>
                                                <span class="{{ match($val){ 'present' => 'text-emerald-700', 'absent' => 'text-rose-600', 'late' => 'text-amber-600', default => 'text-slate-600' } }}">{{ $lbl }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-slate-400">No active students in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    </div>
@endif
@endsection
