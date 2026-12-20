<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — {{ \App\Models\Setting::getValue('school_name', 'EduCore SMS') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen" x-data="{ sidebarOpen: false }">
    @php
        $user = auth()->user();
        $role = $user->roleValue();
        $schoolName = \App\Models\Setting::getValue('school_name', 'Sunrise Model School');

        $nav = match ($role) {
            'super_admin' => [
                ['label' => 'System Overview', 'route' => 'superadmin.dashboard', 'active' => 'superadmin.dashboard'],
                ['label' => 'Users & Roles', 'route' => 'superadmin.users', 'active' => 'superadmin.users'],
                ['label' => 'Audit Trail', 'route' => 'superadmin.audit-logs', 'active' => 'superadmin.audit-logs'],
                ['label' => 'School Settings', 'route' => 'superadmin.settings', 'active' => 'superadmin.settings'],
                ['label' => 'Admin Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
                ['label' => 'Students', 'route' => 'admin.students', 'active' => 'admin.students*'],
                ['label' => 'Admissions', 'route' => 'admin.admissions', 'active' => 'admin.admissions*'],
                ['label' => 'Academics & Staff', 'route' => 'admin.academics', 'active' => 'admin.academics*'],
                ['label' => 'Attendance', 'route' => 'admin.attendance', 'active' => 'admin.attendance*'],
                ['label' => 'Timetable', 'route' => 'admin.timetable', 'active' => 'admin.timetable*'],
                ['label' => 'Exams & Approval', 'route' => 'admin.exams', 'active' => 'admin.exams*'],
                ['label' => 'Marks Entry', 'route' => 'admin.marks', 'active' => 'admin.marks*'],
                ['label' => 'Fees & Invoices', 'route' => 'admin.fees', 'active' => 'admin.fees*'],
                ['label' => 'Library', 'route' => 'admin.library', 'active' => 'admin.library*'],
                ['label' => 'Notices & Inbox', 'route' => 'admin.notices', 'active' => 'admin.notices*'],
            ],
            'admin' => [
                ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard'],
                ['label' => 'Admissions', 'route' => 'admin.admissions', 'active' => 'admin.admissions*'],
                ['label' => 'Students', 'route' => 'admin.students', 'active' => 'admin.students*'],
                ['label' => 'Academics & Staff', 'route' => 'admin.academics', 'active' => 'admin.academics*'],
                ['label' => 'Attendance', 'route' => 'admin.attendance', 'active' => 'admin.attendance*'],
                ['label' => 'Timetable', 'route' => 'admin.timetable', 'active' => 'admin.timetable*'],
                ['label' => 'Exams & Approval', 'route' => 'admin.exams', 'active' => 'admin.exams*'],
                ['label' => 'Marks Entry', 'route' => 'admin.marks', 'active' => 'admin.marks*'],
                ['label' => 'Fees & Invoices', 'route' => 'admin.fees', 'active' => 'admin.fees*'],
                ['label' => 'Library', 'route' => 'admin.library', 'active' => 'admin.library*'],
                ['label' => 'Notices & Inbox', 'route' => 'admin.notices', 'active' => 'admin.notices*'],
            ],
            'teacher' => [
                ['label' => 'My Dashboard', 'route' => 'teacher.dashboard', 'active' => 'teacher.dashboard'],
                ['label' => 'My Timetable', 'route' => 'teacher.timetable', 'active' => 'teacher.timetable'],
                ['label' => 'Mark Attendance', 'route' => 'teacher.attendance', 'active' => 'teacher.attendance*'],
                ['label' => 'Enter Marks', 'route' => 'teacher.marks', 'active' => 'teacher.marks*'],
            ],
            'student' => [
                ['label' => 'My Dashboard', 'route' => 'student.dashboard', 'active' => 'student.dashboard'],
                ['label' => 'Class Routine', 'route' => 'student.timetable', 'active' => 'student.timetable'],
            ],
            'parent' => [
                ['label' => 'Children Overview', 'route' => 'parent.dashboard', 'active' => 'parent.dashboard'],
            ],
            'accountant' => [
                ['label' => 'Accounts Dashboard', 'route' => 'accountant.dashboard', 'active' => 'accountant.dashboard'],
                ['label' => 'Fees & Collection', 'route' => 'accountant.fees', 'active' => 'accountant.fees*'],
            ],
            'librarian' => [
                ['label' => 'Library Dashboard', 'route' => 'librarian.dashboard', 'active' => 'librarian.dashboard'],
                ['label' => 'Books & Issue', 'route' => 'librarian.library', 'active' => 'librarian.library*'],
            ],
            default => [],
        };
    @endphp

    <div class="flex min-h-screen">
        <!-- Mobile backdrop -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 bg-slate-900/50 z-30 lg:hidden no-print"></div>

        <!-- Sidebar -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed lg:static inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-200 flex flex-col transition-transform lg:translate-x-0 no-print">
            <div class="h-16 px-5 flex items-center gap-3 border-b border-slate-800">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 to-emerald-400 text-white font-extrabold flex items-center justify-center">E</div>
                <div class="min-w-0">
                    <div class="font-bold text-white text-sm truncate">{{ $schoolName }}</div>
                    <div class="text-[11px] text-emerald-400 font-medium">{{ $user->roleEnum()->label() }}</div>
                </div>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-sm">
                @foreach($nav as $item)
                    @php($isActive = request()->routeIs($item['active']))
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center px-3.5 py-2.5 rounded-xl font-medium transition {{ $isActive ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="p-3 border-t border-slate-800 space-y-1 text-xs">
                <a href="{{ route('home') }}" class="block px-3.5 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">Public Website</a>
                <a href="{{ route('password.form') }}" class="block px-3.5 py-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800">Change Password</a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-left px-3.5 py-2 rounded-lg text-rose-400 hover:bg-rose-950/60 hover:text-rose-300 font-semibold">Sign Out</button>
                </form>
            </div>
        </aside>

        <!-- Main content -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-20 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600" aria-label="Open menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 truncate">@yield('page_title', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <div class="text-right hidden sm:block leading-tight">
                        <div class="text-sm font-semibold text-slate-800">{{ $user->name }}</div>
                        <div class="text-[11px] text-slate-500">ID: {{ $user->login }}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">{{ $user->roleEnum()->label() }}</span>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-5">
                @if(session('ok'))
                    <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium no-print">{{ session('ok') }}</div>
                @endif
                @if(session('error'))
                    <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm font-medium no-print">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm no-print">
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
