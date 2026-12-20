@extends('layouts.app')
@section('title', 'Library')
@section('page_title', 'Library Books, Issue & Return')

@section('content')
@php($prefix = auth()->user()->hasRole('librarian') ? 'librarian.library' : 'admin.library')

<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 text-sm mb-3">Add New Book</h2>
        <form action="{{ route($prefix.'.books.store') }}" method="POST" class="grid sm:grid-cols-2 gap-2.5">
            @csrf
            <input type="text" name="title" required placeholder="Book Title" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="author" required placeholder="Author" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="isbn" placeholder="ISBN (opt)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="category" placeholder="Category" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="shelf" placeholder="Shelf" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="number" name="total_copies" required min="1" value="5" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <button class="sm:col-span-2 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Add Book</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 text-sm mb-3">Issue Book to Student</h2>
        <form action="{{ route($prefix.'.issue') }}" method="POST" class="space-y-2.5">
            @csrf
            <select name="book_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($books as $b)<option value="{{ $b->id }}">{{ $b->title }} ({{ $b->available_copies }} avail.)</option>@endforeach
            </select>
            <select name="student_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($students as $s)<option value="{{ $s->id }}">{{ $s->user->name }} ({{ $s->student_no }})</option>@endforeach
            </select>
            <div class="flex gap-2">
                <input type="date" name="due_on" required value="{{ now()->addDays(14)->toDateString() }}" class="flex-1 rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <button class="px-5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-semibold">Issue</button>
            </div>
        </form>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 font-bold text-sm text-slate-900">Catalog</div>
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="text-left px-4 py-2">Title</th><th class="text-left px-4 py-2">Author</th><th class="text-center px-4 py-2">Stock</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($books as $b)
                    <tr><td class="px-4 py-2.5 font-medium">{{ $b->title }}</td><td class="px-4 py-2.5 text-slate-500">{{ $b->author }}</td><td class="px-4 py-2.5 text-center font-semibold">{{ $b->available_copies }}/{{ $b->total_copies }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-slate-100 font-bold text-sm text-slate-900">Recent Issues</div>
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="text-left px-4 py-2">Book / Student</th><th class="text-left px-4 py-2">Due</th><th class="text-right px-4 py-2">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($issues as $iss)
                    <tr>
                        <td class="px-4 py-2.5"><div class="font-medium">{{ $iss->book->title }}</div><div class="text-xs text-slate-400">{{ $iss->student->user->name }}</div></td>
                        <td class="px-4 py-2.5 text-xs">{{ $iss->due_on->format('d M Y') }}</td>
                        <td class="px-4 py-2.5 text-right">
                            @if($iss->status === 'issued')
                                <form action="{{ route($prefix.'.return', $iss) }}" method="POST">@csrf
                                    <button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold">Return</button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Returned</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
