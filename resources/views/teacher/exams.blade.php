@extends('layouts.app')
@section('title', 'Exam Schedule')
@section('page_title', 'Examination Schedule')

@section('content')
<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <h2 class="font-semibold text-gray-900 text-sm">Examinations ({{ $exams->count() }})</h2>
        <span class="text-xs text-gray-500">Read-Only Schedule</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="text-left px-4 py-2.5">Exam Name</th>
                    <th class="text-left px-4 py-2.5">Session</th>
                    <th class="text-left px-4 py-2.5">Dates</th>
                    <th class="text-center px-4 py-2.5">Status</th>
                    <th class="text-right px-4 py-2.5">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($exams as $exam)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3 font-semibold text-gray-900">
                            {{ $exam->name }}
                            @if($exam->term)<div class="text-xs font-normal text-gray-500">{{ $exam->term }} Term</div>@endif
                        </td>
                        <td class="px-4 py-3 text-gray-600">{{ $exam->academicYear?->name }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $exam->starts_on->format('d M') }} – {{ $exam->ends_on->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $exam->is_published ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200' }}">
                                {{ $exam->is_published ? 'Published' : 'Upcoming / Draft' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('teacher.marks', ['exam_id' => $exam->id]) }}" class="text-xs font-semibold text-amber-600 hover:underline">Enter Marks</a>
                            <a href="{{ route('teacher.results', ['exam_id' => $exam->id]) }}" class="text-xs font-semibold text-gray-700 hover:underline">Results</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No exams scheduled yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
