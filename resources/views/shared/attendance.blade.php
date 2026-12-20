@extends('layouts.app')
@section('title', 'Attendance')
@section('page_title', $isReadOnly ? 'Attendance Report (Read-Only)' : 'Class Attendance Register')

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
        <button class="erp-btn-primary">View Attendance</button>
    </form>
</div>

@if($selectedSection)
    @php
        $counts = ['present' => 0, 'absent' => 0, 'late' => 0, 'leave' => 0, 'unmarked' => 0];
        $initialStatuses = [];
        $hasMarkedRecords = false;

        foreach ($students as $st) {
            $status = $existing[$st->id] ?? null;
            if ($status && isset($counts[$status])) {
                $counts[$status]++;
                $initialStatuses[$st->id] = $status;
                $hasMarkedRecords = true;
            } else {
                $counts['unmarked']++;
                $initialStatuses[$st->id] = 'present';
            }
        }
    @endphp

    <div class="space-y-4"
         x-data="{
             editing: false,
             statuses: @js($initialStatuses),
             original: @js($initialStatuses),
             bulk: '',
             startEdit() {
                 this.statuses = { ...this.original };
                 this.syncBulk();
                 this.editing = true;
             },
             cancelEdit() {
                 this.statuses = { ...this.original };
                 this.editing = false;
             },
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
         }">

        <!-- Summary Cards (always shown first) -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            <div class="erp-stat py-3"><div class="text-xs text-gray-500">Present</div><div class="text-2xl font-bold text-emerald-700 tabular-nums">{{ $counts['present'] }}</div></div>
            <div class="erp-stat py-3"><div class="text-xs text-gray-500">Absent</div><div class="text-2xl font-bold text-rose-600 tabular-nums">{{ $counts['absent'] }}</div></div>
            <div class="erp-stat py-3"><div class="text-xs text-gray-500">Late</div><div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $counts['late'] }}</div></div>
            <div class="erp-stat py-3"><div class="text-xs text-gray-500">Leave</div><div class="text-2xl font-bold text-gray-700 tabular-nums">{{ $counts['leave'] }}</div></div>
            <div class="erp-stat py-3"><div class="text-xs text-gray-500">Not Marked</div><div class="text-2xl font-bold text-gray-400 tabular-nums">{{ $counts['unmarked'] }}</div></div>
        </div>

        <!-- VIEW MODE (Default for Super Admin, Admin & Teacher) -->
        <div x-show="!editing" class="erp-table-wrap">
            <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                <div class="font-bold text-gray-900 text-sm">{{ $selectedSection->schoolClass->name }} – {{ $selectedSection->name }} · {{ $date }}</div>
                @if($isReadOnly)
                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View · Marked by Teachers / Admin</span>
                @elseif($students->isNotEmpty())
                    <button type="button" @click="startEdit()" class="erp-btn-primary text-xs">
                        {{ $hasMarkedRecords ? 'Edit Attendance' : 'Take Attendance' }}
                    </button>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                        <tr>
                            <th class="text-center px-4 py-2.5 w-16">Roll</th>
                            <th class="text-left px-4 py-2.5">Student</th>
                            <th class="text-center px-4 py-2.5">Status</th>
                            <th class="text-left px-4 py-2.5">Marked By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($students as $st)
                            @php
                                $rec = $records->get($st->id);
                            @endphp
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-3 text-center font-bold text-gray-700">{{ $st->roll }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ $st->user->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $st->student_no }}</div>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if($rec)
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold {{ match($rec->status){
                                            'present' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                            'absent' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                            'late' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                            default => 'bg-gray-100 text-gray-700 ring-1 ring-gray-200',
                                        } }}">{{ ucfirst($rec->status) }}</span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-gray-50 text-gray-400 ring-1 ring-gray-200">Not marked</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs text-gray-500">
                                    {{ $rec?->marker?->name ?? '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No active students in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Editable panel for Admin and Teacher -->
        @if(! $isReadOnly)
            <div x-show="editing" x-cloak class="erp-table-wrap">
                <form action="{{ route($storeRoute) }}" method="POST">
                    @csrf
                    <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
                    <input type="hidden" name="date" value="{{ $date }}">

                    <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                        <div class="font-bold text-gray-900 text-sm">
                            Editing: {{ $selectedSection->schoolClass->name }} – {{ $selectedSection->name }} · {{ $date }}
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="cancelEdit()" class="erp-btn-secondary text-xs">Cancel</button>
                            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm transition">Save Attendance</button>
                        </div>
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

                                @foreach($students as $st)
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
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </form>
            </div>
        @endif
    </div>
@endif
@endsection
