@extends('layouts.public')
@section('title', ($school['school_name'] ?? 'Sunrise Model School').' — Home')

@section('content')
<section class="relative overflow-hidden bg-gradient-to-br from-indigo-950 via-indigo-900 to-slate-900 text-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-16 sm:py-24 grid lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-7 space-y-6">
            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs font-semibold text-emerald-300">
                Academic Session {{ date('Y') }} · Admissions Open
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold leading-tight tracking-tight">
                {{ $school['school_name'] ?? 'Sunrise Model School' }}
            </h1>
            <p class="text-indigo-100/90 text-base sm:text-lg max-w-2xl">
                {{ $school['tagline'] ?? 'A modern digital school platform connecting administrators, teachers, students, and parents seamlessly.' }}
            </p>
            <div class="flex flex-wrap gap-3 pt-2">
                <a href="{{ route('public.admission') }}" class="px-6 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white font-semibold text-sm shadow-lg shadow-emerald-950/30 transition">Apply for Admission</a>
                <a href="{{ route('public.results') }}" class="px-6 py-3 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white font-semibold text-sm transition">Check Exam Results</a>
            </div>
        </div>

        <div class="lg:col-span-5 grid grid-cols-2 gap-4">
            <div class="rounded-2xl bg-white/10 backdrop-blur border border-white/15 p-5">
                <div class="text-3xl font-extrabold text-emerald-300">{{ $stats['students'] }}</div>
                <div class="text-xs text-indigo-100 mt-1">Active Students</div>
            </div>
            <div class="rounded-2xl bg-white/10 backdrop-blur border border-white/15 p-5">
                <div class="text-3xl font-extrabold text-white">{{ $stats['teachers'] }}</div>
                <div class="text-xs text-indigo-100 mt-1">Dedicated Staff</div>
            </div>
            <div class="rounded-2xl bg-white/10 backdrop-blur border border-white/15 p-5">
                <div class="text-3xl font-extrabold text-amber-300">{{ $stats['classes'] }}</div>
                <div class="text-xs text-indigo-100 mt-1">Classes Running</div>
            </div>
            <div class="rounded-2xl bg-white/10 backdrop-blur border border-white/15 p-5">
                <div class="text-3xl font-extrabold text-sky-300">{{ $stats['exams'] }}</div>
                <div class="text-xs text-indigo-100 mt-1">Published Results</div>
            </div>
        </div>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 -mt-8 relative z-10">
    <div class="grid md:grid-cols-3 gap-4">
        <a href="{{ route('login.portal') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md hover:border-indigo-300 transition">
            <div class="text-xs font-bold text-emerald-600 uppercase tracking-wider">Portal</div>
            <div class="font-bold text-slate-900 mt-1">Student &amp; Parent Login</div>
            <p class="text-xs text-slate-500 mt-1">View routine, attendance, published GPA results, and fee statements.</p>
        </a>
        <a href="{{ route('login.staff') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md hover:border-indigo-300 transition">
            <div class="text-xs font-bold text-indigo-600 uppercase tracking-wider">Management</div>
            <div class="font-bold text-slate-900 mt-1">Staff &amp; Admin Workspace</div>
            <p class="text-xs text-slate-500 mt-1">Separate dashboards for Super Admin, Admin, Teacher, Accountant &amp; Librarian.</p>
        </a>
        <a href="{{ route('public.results') }}" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm hover:shadow-md hover:border-indigo-300 transition">
            <div class="text-xs font-bold text-amber-600 uppercase tracking-wider">Academics</div>
            <div class="font-bold text-slate-900 mt-1">Online Result Lookup</div>
            <p class="text-xs text-slate-500 mt-1">Instant subject-wise marksheet, GPA, and class merit position lookup.</p>
        </a>
    </div>
</section>

<section class="max-w-7xl mx-auto px-4 sm:px-6 mt-14 grid lg:grid-cols-12 gap-8">
    <div class="lg:col-span-8">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-slate-900">Latest Notices</h2>
            <a href="{{ route('public.notices') }}" class="text-sm font-semibold text-indigo-600 hover:underline">View all</a>
        </div>
        <div class="space-y-3">
            @forelse($notices as $notice)
                <article class="bg-white rounded-2xl border border-slate-200 p-5 hover:border-indigo-200 transition">
                    <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                        @if($notice->is_pinned)
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 font-semibold">Pinned</span>
                        @endif
                        <span>{{ optional($notice->published_at)->format('d M Y') }}</span>
                    </div>
                    <h3 class="font-bold text-slate-900">{{ $notice->title }}</h3>
                    <p class="text-sm text-slate-600 mt-1 line-clamp-2">{{ $notice->body }}</p>
                </article>
            @empty
                <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center text-sm text-slate-500">No notices published yet.</div>
            @endforelse
        </div>
    </div>

    <div class="lg:col-span-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h2 class="text-lg font-bold text-slate-900">Key Highlights</h2>
            <ul class="space-y-3 text-sm text-slate-600">
                <li class="flex gap-2.5"><span class="text-emerald-600 font-bold">✓</span> 7 role-based dedicated portals</li>
                <li class="flex gap-2.5"><span class="text-emerald-600 font-bold">✓</span> Clash-free weekly class timetable</li>
                <li class="flex gap-2.5"><span class="text-emerald-600 font-bold">✓</span> Marks approval &amp; lock workflow</li>
                <li class="flex gap-2.5"><span class="text-emerald-600 font-bold">✓</span> bKash, Nagad, Bank &amp; Cash fees</li>
                <li class="flex gap-2.5"><span class="text-emerald-600 font-bold">✓</span> Library issue/return with fines</li>
                <li class="flex gap-2.5"><span class="text-emerald-600 font-bold">✓</span> Append-only security audit trail</li>
            </ul>
        </div>
    </div>
</section>
@endsection
