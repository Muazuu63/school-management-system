@extends('layouts.app')
@section('title', 'Parent Portal')
@section('page_title', 'Parent / Guardian Dashboard')

@section('content')
<div class="space-y-5">
    @forelse($childrenData as $entry)
        @php($child = $entry['student'])
        <div class="erp-card p-6 space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-3 border-b border-gray-100 pb-4">
                <div>
                    <h2 class="text-xl font-bold text-gray-900">{{ $child->user->name }}</h2>
                    <div class="text-xs text-gray-500 mt-0.5">ID: {{ $child->student_no }} · {{ $child->schoolClass->name }} ({{ $child->section->name }}) · Roll {{ $child->roll }}</div>
                </div>
                <a href="{{ route('students.id-card', $child) }}" class="erp-btn-secondary text-xs">View ID Card</a>
            </div>
            <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
                <div class="rounded-lg bg-gray-50 p-4 ring-1 ring-gray-950/5">
                    <div class="text-xs text-gray-500 font-medium">Attendance</div>
                    <div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">{{ $entry['present'] }} / {{ $entry['total_attendance'] }}</div>
                </div>
                <div class="rounded-lg bg-gray-50 p-4 ring-1 ring-gray-950/5">
                    <div class="text-xs text-gray-500 font-medium">Latest GPA</div>
                    <div class="text-2xl font-bold text-gray-900 tabular-nums mt-1">{{ $entry['result'] ? $entry['result']['gpa'] : '—' }}</div>
                    <div class="text-xs text-amber-600 mt-0.5 flex items-center justify-between gap-2">
                        <span>{{ $entry['result'] ? ($latestExam?->name.' · Rank #'.$entry['result']['rank']) : 'Not published' }}</span>
                        @if($latestExam && $entry['result'])
                            <a href="{{ route('results.card', [$latestExam, $child]) }}" class="underline font-semibold">Result Card</a>
                        @endif
                    </div>
                </div>
                <div class="rounded-lg bg-gray-50 p-4 ring-1 ring-gray-950/5">
                    <div class="text-xs text-gray-500 font-medium">Fee Due</div>
                    <div class="text-2xl font-bold tabular-nums {{ bccomp($entry['due'], '0.00', 2) > 0 ? 'text-rose-600' : 'text-emerald-700' }} mt-1">{{ \App\Support\Money::format($entry['due']) }}</div>
                </div>
            </div>
        </div>
    @empty
        <div class="erp-card p-8 text-center text-gray-500">No children linked to this parent account yet.</div>
    @endforelse

    <div class="erp-card overflow-hidden">
        <div class="px-5 py-3.5 border-b border-gray-100 font-semibold text-sm text-gray-900">School Notices</div>
        <div class="divide-y divide-gray-100 text-sm">
            @foreach($notices as $n)
                <div class="px-5 py-3">
                    <div class="font-semibold text-gray-900">{{ $n->title }}</div>
                    <div class="text-xs text-gray-500">{{ optional($n->published_at)->format('d M Y') }}</div>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection
