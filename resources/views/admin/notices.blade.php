@extends('layouts.app')
@section('title', 'Notices & Inbox')
@section('page_title', 'Notices & Contact Messages')

@section('content')
<div class="grid lg:grid-cols-12 gap-5">
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 p-5 h-fit">
        <h2 class="font-bold text-slate-900 mb-3">Publish New Notice</h2>
        <form action="{{ route('admin.notices.store') }}" method="POST" class="space-y-3">
            @csrf
            <input type="text" name="title" required placeholder="Notice Title" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <select name="audience" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="all">Everyone (Public + All Portals)</option>
                <option value="public">Public Website Only</option>
                <option value="teachers">Teachers Only</option>
                <option value="students">Students Only</option>
                <option value="parents">Parents Only</option>
            </select>
            <textarea name="body" rows="4" required placeholder="Write notice details..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
            <label class="flex items-center gap-2 text-xs text-slate-700"><input type="checkbox" name="is_pinned" value="1"> Pin to top</label>
            <button class="w-full py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">Publish Notice</button>
        </form>
    </div>

    <div class="lg:col-span-7 space-y-5">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h2 class="font-bold text-slate-900 mb-3">Published Notices</h2>
            <div class="space-y-2.5 text-sm">
                @foreach($notices as $n)
                    <div class="flex justify-between items-start gap-3 border border-slate-100 rounded-xl p-3.5">
                        <div>
                            <div class="font-semibold text-slate-900">{{ $n->title }}</div>
                            <div class="text-xs text-slate-500 mt-0.5">{{ ucfirst($n->audience) }} · {{ optional($n->published_at)->format('d M Y') }}</div>
                        </div>
                        <form action="{{ route('admin.notices.destroy', $n) }}" method="POST">@csrf @method('DELETE')
                            <button class="text-xs text-rose-600 font-semibold hover:underline">Delete</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <h2 class="font-bold text-slate-900 mb-3">Contact Inbox</h2>
            <div class="space-y-2.5 text-sm">
                @forelse($messages as $m)
                    <div class="border border-slate-100 rounded-xl p-3.5 {{ $m->is_read ? 'opacity-60' : 'bg-indigo-50/40' }}">
                        <div class="flex justify-between items-center gap-2">
                            <div class="font-semibold text-slate-900">{{ $m->subject }}</div>
                            @if(!$m->is_read)
                                <form action="{{ route('admin.messages.read', $m) }}" method="POST">@csrf
                                    <button class="text-xs font-semibold text-indigo-600 hover:underline">Mark read</button>
                                </form>
                            @endif
                        </div>
                        <div class="text-xs text-slate-500">{{ $m->name }} · {{ $m->phone ?? $m->email }}</div>
                        <p class="text-xs text-slate-700 mt-1">{{ $m->message }}</p>
                    </div>
                @empty
                    <div class="text-center py-4 text-slate-400 text-xs">No contact messages yet.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
