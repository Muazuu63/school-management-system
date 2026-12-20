@extends('layouts.app')
@section('title', 'Marks Entry')
@section('page_title', 'Exam Marks Entry (Draft / Submit / Approve)')

@section('content')
@php($baseRoute = $isTeacher ? 'teacher.marks' : 'admin.marks')
@php($storeRoute = $isTeacher ? 'teacher.marks.store' : 'admin.marks.store')

<div class="bg-white rounded-2xl border border-slate-200 p-5">
    <form action="{{ route($baseRoute) }}" method="GET" class="grid sm:grid-cols-4 gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Exam</label>
            <select name="exam_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Select Exam</option>
                @foreach($exams as $ex)<option value="{{ $ex->id }}" @selected($selectedExam?->id === $ex->id)>{{ $ex->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Section</label>
            <select name="section_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Select Section</option>
                @foreach($sections as $s)<option value="{{ $s->id }}" @selected($selectedSection?->id === $s->id)>{{ $s->schoolClass->name }} – {{ $s->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Subject</label>
            <select name="subject_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">Select Subject</option>
                @foreach($subjects as $sub)<option value="{{ $sub->id }}" @selected($selectedSubject?->id === $sub->id)>{{ $sub->schoolClass->name }}: {{ $sub->name }}</option>@endforeach
            </select>
        </div>
        <button class="py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">Load Sheet</button>
    </form>
</div>

@if($selectedExam && $selectedSection && $selectedSubject)
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <form action="{{ route($storeRoute) }}" method="POST">
            @csrf
            <input type="hidden" name="exam_id" value="{{ $selectedExam->id }}">
            <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
            <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">

            <div class="px-5 py-3.5 border-b border-slate-100 flex flex-wrap justify-between items-center gap-3">
                <div class="text-sm font-bold text-slate-900">{{ $selectedExam->name }} · {{ $selectedSubject->name }} (Full: {{ $selectedSubject->full_marks }})</div>
                <div class="flex gap-2">
                    <button name="submit_action" value="draft" class="px-3.5 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold">Save Draft</button>
                    <button name="submit_action" value="submitted" class="px-3.5 py-1.5 rounded-lg bg-amber-500 text-white text-xs font-semibold">Submit for Approval</button>
                    @if(!$isTeacher)
                        <button name="submit_action" value="approved" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Save &amp; Approve</button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr><th class="px-4 py-2.5 text-center w-16">Roll</th><th class="px-4 py-2.5 text-left">Student</th><th class="px-4 py-2.5 text-left w-36">Marks</th><th class="px-4 py-2.5 text-center w-28">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($students as $st)
                            @php($m = $existingMarks->get($st->id))
                            <tr>
                                <td class="px-4 py-2.5 text-center font-bold">{{ $st->roll }}</td>
                                <td class="px-4 py-2.5">{{ $st->user->name }} <span class="text-xs text-slate-400">({{ $st->student_no }})</span></td>
                                <td class="px-4 py-2.5">
                                    <input type="number" step="0.01" min="0" max="{{ $selectedSubject->full_marks }}" name="marks[{{ $st->id }}]" value="{{ $m?->marks_obtained }}"
                                           @disabled($isTeacher && $m?->status === 'approved')
                                           class="w-28 rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm disabled:bg-slate-100">
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    @if($m)
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ match($m->status){ 'approved' => 'bg-emerald-100 text-emerald-700', 'submitted' => 'bg-amber-100 text-amber-800', 'returned' => 'bg-rose-100 text-rose-700', default => 'bg-slate-100 text-slate-600' } }}">{{ ucfirst($m->status) }}</span>
                                    @else
                                        <span class="text-xs text-slate-400">New</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>
    </div>
@endif
@endsection
