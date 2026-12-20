@extends('layouts.app')
@section('title', 'Homework Submissions')
@section('page_title', 'Homework Submissions')

@section('content')
<div class="erp-card p-5 flex flex-wrap justify-between items-center gap-3">
    <div>
        <div class="text-xs font-semibold uppercase text-amber-600">
            {{ $homework->section?->name === 'None' ? $homework->schoolClass?->name : $homework->schoolClass?->name.' – '.$homework->section?->name }}
            · {{ $homework->subject?->name }}
        </div>
        <h2 class="text-base font-bold text-gray-900 mt-0.5">{{ $homework->title }}</h2>
        <div class="text-xs text-gray-500 mt-0.5">Due: {{ $homework->due_date?->format('d M Y') }} @if($homework->max_marks) · Max Marks: {{ $homework->max_marks }} @endif</div>
    </div>
    <a href="{{ auth()->user()->hasRole('teacher') ? route('teacher.homework') : route('admin.homework') }}" class="erp-btn-secondary text-xs">← Back to Homework</a>
</div>

<div class="erp-table-wrap">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Student</th>
                    <th class="px-4 py-2.5 text-left">Submission</th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                    <th class="px-4 py-2.5 text-left">Grade / Feedback</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($homework->submissions as $sub)
                    <tr class="align-top hover:bg-gray-50/60">
                        <td class="px-4 py-3">
                            <div class="font-medium text-gray-900">{{ $sub->student?->user?->name }}</div>
                            <div class="text-xs font-mono text-gray-500">{{ $sub->student?->student_no }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-700 max-w-md">
                            <div>{{ $sub->answer_text }}</div>
                            @if($sub->attachment_url)
                                <a href="{{ $sub->attachment_url }}" target="_blank" class="text-amber-600 hover:underline mt-1 inline-block">View Attachment →</a>
                            @endif
                            <div class="text-[11px] text-gray-400 mt-1">{{ $sub->submitted_at?->format('d M Y, h:i A') }}</div>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $sub->status === 'graded' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' }}">
                                {{ ucfirst($sub->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            @if(! $isReadOnly)
                                <form action="{{ auth()->user()->hasRole('teacher') ? route('teacher.homework.grade', $sub) : route('admin.homework.grade', $sub) }}" method="POST" class="flex flex-wrap gap-2 items-center">
                                    @csrf
                                    <input type="number" step="0.5" min="0" max="100" name="marks_awarded" value="{{ $sub->marks_awarded }}" placeholder="Marks" class="erp-input text-xs py-1 w-20">
                                    <input type="text" name="feedback" value="{{ $sub->feedback }}" placeholder="Feedback" class="erp-input text-xs py-1 w-40">
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-white text-xs font-semibold hover:bg-emerald-500">Save</button>
                                </form>
                            @else
                                <div class="text-xs text-gray-600">{{ $sub->marks_awarded ?? '—' }} {{ $sub->feedback ? '· '.$sub->feedback : '' }}</div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No submissions received yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
