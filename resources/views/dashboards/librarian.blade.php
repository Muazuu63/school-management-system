@extends('layouts.app')
@section('title', 'Librarian Dashboard')
@section('page_title', 'Library Operations Dashboard')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Book Titles</div>
        <div class="text-3xl font-bold text-gray-900 tabular-nums mt-2">{{ $stats['titles'] }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Available Copies</div>
        <div class="text-3xl font-bold text-emerald-700 tabular-nums mt-2">{{ $stats['available_copies'] }}</div>
        <div class="text-xs text-gray-500 mt-1">of {{ $stats['total_copies'] }} total</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Currently Issued</div>
        <div class="text-3xl font-bold text-amber-600 tabular-nums mt-2">{{ $stats['issued'] }}</div>
    </div>
    <div class="erp-stat">
        <div class="text-xs font-medium text-gray-500">Overdue Books</div>
        <div class="text-3xl font-bold text-rose-600 tabular-nums mt-2">{{ $stats['overdue'] }}</div>
    </div>
</div>

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <h2 class="font-semibold text-gray-900 text-sm">Active Issued Books</h2>
        <a href="{{ route('librarian.library') }}" class="erp-btn-primary text-xs">Manage Books &amp; Issue</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs font-medium text-gray-500 border-b border-gray-100">
                <tr><th class="text-left px-4 py-2.5">Book</th><th class="text-left px-4 py-2.5">Student</th><th class="text-left px-4 py-2.5">Due Date</th><th class="text-right px-4 py-2.5">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($activeIssues as $issue)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-2.5 font-medium text-gray-900">{{ $issue->book->title }}</td>
                        <td class="px-4 py-2.5">{{ $issue->student->user->name }} ({{ $issue->student->student_no }})</td>
                        <td class="px-4 py-2.5 {{ $issue->due_on->isPast() ? 'text-rose-600 font-semibold' : 'text-gray-600' }}">{{ $issue->due_on->format('d M Y') }}</td>
                        <td class="px-4 py-2.5 text-right">
                            <form action="{{ route('librarian.library.return', $issue) }}" method="POST">@csrf
                                <button class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500">Return</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">All books are currently in the library.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
