@extends('layouts.app')
@section('title', 'Parent Portal')
@section('page_title', 'Parent / Guardian Dashboard')

@section('content')
<div class="space-y-5">
    @forelse($childrenData as $entry)
        @php($child = $entry['student'])
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-slate-900">{{ $child->user->name }}</h2>
                    <div class="text-xs text-slate-500 mt-0.5">ID: {{ $child->student_no }} · {{ $child->schoolClass->name }} ({{ $child->section->name }}) · Roll {{ $child->roll }}</div>
                </div>
                <a href="{{ route('students.id-card', $child) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-xs font-semibold hover:bg-slate-50">View ID Card</a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-xs text-slate-500 uppercase font-semibold">Attendance</div>
                    <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $entry['present'] }} / {{ $entry['total_attendance'] }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-xs text-slate-500 uppercase font-semibold">Latest GPA</div>
                    <div class="text-2xl font-extrabold text-indigo-700 mt-1">{{ $entry['result'] ? $entry['result']['gpa'] : '—' }}</div>
                    <div class="text-xs text-slate-500">{{ $entry['result'] ? ($latestExam?->name.' · Rank #'.$entry['result']['rank']) : 'Not published' }}</div>
                </div>
                <div class="rounded-xl bg-slate-50 p-4">
                    <div class="text-xs text-slate-500 uppercase font-semibold">Fee Due</div>
                    <div class="text-2xl font-extrabold {{ bccomp($entry['due'], '0.00', 2) > 0 ? 'text-rose-600' : 'text-emerald-700' }} mt-1">{{ \App\Support\Money::format($entry['due']) }}</div>
                </div>
            </div>
        </div>
    @empty
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-slate-500">No children linked to this parent account yet.</div>
    @endforelse

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h3 class="font-bold text-slate-900 mb-3">School Notices</h3>
        <div class="space-y-2 text-sm">
            @foreach($notices as $n)
                <div class="border border-slate-100 rounded-xl px-4 py-2.5">
                    <div class="font-semibold text-slate-900">{{ $n->title }}</div>
                    <div class="text-xs text-slate-500">{{ optional($n->published_at)->format('d M Y') }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
