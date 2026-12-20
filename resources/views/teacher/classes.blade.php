@extends('layouts.app')
@section('title', 'Class List')
@section('page_title', 'My Assigned Classes')

@section('content')
<div class="flex flex-wrap justify-between items-center gap-3">
    <p class="text-sm text-gray-500">Classes and sections currently assigned to you.</p>
    <a href="{{ route('teacher.attendance', ['import' => 1]) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
        + Create Class &amp; Import Students
    </a>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
    @forelse($sections as $sec)
        @php
            $label = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
            $secAssignments = $assignmentsBySection->get($sec->id, collect());
            $isClassTeacher = $secAssignments->contains('is_class_teacher', true);
        @endphp
        <div class="erp-card p-5 space-y-4">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $label }}</h2>
                    <div class="text-xs text-gray-500 mt-0.5">{{ $sec->room ? 'Room '.$sec->room.' · ' : '' }}Capacity: {{ $sec->capacity }}</div>
                </div>
                @if($isClassTeacher)
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-200">Class Teacher</span>
                @endif
            </div>

            <div class="flex items-center gap-4 text-sm">
                <div>
                    <span class="text-xs text-gray-500 block">Active Students</span>
                    <span class="text-2xl font-bold text-gray-900 tabular-nums">{{ $sec->students_count }}</span>
                </div>
                <div class="border-l border-gray-200 pl-4 min-w-0">
                    <span class="text-xs text-gray-500 block">Assigned Subjects</span>
                    <span class="text-xs font-medium text-gray-700">
                        {{ $secAssignments->pluck('subject.name')->filter()->join(', ') ?: ($isClassTeacher ? 'All Class Subjects' : '—') }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-100">
                <a href="{{ route('teacher.attendance', ['section_id' => $sec->id]) }}" class="erp-btn-primary text-xs">Attendance</a>
                <a href="{{ route('teacher.students', ['section_id' => $sec->id]) }}" class="erp-btn-secondary text-xs">Students</a>
            </div>
        </div>
    @empty
        <div class="sm:col-span-2 lg:col-span-3 erp-card p-10 text-center text-gray-400 text-sm">
            No classes assigned yet. Click <strong>+ Create Class &amp; Import Students</strong> to start!
        </div>
    @endforelse
</div>
@endsection
