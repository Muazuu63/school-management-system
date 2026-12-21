@extends('layouts.app')
@section('title', 'Student List')
@section('page_title', 'My Students')

@section('content')
<div class="erp-card p-5">
    <form action="{{ route('teacher.students') }}" method="GET" class="flex flex-wrap gap-3 items-end">
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Search</label>
            <input type="text" name="q" value="{{ $searchTerm }}" placeholder="Name, Student ID, or Guardian Phone..." class="erp-input">
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section</label>
            <select name="section_id" class="erp-input min-w-[180px]">
                <option value="">All Classes</option>
                @foreach($sections as $sec)
                    @php
                        $secLabel = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                    @endphp
                    <option value="{{ $sec->id }}" @selected($selectedSectionId === $sec->id)>{{ $secLabel }} ({{ $sec->students_count }})</option>
                @endforeach
            </select>
        </div>
        <button class="erp-btn-primary">Filter</button>
        <a href="{{ route('teacher.students.remove', array_filter(['section_id' => $selectedSectionId])) }}" class="px-4 py-2 rounded-lg bg-rose-50 text-rose-700 ring-1 ring-rose-200 text-sm font-semibold hover:bg-rose-100">Remove Students</a>
    </form>
</div>

@if(! $showStudents)
    <!-- Step 1: Class-wise Cards -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900">Select a Class to View Students</h2>
            <span class="text-xs text-gray-500">{{ $sections->count() }} class(es)</span>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($sections as $sec)
                @php
                    $secLabel = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                @endphp
                <a href="{{ route('teacher.students', ['section_id' => $sec->id]) }}"
                   class="erp-card p-5 hover:ring-2 hover:ring-amber-400 transition group flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <div class="text-lg font-bold text-gray-900 group-hover:text-amber-700 transition truncate">{{ $secLabel }}</div>
                        <div class="text-xs text-gray-500 mt-1">
                            {{ $sec->room ? 'Room '.$sec->room.' · ' : '' }}Click to view student list →
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $sec->students_count }}</div>
                        <div class="text-[11px] font-medium text-gray-400">students</div>
                    </div>
                </a>
            @empty
                <div class="sm:col-span-2 lg:col-span-3 erp-card p-10 text-center text-gray-400 text-sm">
                    No classes assigned yet.
                </div>
            @endforelse
        </div>
    </div>
@else
    <!-- Step 2: Students Table for Selected Class / Search -->
    @php
        $headingLabel = $selectedSection
            ? ($selectedSection->name === 'None' ? $selectedSection->schoolClass->name : $selectedSection->schoolClass->name.' – '.$selectedSection->name)
            : 'Search Results';
        $studentTotal = $students instanceof \Illuminate\Pagination\LengthAwarePaginator ? $students->total() : $students->count();
    @endphp
    <div class="erp-table-wrap">
        <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
            <div class="flex items-center gap-3">
                <a href="{{ route('teacher.students') }}" class="erp-btn-secondary text-xs py-1.5 px-3">← All Classes</a>
                <div>
                    <h2 class="font-bold text-gray-900 text-sm">{{ $headingLabel }}</h2>
                    <div class="text-xs text-gray-500">{{ $studentTotal }} active student(s)</div>
                </div>
            </div>
            @if($selectedSection)
                <a href="{{ route('teacher.students.remove', ['section_id' => $selectedSection->id]) }}" class="text-xs font-semibold text-rose-600 hover:underline">
                    Remove Students from {{ $headingLabel }} →
                </a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                    <tr>
                        <th class="text-center px-4 py-2.5 w-20">Serial No</th>
                        <th class="text-left px-4 py-2.5">Student</th>
                        <th class="text-left px-4 py-2.5">Student ID</th>
                        <th class="text-left px-4 py-2.5">Class</th>
                        <th class="text-left px-4 py-2.5">Guardian</th>
                        <th class="text-right px-4 py-2.5">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($students as $st)
                        @php
                            $classLabel = $st->section->name === 'None'
                                ? $st->schoolClass->name
                                : $st->schoolClass->name.' – '.$st->section->name;
                        @endphp
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-3 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3 font-medium text-gray-900">{{ $st->user->name }}</td>
                            <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-600">{{ $st->student_no }}</td>
                            <td class="px-4 py-3 text-gray-700">{{ $classLabel }}</td>
                            <td class="px-4 py-3 text-xs text-gray-600">
                                <div>{{ $st->guardian_name }}</div>
                                <div class="text-gray-400">{{ $st->guardian_phone }}</div>
                            </td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <a href="{{ route('students.id-card', $st) }}" class="text-xs font-semibold text-gray-700 hover:underline">ID Card</a>
                                @if($latestExam)
                                    <a href="{{ route('results.card', [$latestExam, $st]) }}" class="text-xs font-semibold text-amber-600 hover:underline">Result Card</a>
                                @endif
                                <form action="{{ route('teacher.students.destroy', $st) }}" method="POST" class="inline" onsubmit="return confirm('আপনি কি নিশ্চিত {{ addslashes($st->user->name) }} ({{ $st->student_no }}) কে রিমুভ করতে চান? (আগে অটো ব্যাকআপ নেওয়া হবে)');">@csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No students found in this class.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($students instanceof \Illuminate\Pagination\LengthAwarePaginator)
            <div class="p-4 border-t border-gray-100">{{ $students->links() }}</div>
        @endif
    </div>
@endif
@endsection
