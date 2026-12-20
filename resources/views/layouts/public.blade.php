<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', \App\Models\Setting::getValue('school_name', 'EduCore School'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-800" x-data="{ menu: false }">
    @php($schoolName = \App\Models\Setting::getValue('school_name', 'Sunrise Model School'))
    @php($ticker = \App\Models\Setting::getValue('notice_ticker'))

    @if($ticker)
        <div class="bg-indigo-950 text-indigo-100 text-xs py-2 px-4 no-print">
            <div class="max-w-7xl mx-auto flex items-center gap-3 overflow-hidden">
                <span class="shrink-0 bg-emerald-500 text-white font-semibold px-2 py-0.5 rounded-full text-[10px] uppercase tracking-wider">Notice</span>
                <p class="truncate">{{ $ticker }}</p>
            </div>
        </div>
    @endif

    <header class="sticky top-0 z-40 bg-white/95 backdrop-blur border-b border-slate-200/80 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-600 to-emerald-500 text-white font-extrabold flex items-center justify-center shadow-sm">E</div>
                <div class="leading-tight">
                    <div class="font-bold text-slate-900 text-sm sm:text-base">{{ $schoolName }}</div>
                    <div class="text-[11px] text-slate-500 hidden sm:block">EIIN: {{ \App\Models\Setting::getValue('eiin', '104521') }} · Est. {{ \App\Models\Setting::getValue('established_year', '1998') }}</div>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-1 text-sm font-medium text-slate-600">
                <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 hover:text-indigo-700">Home</a>
                <a href="{{ route('public.notices') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 hover:text-indigo-700">Notices</a>
                <a href="{{ route('public.results') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 hover:text-indigo-700">Results</a>
                <a href="{{ route('public.admission') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 hover:text-indigo-700">Admission</a>
                <a href="{{ route('public.contact') }}" class="px-3 py-2 rounded-lg hover:bg-slate-100 hover:text-indigo-700">Contact</a>
            </nav>

            <div class="hidden md:flex items-center gap-2">
                @auth
                    <a href="{{ route(auth()->user()->dashboardRoute()) }}" class="px-4 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition">My Dashboard</a>
                @else
                    <a href="{{ route('login.portal') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-slate-700 text-sm font-semibold hover:border-indigo-400 hover:text-indigo-700 transition">Student / Parent</a>
                    <a href="{{ route('login.staff') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 transition shadow-sm">Staff Login</a>
                @endauth
            </div>

            <button @click="menu = !menu" class="md:hidden p-2 rounded-lg border border-slate-200 text-slate-600" aria-label="Menu">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>

        <div x-show="menu" x-cloak class="md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-2 text-sm">
            <a href="{{ route('home') }}" class="block py-1.5 font-medium text-slate-700">Home</a>
            <a href="{{ route('public.notices') }}" class="block py-1.5 font-medium text-slate-700">Notices</a>
            <a href="{{ route('public.results') }}" class="block py-1.5 font-medium text-slate-700">Results</a>
            <a href="{{ route('public.admission') }}" class="block py-1.5 font-medium text-slate-700">Admission</a>
            <a href="{{ route('public.contact') }}" class="block py-1.5 font-medium text-slate-700">Contact</a>
            <div class="pt-2 flex gap-2 border-t border-slate-100">
                <a href="{{ route('login.portal') }}" class="flex-1 text-center py-2 rounded-lg border border-slate-300 font-semibold text-slate-700">Student/Parent</a>
                <a href="{{ route('login.staff') }}" class="flex-1 text-center py-2 rounded-lg bg-indigo-600 text-white font-semibold">Staff</a>
            </div>
        </div>
    </header>

    <main class="flex-1">
        @if(session('ok'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
                <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium">{{ session('ok') }}</div>
            </div>
        @endif
        @if(session('error'))
            <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-4">
                <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-medium">{{ session('error') }}</div>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-slate-900 text-slate-300 mt-16 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid md:grid-cols-3 gap-8 text-sm">
            <div>
                <div class="font-bold text-white text-base mb-2">{{ $schoolName }}</div>
                <p class="text-slate-400">{{ \App\Models\Setting::getValue('tagline', 'Excellence in education, discipline, and character.') }}</p>
            </div>
            <div>
                <div class="font-semibold text-white mb-2">Quick Links</div>
                <div class="space-y-1.5 text-slate-400">
                    <a href="{{ route('public.admission') }}" class="block hover:text-white">Online Admission</a>
                    <a href="{{ route('public.results') }}" class="block hover:text-white">Exam Results</a>
                    <a href="{{ route('public.notices') }}" class="block hover:text-white">Notice Board</a>
                    <a href="{{ route('public.contact') }}" class="block hover:text-white">Contact Office</a>
                </div>
            </div>
            <div>
                <div class="font-semibold text-white mb-2">Contact</div>
                <p class="text-slate-400">{{ \App\Models\Setting::getValue('address', 'Dhaka, Bangladesh') }}</p>
                <p class="text-slate-400 mt-1">{{ \App\Models\Setting::getValue('phone', '+880 1700-000000') }}</p>
                <p class="text-slate-400 mt-1">{{ \App\Models\Setting::getValue('email', 'info@sunriseschool.edu.bd') }}</p>
            </div>
        </div>
        <div class="border-t border-slate-800 text-center text-xs text-slate-500 py-4">
            &copy; {{ date('Y') }} {{ $schoolName }}. Powered by EduCore SMS (Laravel 13).
        </div>
    </footer>
</body>
</html>
