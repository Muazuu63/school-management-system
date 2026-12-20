@extends('layouts.public')
@section('title', 'Notice Board')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
    <h1 class="text-2xl font-bold text-slate-900 mb-6">Notice Board</h1>
    <div class="space-y-4">
        @forelse($notices as $notice)
            <article class="bg-white rounded-2xl border border-slate-200 p-6">
                <div class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                    @if($notice->is_pinned)
                        <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Pinned</span>
                    @endif
                    <span>{{ optional($notice->published_at)->format('d M Y, h:i A') }}</span>
                </div>
                <h2 class="text-lg font-bold text-slate-900">{{ $notice->title }}</h2>
                <p class="text-sm text-slate-600 mt-2 whitespace-pre-line">{{ $notice->body }}</p>
            </article>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500 text-sm">No notices found.</div>
        @endforelse
    </div>
    <div class="mt-6">{{ $notices->links() }}</div>
</div>
@endsection
