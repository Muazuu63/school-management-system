@extends('layouts.app')
@section('title', 'Librarian Dashboard')
@section('page_title', 'Library Operations Dashboard')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Book Titles</div>
        <div class="text-3xl font-extrabold text-indigo-700 mt-1">{{ $stats['titles'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Available Copies</div>
        <div class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $stats['available_copies'] }}</div>
        <div class="text-[11px] text-slate-500">of {{ $stats['total_copies'] }} total</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Currently Issued</div>
        <div class="text-3xl font-extrabold text-amber-600 mt-1">{{ $stats['issued'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Overdue Books</div>
        <div class="text-3xl font-extrabold text-rose-600 mt-1">{{ $stats['overdue'] }}</div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-5">
    <div class="flex justify-between items-center mb-3">
        <h2 class="font-bold text-slate-900">Active Issued Books</h2>
        <a href="{{ route('librarian.library') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">Manage Books &amp; Issue</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr><th class="text-left px-3 py-2">Book</th><th class="text-left px-3 py-2">Student</th><th class="text-left px-3 py-2">Due Date</th><th class="text-right px-3 py-2">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($activeIssues as $issue)
                    <tr>
                        <td class="px-3 py-2 font-medium">{{ $issue->book->title }}</td>
                        <td class="px-3 py-2">{{ $issue->student->user->name }} ({{ $issue->student->student_no }})</td>
                        <td class="px-3 py-2 {{ $issue->due_on->isPast() ? 'text-rose-600 font-semibold' : '' }}">{{ $issue->due_on->format('d M Y') }}</td>
                        <td class="px-3 py-2 text-right">
                            <form action="{{ route('librarian.library.return', $issue) }}" method="POST">@csrf
                                <button class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Return</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-3 py-6 text-center text-slate-400">All books are currently in the library.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
