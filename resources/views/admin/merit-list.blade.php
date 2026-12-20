@extends('layouts.app')
@section('title', 'Merit List')
@section('page_title', 'Merit List — '.$exam->name)

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-4 flex flex-wrap justify-between items-center gap-3 no-print">
    <form method="GET" class="flex gap-2 items-center">
        <select name="class_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            @foreach($classes as $c)<option value="{{ $c->id }}" @selected($selectedClassId == $c->id)>{{ $c->name }}</option>@endforeach
        </select>
        <button class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Load Merit List</button>
    </form>
    <button onclick="window.print()" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-semibold">Print</button>
</div>

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="text-center px-4 py-3">Rank</th>
                    <th class="text-left px-4 py-3">ID</th>
                    <th class="text-left px-4 py-3">Student</th>
                    <th class="text-left px-4 py-3">Section</th>
                    <th class="text-right px-4 py-3">Total</th>
                    <th class="text-center px-4 py-3">GPA</th>
                    <th class="text-center px-4 py-3">Status</th>
                    <th class="text-right px-4 py-3 no-print">Result</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($rows as $row)
                    <tr>
                        <td class="px-4 py-3 text-center font-bold text-indigo-700">#{{ $row['rank'] }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $row['student']->student_no }}</td>
                        <td class="px-4 py-3 font-medium">{{ $row['student']->user->name }}</td>
                        <td class="px-4 py-3">{{ $row['student']->section->name }} (Roll {{ $row['student']->roll }})</td>
                        <td class="px-4 py-3 text-right">{{ $row['total_obtained'] }} / {{ $row['total_full'] }}</td>
                        <td class="px-4 py-3 text-center font-bold">{{ $row['gpa'] }} ({{ $row['letter'] }})</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $row['passed'] ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $row['passed'] ? 'Passed' : 'Failed' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right no-print">
                            <a href="{{ route('results.card', [$exam, $row['student']]) }}" class="text-xs font-semibold text-amber-600 hover:underline">Result Card</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No marks entered for this class yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
