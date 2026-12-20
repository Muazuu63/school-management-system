@extends('layouts.app')
@section('title', 'Attendance')
@section('page_title', 'Class Attendance Register')

@section('content')
@php
    $baseRoute = $isTeacher ? 'teacher.attendance' : 'admin.attendance';
    $storeRoute = $isTeacher ? 'teacher.attendance.store' : 'admin.attendance.store';
@endphp

<div class="erp-card p-5">
    <form action="{{ route($baseRoute) }}" method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section</label>
            <select name="section_id" required class="erp-input min-w-[200px]">
                <option value="">Select section</option>
                @foreach($sections as $sec)
                    <option value="{{ $sec->id }}" @selected($selectedSection?->id === $sec->id)>{{ $sec->schoolClass->name }} – {{ $sec->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Date</label>
            <input type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" class="erp-input">
        </div>
        <button class="erp-btn-primary">Load Students</button>
    </form>
</div>

@if($selectedSection)
    @php
        $initialStatuses = [];
        foreach ($students as $st) {
            $initialStatuses[$st->id] = $existing[$st->id] ?? 'present';
        }
    @endphp
    <div class="erp-table-wrap"
         x-data="{
             statuses: @js($initialStatuses),
             bulk: '',
             setAll(val) {
                 this.bulk = val;
                 Object.keys(this.statuses).forEach(id => this.statuses[id] = val);
             },
             syncBulk() {
                 const vals = Object.values(this.statuses);
                 if (vals.length === 0) { this.bulk = ''; return; }
                 if (vals.every(v => v === 'present')) { this.bulk = 'present'; }
                 else if (vals.every(v => v === 'absent')) { this.bulk = 'absent'; }
                 else { this.bulk = ''; }
             },
             countOf(type) {
                 return Object.values(this.statuses).filter(v => v === type).length;
             }
         }"
         x-init="syncBulk()">
        <form action="{{ route($storeRoute) }}" method="POST">
            @csrf
            <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
            <input type="hidden" name="date" value="{{ $date }}">

            <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                <div class="font-bold text-gray-900 text-sm">{{ $selectedSection->schoolClass->name }} – {{ $selectedSection->name }} · {{ $date }}</div>
                <button class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm transition">Save Attendance</button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                        <tr>
                            <th class="text-center px-4 py-2.5 w-16">Roll</th>
                            <th class="text-left px-4 py-2.5">Student</th>
                            <th class="text-left px-4 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @if($students->isNotEmpty())
                            <tr class="bg-amber-50/60 border-b border-amber-200/70">
                                <td class="px-4 py-2.5 text-center text-xs font-bold text-amber-700">ALL</td>
                                <td class="px-4 py-2.5 text-xs font-semibold text-gray-600">
                                    Quick Mark All
                                    <span class="ml-2 font-normal text-gray-500 hidden sm:inline">
                                        (P: <strong class="text-emerald-700" x-text="countOf('present')"></strong> ·
                                         A: <strong class="text-rose-600" x-text="countOf('absent')"></strong> ·
                                         L: <strong class="text-amber-600" x-text="countOf('late')"></strong> ·
                                         Lv: <strong class="text-gray-700" x-text="countOf('leave')"></strong>)
                                    </span>
                                </td>
                                <td class="px-4 py-2.5">
                                    <div class="flex flex-wrap gap-4 text-xs font-bold">
                                        <label class="flex items-center gap-1.5 cursor-pointer text-emerald-700">
                                            <input type="radio" name="_bulk_attendance" value="present" :checked="bulk === 'present'" @change="setAll('present')" class="accent-emerald-600">
                                            <span>All Present</span>
                                        </label>
                                        <label class="flex items-center gap-1.5 cursor-pointer text-rose-600">
                                            <input type="radio" name="_bulk_attendance" value="absent" :checked="bulk === 'absent'" @change="setAll('absent')" class="accent-rose-600">
                                            <span>All Absent</span>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                        @endif

                        @forelse($students as $st)
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-3 text-center font-bold text-gray-700">{{ $st->roll }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $st->user->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $st->student_no }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-3 text-xs font-semibold">
                                        @foreach(['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'leave' => 'Leave'] as $val => $lbl)
                                            <label class="flex items-center gap-1.5 cursor-pointer">
                                                <input type="radio"
                                                       name="status[{{ $st->id }}]"
                                                       value="{{ $val }}"
                                                       x-model="statuses[{{ $st->id }}]"
                                                       @change="syncBulk()"
                                                       class="{{ match($val){ 'present' => 'accent-emerald-600', 'absent' => 'accent-rose-600', 'late' => 'accent-amber-500', default => 'accent-gray-600' } }}">
                                                <span class="{{ match($val){ 'present' => 'text-emerald-700', 'absent' => 'text-rose-600', 'late' => 'text-amber-600', default => 'text-gray-600' } }}">{{ $lbl }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-8 text-center text-gray-400">No active students in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    </div>
@endif
@endsection
