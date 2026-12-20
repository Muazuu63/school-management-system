@extends('layouts.app')
@section('title', 'Exams & Approval')
@section('page_title', 'Examinations, Marks Approval & Publishing')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-5">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-3">
        <h2 class="font-bold text-slate-900">Create Examination</h2>
        <span class="text-xs font-semibold px-3 py-1 rounded-full bg-amber-50 text-amber-700 border border-amber-200">
            Pending Submitted Marks: {{ $pendingMarksCount }}
        </span>
    </div>
    <form action="{{ route('admin.exams.store') }}" method="POST" class="grid sm:grid-cols-5 gap-3">
        @csrf
        <input type="text" name="name" required placeholder="e.g. Final Exam 2026" class="rounded-xl border border-slate-300 px-3 py-2 text-sm sm:col-span-2">
        <input type="text" name="term" placeholder="Term (opt)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="date" name="starts_on" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <div class="flex gap-2">
            <input type="date" name="ends_on" required class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <button class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold shrink-0">Create</button>
        </div>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="text-left px-4 py-3">Exam</th>
                    <th class="text-left px-4 py-3">Dates</th>
                    <th class="text-center px-4 py-3">Marks</th>
                    <th class="text-center px-4 py-3">Published</th>
                    <th class="text-right px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($exams as $exam)
                    <tr>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $exam->name }}<div class="text-xs font-normal text-slate-500">{{ $exam->academicYear?->name }}</div></td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $exam->starts_on->format('d M') }} – {{ $exam->ends_on->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-center">{{ $exam->marks_count }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $exam->is_published ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ $exam->is_published ? 'Published' : 'Hidden' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                            <a href="{{ route('admin.exams.merit', $exam) }}" class="px-2.5 py-1 rounded-lg border border-slate-300 text-xs font-semibold hover:bg-slate-50">Merit List</a>
                            <form action="{{ route('admin.exams.approve-marks', $exam) }}" method="POST" class="inline">@csrf
                                <button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Approve Submitted</button>
                            </form>
                            <form action="{{ route('admin.exams.return-marks', $exam) }}" method="POST" class="inline">@csrf
                                <button class="px-2.5 py-1 rounded-lg bg-amber-500 text-white text-xs font-semibold hover:bg-amber-600">Return</button>
                            </form>
                            <form action="{{ route('admin.exams.publish', $exam) }}" method="POST" class="inline">@csrf
                                <button class="px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">{{ $exam->is_published ? 'Unpublish' : 'Publish' }}</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
