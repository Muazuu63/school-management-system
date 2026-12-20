@extends('layouts.app')
@section('title', 'Marks Revision Log')
@section('page_title', 'Marks Revision Audit Log')

@section('content')
<div class="erp-card p-5">
    <form action="{{ route('admin.marks.revisions') }}" method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Exam</label>
            <select name="exam_id" class="erp-input min-w-[200px]">
                <option value="">All Exams</option>
                @foreach($exams as $ex)
                    <option value="{{ $ex->id }}" @selected(request('exam_id') == $ex->id)>{{ $ex->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject</label>
            <select name="subject_id" class="erp-input min-w-[200px]">
                <option value="">All Subjects</option>
                @foreach($subjects as $sub)
                    <option value="{{ $sub->id }}" @selected(request('subject_id') == $sub->id)>{{ $sub->schoolClass->name }}: {{ $sub->name }}</option>
                @endforeach
            </select>
        </div>
        <button class="erp-btn-primary">Filter</button>
    </form>
</div>

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 font-bold text-sm text-gray-900">Append-Only Revision History</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50/80 uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Time</th>
                    <th class="px-4 py-2.5 text-left">Student</th>
                    <th class="px-4 py-2.5 text-left">Exam / Subject</th>
                    <th class="px-4 py-2.5 text-center">Old → New Marks</th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                    <th class="px-4 py-2.5 text-left">Source</th>
                    <th class="px-4 py-2.5 text-left">Changed By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($revisions as $rev)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-2.5 text-gray-500 whitespace-nowrap">{{ $rev->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="px-4 py-2.5 font-medium text-gray-900">{{ $rev->student?->user?->name }} <span class="font-mono text-gray-400">({{ $rev->student?->student_no }})</span></td>
                        <td class="px-4 py-2.5 text-gray-700">{{ $rev->exam?->name }} · {{ $rev->subject?->name }}</td>
                        <td class="px-4 py-2.5 text-center font-mono font-semibold">
                            <span class="text-gray-400">{{ $rev->old_value ?? '—' }}</span> → <span class="text-emerald-700">{{ $rev->new_value }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-center text-gray-600">{{ $rev->old_status ?? 'new' }} → <strong>{{ $rev->new_status }}</strong></td>
                        <td class="px-4 py-2.5 text-gray-500">{{ $rev->source }}</td>
                        <td class="px-4 py-2.5 text-gray-700">{{ $rev->changer?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">No mark revisions recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3 border-t border-gray-100">{{ $revisions->links() }}</div>
</div>
@endsection
