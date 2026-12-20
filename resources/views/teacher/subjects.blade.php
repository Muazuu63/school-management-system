@extends('layouts.app')
@section('title', 'Subject List')
@section('page_title', 'My Assigned Subjects')

@section('content')
<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <h2 class="font-semibold text-gray-900 text-sm">Subjects ({{ $subjects->count() }})</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="text-left px-4 py-2.5">Subject</th>
                    <th class="text-left px-4 py-2.5">Code</th>
                    <th class="text-left px-4 py-2.5">Class</th>
                    <th class="text-right px-4 py-2.5">Full Marks</th>
                    <th class="text-right px-4 py-2.5">Pass Marks</th>
                    <th class="text-right px-4 py-2.5">Quick Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($subjects as $sub)
                    @php
                        $firstSec = $sectionsByClass->get($sub->school_class_id, collect())->first();
                    @endphp
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3 font-semibold text-gray-900">{{ $sub->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $sub->code }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $sub->schoolClass->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $sub->full_marks }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-gray-500">{{ $sub->pass_marks }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('teacher.marks', array_filter(['section_id' => $firstSec?->id, 'subject_id' => $sub->id])) }}"
                               class="text-xs font-semibold text-amber-600 hover:underline">Enter Marks →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No subjects assigned to your classes yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
