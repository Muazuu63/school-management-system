@extends('layouts.app')
@section('title', 'My Classes')
@section('page_title', 'My Classes & Subjects')

@section('content')
@php
    $secLabel = $student->section?->name === 'None'
        ? $student->schoolClass?->name
        : $student->schoolClass?->name.' – '.$student->section?->name;
@endphp

<div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
    <div class="erp-stat"><div class="text-xs text-gray-500">Class &amp; Section</div><div class="text-lg font-bold text-gray-900 mt-1">{{ $secLabel }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Academic Year</div><div class="text-lg font-bold text-gray-900 mt-1">{{ $student->academicYear?->name ?? 'Current' }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Student ID / Roll</div><div class="text-lg font-bold text-amber-700 font-mono mt-1">{{ $student->student_no }} · #{{ $student->roll }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Class Teacher</div><div class="text-lg font-bold text-gray-900 mt-1 truncate">{{ $classTeacher ?? 'Not assigned' }}</div></div>
</div>

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <div class="font-bold text-sm text-gray-900">Enrolled Subjects ({{ $subjects->count() }})</div>
        <a href="{{ route('student.timetable') }}" class="erp-btn-secondary text-xs">View Class Routine</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-center w-20">Serial No</th>
                    <th class="px-4 py-2.5 text-left">Subject</th>
                    <th class="px-4 py-2.5 text-left">Code</th>
                    <th class="px-4 py-2.5 text-center">Full Marks</th>
                    <th class="px-4 py-2.5 text-center">Pass Marks</th>
                    <th class="px-4 py-2.5 text-left">Subject Teacher</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($subjects as $sub)
                    @php
                        $assigned = $teachersBySubject->get($sub->id);
                    @endphp
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $sub->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $sub->code }}</td>
                        <td class="px-4 py-3 text-center tabular-nums">{{ $sub->full_marks }}</td>
                        <td class="px-4 py-3 text-center tabular-nums">{{ $sub->pass_marks }}</td>
                        <td class="px-4 py-3 text-xs text-gray-700">{{ $assigned?->employee?->user?->name ?? ($classTeacher ?? '—') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No subjects assigned to your class yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
