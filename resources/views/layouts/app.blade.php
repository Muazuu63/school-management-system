<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard') — {{ \App\Models\Setting::getValue('school_name', 'EduCore ERP') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-50 text-gray-900 min-h-screen" x-data="{ sidebarOpen: false, sidebarCollapsed: false, userMenu: false, notifOpen: false }">
    @php
        $user = auth()->user();
        $role = $user->roleValue();
        $schoolName = \App\Models\Setting::getValue('school_name', 'Sunrise Model School');

        $pendingUsersCount = in_array($role, ['super_admin'], true)
            ? \App\Models\User::query()->where('is_active', false)->count()
            : 0;
        $pendingAdmissionsCount = in_array($role, ['super_admin', 'admin'], true)
            ? \App\Models\Admission::query()->where('status', 'pending')->count()
            : 0;
        $submittedMarksCount = in_array($role, ['super_admin', 'admin'], true)
            ? \App\Models\Mark::query()->where('status', 'submitted')->count()
            : 0;
        $overdueBooksCount = in_array($role, ['super_admin', 'admin', 'librarian'], true)
            ? \App\Models\BookIssue::query()->where('status', 'issued')->whereDate('due_on', '<', today())->count()
            : 0;
        $unpaidInvoicesCount = in_array($role, ['super_admin', 'admin', 'accountant'], true)
            ? \App\Models\FeeInvoice::query()->where('status', '!=', 'paid')->count()
            : 0;

        $totalNotif = $pendingUsersCount + $pendingAdmissionsCount + $submittedMarksCount + $overdueBooksCount;

        $icons = [
            'home' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>',
            'users' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>',
            'shield' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/>',
            'cog' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.343 3.94c.09-.542.56-.94 1.11-.94h1.093c.55 0 1.02.398 1.11.94l.149.894c.07.424.384.764.78.93.398.164.855.142 1.205-.108l.737-.527a1.125 1.125 0 011.45.12l.773.774c.39.389.44 1.002.12 1.45l-.527.737c-.25.35-.272.806-.107 1.204.165.397.505.71.93.78l.893.15c.543.09.94.56.94 1.109v1.094c0 .55-.397 1.02-.94 1.11l-.893.149c-.425.07-.765.383-.93.78-.165.398-.143.854.107 1.204l.527.738c.32.447.269 1.06-.12 1.45l-.774.773a1.125 1.125 0 01-1.449.12l-.738-.527c-.35-.25-.806-.272-1.203-.107-.397.165-.71.505-.781.929l-.149.894c-.09.542-.56.94-1.11.94h-1.094c-.55 0-1.019-.398-1.11-.94l-.148-.894c-.071-.424-.384-.764-.781-.93-.398-.164-.854-.142-1.204.108l-.738.527c-.447.32-1.06.269-1.45-.12l-.773-.774a1.125 1.125 0 01-.12-1.45l.527-.737c.25-.35.273-.806.108-1.204-.165-.397-.505-.71-.93-.78l-.894-.15c-.542-.09-.94-.56-.94-1.109v-1.094c0-.55.398-1.02.94-1.11l.894-.149c.424-.07.765-.383.93-.78.165-.398.143-.854-.107-1.204l-.527-.738a1.125 1.125 0 01.12-1.45l.773-.773a1.125 1.125 0 011.45-.12l.737.527c.35.25.807.272 1.204.107.397-.165.71-.505.78-.929l.15-.894z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>',
            'cap' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.436 60.436 0 00-.491 6.347A48.627 48.627 0 0112 20.904a48.627 48.627 0 018.232-4.41 60.46 60.46 0 00-.491-6.347m-15.482 0a50.57 50.57 0 00-2.658-.813A59.905 59.905 0 0112 3.493a59.902 59.902 0 0110.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.697 50.697 0 0112 13.489a50.702 50.702 0 017.74-3.342"/>',
            'inbox' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 13.5h3.86a2.25 2.25 0 012.012 1.244l.256.512a2.25 2.25 0 002.013 1.244h3.218a2.25 2.25 0 002.013-1.244l.256-.512a2.25 2.25 0 012.013-1.244h3.859m-19.5.338V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 00-2.15-1.588H6.911a2.25 2.25 0 00-2.15 1.588L2.35 13.177a2.25 2.25 0 00-.1.661z"/>',
            'book' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25"/>',
            'calendar' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>',
            'check' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
            'chart' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>',
            'pencil' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>',
            'cash' => '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/>',
            'trash' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>',
            'megaphone' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535"/>',
        ];

        $groups = match ($role) {
            'super_admin' => [
                'Governance' => [
                    ['label' => 'System Overview', 'route' => 'superadmin.dashboard', 'active' => 'superadmin.dashboard', 'icon' => 'home', 'badge' => 0],
                    ['label' => 'Users & Roles', 'route' => 'superadmin.users', 'active' => 'superadmin.users', 'icon' => 'users', 'badge' => $pendingUsersCount, 'badgeClass' => 'bg-amber-100 text-amber-800'],
                    ['label' => 'Audit Trail', 'route' => 'superadmin.audit-logs', 'active' => 'superadmin.audit-logs', 'icon' => 'shield', 'badge' => 0],
                    ['label' => 'School Settings', 'route' => 'superadmin.settings', 'active' => 'superadmin.settings', 'icon' => 'cog', 'badge' => 0],
                    ['label' => 'Data Backups', 'route' => 'admin.backups', 'active' => 'admin.backups*', 'icon' => 'inbox', 'badge' => 0],
                ],
                'Academics' => [
                    ['label' => 'Admin Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'chart', 'badge' => 0],
                    ['label' => 'Admissions', 'route' => 'admin.admissions', 'active' => 'admin.admissions*', 'icon' => 'inbox', 'badge' => $pendingAdmissionsCount, 'badgeClass' => 'bg-amber-100 text-amber-800'],
                    ['label' => 'Students', 'route' => 'admin.students', 'active' => 'admin.students*', 'icon' => 'cap', 'badge' => 0],
                    ['label' => 'Promotions & History', 'route' => 'admin.promotions', 'active' => 'admin.promotions*', 'icon' => 'users', 'badge' => 0],
                    ['label' => 'Attendance', 'route' => 'admin.attendance', 'active' => 'admin.attendance', 'icon' => 'check', 'badge' => 0],
                    ['label' => 'View Attendance', 'route' => 'admin.attendance.view', 'active' => 'admin.attendance.view', 'icon' => 'chart', 'badge' => 0],
                    ['label' => 'Homework', 'route' => 'admin.homework', 'active' => 'admin.homework*', 'icon' => 'book', 'badge' => 0],
                    ['label' => 'Exams & Approval', 'route' => 'admin.exams', 'active' => 'admin.exams*', 'icon' => 'chart', 'badge' => $submittedMarksCount, 'badgeClass' => 'bg-amber-100 text-amber-800'],
                    ['label' => 'Marks Report', 'route' => 'admin.marks', 'active' => 'admin.marks', 'icon' => 'pencil', 'badge' => 0],
                    ['label' => 'Marks Revisions', 'route' => 'admin.marks.revisions', 'active' => 'admin.marks.revisions', 'icon' => 'shield', 'badge' => 0],
                ],
                'Class & Staff' => [
                    ['label' => 'Class', 'route' => 'admin.academics', 'active' => 'admin.academics*', 'icon' => 'cap', 'badge' => 0],
                    ['label' => 'Staff', 'route' => 'admin.staff', 'active' => 'admin.staff*', 'icon' => 'users', 'badge' => 0],
                    ['label' => 'Routine', 'route' => 'admin.timetable', 'active' => 'admin.timetable*', 'icon' => 'calendar', 'badge' => 0],
                ],
                'HR & Payroll' => [
                    ['label' => 'Leave Management', 'route' => 'admin.leaves', 'active' => 'admin.leaves*', 'icon' => 'calendar', 'badge' => 0],
                    ['label' => 'Staff Payroll', 'route' => 'admin.payroll', 'active' => 'admin.payroll*', 'icon' => 'cash', 'badge' => 0],
                ],
                'Finance & Ops' => [
                    ['label' => 'Fees & Invoices', 'route' => 'admin.fees', 'active' => 'admin.fees*', 'icon' => 'cash', 'badge' => $unpaidInvoicesCount, 'badgeClass' => 'bg-gray-100 text-gray-700'],
                    ['label' => 'Library', 'route' => 'admin.library', 'active' => 'admin.library*', 'icon' => 'book', 'badge' => $overdueBooksCount, 'badgeClass' => 'bg-rose-100 text-rose-700'],
                    ['label' => 'Certificates & TC', 'route' => 'admin.certificates', 'active' => 'admin.certificates*', 'icon' => 'shield', 'badge' => 0],
                    ['label' => 'Notices & Inbox', 'route' => 'admin.notices', 'active' => 'admin.notices*', 'icon' => 'megaphone', 'badge' => 0],
                ],
                'Reports' => [
                    ['label' => 'Attendance Report', 'route' => 'admin.reports.attendance', 'active' => 'admin.reports.attendance', 'icon' => 'chart', 'badge' => 0],
                    ['label' => 'Academic Report', 'route' => 'admin.reports.academic', 'active' => 'admin.reports.academic', 'icon' => 'cap', 'badge' => 0],
                ],
            ],
            'admin' => [
                'Overview' => [
                    ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'home', 'badge' => 0],
                ],
                'Academics' => [
                    ['label' => 'Admissions', 'route' => 'admin.admissions', 'active' => 'admin.admissions*', 'icon' => 'inbox', 'badge' => $pendingAdmissionsCount, 'badgeClass' => 'bg-amber-100 text-amber-800'],
                    ['label' => 'Students', 'route' => 'admin.students', 'active' => 'admin.students', 'icon' => 'cap', 'badge' => 0],
                    ['label' => 'Remove Students', 'route' => 'admin.students.remove', 'active' => 'admin.students.remove', 'icon' => 'trash', 'badge' => 0],
                    ['label' => 'Promotions & History', 'route' => 'admin.promotions', 'active' => 'admin.promotions*', 'icon' => 'users', 'badge' => 0],
                    ['label' => 'Attendance', 'route' => 'admin.attendance', 'active' => 'admin.attendance', 'icon' => 'check', 'badge' => 0],
                    ['label' => 'View Attendance', 'route' => 'admin.attendance.view', 'active' => 'admin.attendance.view', 'icon' => 'chart', 'badge' => 0],
                    ['label' => 'Homework', 'route' => 'admin.homework', 'active' => 'admin.homework*', 'icon' => 'book', 'badge' => 0],
                    ['label' => 'Exams & Approval', 'route' => 'admin.exams', 'active' => 'admin.exams*', 'icon' => 'chart', 'badge' => $submittedMarksCount, 'badgeClass' => 'bg-amber-100 text-amber-800'],
                    ['label' => 'Marks Entry', 'route' => 'admin.marks', 'active' => 'admin.marks', 'icon' => 'pencil', 'badge' => 0],
                    ['label' => 'Marks Revisions', 'route' => 'admin.marks.revisions', 'active' => 'admin.marks.revisions', 'icon' => 'shield', 'badge' => 0],
                ],
                'Class & Staff' => [
                    ['label' => 'Class', 'route' => 'admin.academics', 'active' => 'admin.academics*', 'icon' => 'cap', 'badge' => 0],
                    ['label' => 'Staff', 'route' => 'admin.staff', 'active' => 'admin.staff*', 'icon' => 'users', 'badge' => 0],
                    ['label' => 'Routine', 'route' => 'admin.timetable', 'active' => 'admin.timetable*', 'icon' => 'calendar', 'badge' => 0],
                ],
                'HR & Payroll' => [
                    ['label' => 'Leave Management', 'route' => 'admin.leaves', 'active' => 'admin.leaves*', 'icon' => 'calendar', 'badge' => 0],
                    ['label' => 'Staff Payroll', 'route' => 'admin.payroll', 'active' => 'admin.payroll*', 'icon' => 'cash', 'badge' => 0],
                ],
                'Finance & Ops' => [
                    ['label' => 'Fees & Invoices', 'route' => 'admin.fees', 'active' => 'admin.fees*', 'icon' => 'cash', 'badge' => $unpaidInvoicesCount, 'badgeClass' => 'bg-gray-100 text-gray-700'],
                    ['label' => 'Library', 'route' => 'admin.library', 'active' => 'admin.library*', 'icon' => 'book', 'badge' => $overdueBooksCount, 'badgeClass' => 'bg-rose-100 text-rose-700'],
                    ['label' => 'Certificates & TC', 'route' => 'admin.certificates', 'active' => 'admin.certificates*', 'icon' => 'shield', 'badge' => 0],
                    ['label' => 'Notices & Inbox', 'route' => 'admin.notices', 'active' => 'admin.notices*', 'icon' => 'megaphone', 'badge' => 0],
                ],
                'Reports' => [
                    ['label' => 'Attendance Report', 'route' => 'admin.reports.attendance', 'active' => 'admin.reports.attendance', 'icon' => 'chart', 'badge' => 0],
                    ['label' => 'Academic Report', 'route' => 'admin.reports.academic', 'active' => 'admin.reports.academic', 'icon' => 'cap', 'badge' => 0],
                    ['label' => 'Data Backups', 'route' => 'admin.backups', 'active' => 'admin.backups*', 'icon' => 'inbox', 'badge' => 0],
                ],
            ],
            'teacher' => [
                'Overview' => [
                    ['label' => 'Dashboard', 'route' => 'teacher.dashboard', 'active' => 'teacher.dashboard', 'icon' => 'home', 'badge' => 0],
                ],
                'My Classes' => [
                    ['label' => 'Class List', 'route' => 'teacher.classes', 'active' => 'teacher.classes*', 'icon' => 'cap', 'badge' => 0],
                    ['label' => 'Subject List', 'route' => 'teacher.subjects', 'active' => 'teacher.subjects*', 'icon' => 'book', 'badge' => 0],
                    ['label' => 'Class Routine', 'route' => 'teacher.timetable', 'active' => 'teacher.timetable', 'icon' => 'calendar', 'badge' => 0],
                ],
                'Attendance' => [
                    ['label' => 'Take Attendance', 'route' => 'teacher.attendance', 'active' => 'teacher.attendance', 'icon' => 'check', 'badge' => 0],
                    ['label' => 'View Attendance', 'route' => 'teacher.attendance.view', 'active' => 'teacher.attendance.view', 'icon' => 'chart', 'badge' => 0],
                ],
                'Homework' => [
                    ['label' => 'Homework & Submission', 'route' => 'teacher.homework', 'active' => 'teacher.homework*', 'icon' => 'book', 'badge' => 0],
                ],
                'Examination' => [
                    ['label' => 'Exam Schedule', 'route' => 'teacher.exams', 'active' => 'teacher.exams*', 'icon' => 'calendar', 'badge' => 0],
                    ['label' => 'Marks Entry', 'route' => 'teacher.marks', 'active' => 'teacher.marks*', 'icon' => 'pencil', 'badge' => 0],
                    ['label' => 'Results', 'route' => 'teacher.results', 'active' => 'teacher.results*', 'icon' => 'chart', 'badge' => 0],
                ],
                'Students' => [
                    ['label' => 'Student List', 'route' => 'teacher.students', 'active' => 'teacher.students', 'icon' => 'users', 'badge' => 0],
                    ['label' => 'Remove Students', 'route' => 'teacher.students.remove', 'active' => 'teacher.students.remove', 'icon' => 'trash', 'badge' => 0],
                ],
                'HR' => [
                    ['label' => 'My Leave', 'route' => 'leaves.index', 'active' => 'leaves.*', 'icon' => 'calendar', 'badge' => 0],
                ],
                'Reports' => [
                    ['label' => 'Attendance Report', 'route' => 'teacher.attendance.report', 'active' => 'teacher.attendance.report', 'icon' => 'chart', 'badge' => 0],
                    ['label' => 'Academic Report', 'route' => 'teacher.reports.academic', 'active' => 'teacher.reports.academic', 'icon' => 'cap', 'badge' => 0],
                ],
            ],
            'student' => [
                'Student Portal' => [
                    ['label' => 'My Dashboard', 'route' => 'student.dashboard', 'active' => 'student.dashboard', 'icon' => 'home', 'badge' => 0],
                    ['label' => 'My Classes', 'route' => 'student.classes', 'active' => 'student.classes*', 'icon' => 'calendar', 'badge' => 0],
                    ['label' => 'My Results', 'route' => 'student.results', 'active' => 'student.results*', 'icon' => 'book', 'badge' => 0],
                    ['label' => 'Class Routine', 'route' => 'student.timetable', 'active' => 'student.timetable', 'icon' => 'calendar', 'badge' => 0],
                    ['label' => 'Homework', 'route' => 'student.homework', 'active' => 'student.homework*', 'icon' => 'pencil', 'badge' => 0],
                ],
                'Financial' => [
                    ['label' => 'Payment Dues', 'route' => 'student.payment-dues', 'active' => 'student.payment-dues*', 'icon' => 'cash', 'badge' => 0],
                    ['label' => 'Payment Details', 'route' => 'student.payment-details', 'active' => 'student.payment-details*', 'icon' => 'chart', 'badge' => 0],
                ],
            ],
            'parent' => [
                'Guardian Portal' => [
                    ['label' => 'Children Overview', 'route' => 'parent.dashboard', 'active' => 'parent.dashboard', 'icon' => 'users', 'badge' => 0],
                    ['label' => 'Homework', 'route' => 'parent.homework', 'active' => 'parent.homework*', 'icon' => 'book', 'badge' => 0],
                ],
            ],
            'accountant' => [
                'Finance' => [
                    ['label' => 'Accounts Dashboard', 'route' => 'accountant.dashboard', 'active' => 'accountant.dashboard', 'icon' => 'home', 'badge' => 0],
                    ['label' => 'Fees & Collection', 'route' => 'accountant.fees', 'active' => 'accountant.fees*', 'icon' => 'cash', 'badge' => $unpaidInvoicesCount, 'badgeClass' => 'bg-amber-100 text-amber-800'],
                    ['label' => 'My Leave', 'route' => 'leaves.index', 'active' => 'leaves.*', 'icon' => 'calendar', 'badge' => 0],
                ],
            ],
            'librarian' => [
                'Library' => [
                    ['label' => 'Library Dashboard', 'route' => 'librarian.dashboard', 'active' => 'librarian.dashboard', 'icon' => 'home', 'badge' => 0],
                    ['label' => 'Books & Issue', 'route' => 'librarian.library', 'active' => 'librarian.library*', 'icon' => 'book', 'badge' => $overdueBooksCount, 'badgeClass' => 'bg-rose-100 text-rose-700'],
                    ['label' => 'My Leave', 'route' => 'leaves.index', 'active' => 'leaves.*', 'icon' => 'calendar', 'badge' => 0],
                ],
            ],
            default => [],
        };
    @endphp

    <div class="flex min-h-screen">
        <!-- Mobile backdrop -->
        <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 bg-gray-900/50 backdrop-blur-[1px] z-30 lg:hidden no-print"></div>

        <!-- Filament-style Light Sidebar -->
        <aside
            :class="[sidebarOpen ? 'translate-x-0' : '-translate-x-full', sidebarCollapsed ? 'lg:w-[4.5rem]' : 'lg:w-64']"
            class="fixed lg:sticky lg:top-0 inset-y-0 left-0 z-40 h-screen w-64 bg-white border-r border-gray-200/80 flex flex-col transition-all duration-200 lg:translate-x-0 no-print"
        >
            <!-- Brand Header -->
            <div class="h-16 px-4 flex items-center justify-between border-b border-gray-200/70 shrink-0">
                <a href="{{ route($user->dashboardRoute()) }}" class="flex items-center gap-2.5 min-w-0">
                    <div class="w-8 h-8 shrink-0 rounded-lg bg-gradient-to-br from-amber-500 to-amber-600 text-white font-extrabold text-sm flex items-center justify-center shadow-sm">E</div>
                    <div class="min-w-0" x-show="!sidebarCollapsed">
                        <div class="font-bold text-gray-900 text-sm truncate leading-tight">{{ $schoolName }}</div>
                        <div class="text-[11px] font-medium text-amber-600 leading-tight">{{ $user->roleEnum()->label() }}</div>
                    </div>
                </a>
                <button @click="sidebarCollapsed = !sidebarCollapsed" class="hidden lg:flex p-1.5 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100" title="Collapse sidebar">
                    <svg class="w-4 h-4 transition-transform" :class="sidebarCollapsed ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                </button>
            </div>

            <!-- Grouped Nav Items -->
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5">
                @foreach($groups as $groupLabel => $items)
                    <div class="space-y-1">
                        <div x-show="!sidebarCollapsed" class="px-2.5 pb-1 text-[11px] font-semibold uppercase tracking-wider text-gray-400">{{ $groupLabel }}</div>
                        @foreach($items as $item)
                            @php($isActive = request()->routeIs($item['active']))
                            <a href="{{ route($item['route']) }}"
                               title="{{ $item['label'] }}"
                               class="flex items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-sm font-medium transition {{ $isActive ? 'bg-gray-100 text-amber-600 font-semibold' : 'text-gray-700 hover:bg-gray-100/70 hover:text-gray-900' }}">
                                <span class="flex items-center gap-2.5 min-w-0">
                                    <svg class="w-5 h-5 shrink-0 {{ $isActive ? 'text-amber-600' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24">
                                        {!! $icons[$item['icon']] ?? $icons['home'] !!}
                                    </svg>
                                    <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                                </span>
                                @if(!empty($item['badge']) && $item['badge'] > 0)
                                    <span x-show="!sidebarCollapsed" class="px-1.5 py-0.5 rounded-md text-[11px] font-semibold {{ $item['badgeClass'] ?? 'bg-amber-100 text-amber-800' }}">
                                        {{ $item['badge'] }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-3 border-t border-gray-200/70 text-xs space-y-1 shrink-0" x-show="!sidebarCollapsed">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 px-2.5 py-2 rounded-lg {{ request()->routeIs('profile.*') ? 'bg-gray-100 text-amber-600 font-semibold' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 font-medium' }}">
                    <svg class="w-4 h-4 {{ request()->routeIs('profile.*') ? 'text-amber-600' : 'text-gray-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    My Profile
                </a>
                <a href="{{ route('home') }}" class="flex items-center gap-2 px-2.5 py-2 rounded-lg text-gray-600 hover:bg-gray-100 hover:text-gray-900 font-medium">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                    Public Website
                </a>
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Filament-style Topbar -->
            <header class="h-16 bg-white/95 backdrop-blur border-b border-gray-200/80 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-20 no-print">
                <div class="flex items-center gap-3 min-w-0">
                    <button @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-gray-500 hover:bg-gray-100" aria-label="Open menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="min-w-0">
                        <div class="hidden sm:flex items-center gap-1.5 text-xs text-gray-400">
                            <span>ERP</span>
                            <span>/</span>
                            <span class="text-gray-600 font-medium">{{ $user->roleEnum()->label() }}</span>
                        </div>
                        <h1 class="text-base sm:text-lg font-bold text-gray-900 truncate leading-tight">@yield('page_title', 'Dashboard')</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <!-- Notification Bell Dropdown -->
                    <div class="relative">
                        <button @click="notifOpen = !notifOpen; userMenu = false" class="relative p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-800" aria-label="Notifications">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                            @if($totalNotif > 0)
                                <span class="absolute top-1 right-1 min-w-[16px] h-4 px-1 rounded-full bg-amber-600 text-white text-[10px] font-bold flex items-center justify-center">{{ $totalNotif }}</span>
                            @endif
                        </button>
                        <div x-show="notifOpen" x-cloak @click.outside="notifOpen = false" class="absolute right-0 mt-2 w-72 bg-white rounded-xl ring-1 ring-gray-950/10 shadow-lg p-3 space-y-2 z-50 text-xs">
                            <div class="font-semibold text-gray-900 px-1 pb-1 border-b border-gray-100">Alerts &amp; Pending Actions</div>
                            @if($pendingUsersCount > 0)
                                <a href="{{ route('superadmin.users') }}" class="flex justify-between px-2 py-1.5 rounded-lg hover:bg-amber-50 text-gray-700"><span>Pending user approvals</span><span class="font-bold text-amber-600">{{ $pendingUsersCount }}</span></a>
                            @endif
                            @if($pendingAdmissionsCount > 0)
                                <a href="{{ route('admin.admissions') }}" class="flex justify-between px-2 py-1.5 rounded-lg hover:bg-amber-50 text-gray-700"><span>Pending admissions</span><span class="font-bold text-amber-600">{{ $pendingAdmissionsCount }}</span></a>
                            @endif
                            @if($submittedMarksCount > 0)
                                <a href="{{ route('admin.exams') }}" class="flex justify-between px-2 py-1.5 rounded-lg hover:bg-amber-50 text-gray-700"><span>Marks awaiting approval</span><span class="font-bold text-amber-600">{{ $submittedMarksCount }}</span></a>
                            @endif
                            @if($overdueBooksCount > 0)
                                <a href="{{ route($role === 'librarian' ? 'librarian.library' : 'admin.library') }}" class="flex justify-between px-2 py-1.5 rounded-lg hover:bg-rose-50 text-gray-700"><span>Overdue library books</span><span class="font-bold text-rose-600">{{ $overdueBooksCount }}</span></a>
                            @endif
                            @if($totalNotif === 0)
                                <div class="text-center py-3 text-gray-400">All caught up!</div>
                            @endif
                        </div>
                    </div>

                    <!-- User Avatar Menu Dropdown -->
                    <div class="relative">
                        <button @click="userMenu = !userMenu; notifOpen = false" class="flex items-center gap-2 rounded-full pl-1 pr-2 py-1 hover:bg-gray-100 transition">
                            <span class="w-8 h-8 rounded-full bg-gray-900 text-amber-400 font-bold text-xs flex items-center justify-center">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </span>
                            <span class="hidden sm:block text-left leading-tight">
                                <span class="block text-xs font-semibold text-gray-900">{{ $user->name }}</span>
                                <span class="block text-[10px] text-gray-500">{{ $user->login }}</span>
                            </span>
                        </button>
                        <div x-show="userMenu" x-cloak @click.outside="userMenu = false" class="absolute right-0 mt-2 w-52 bg-white rounded-xl ring-1 ring-gray-950/10 shadow-lg py-1.5 z-50 text-sm">
                            <div class="px-3.5 py-2 border-b border-gray-100">
                                <div class="font-semibold text-gray-900 truncate">{{ $user->name }}</div>
                                <div class="text-xs text-amber-600 font-medium">{{ $user->roleEnum()->label() }}</div>
                            </div>
                            <a href="{{ route('profile.edit') }}" class="block px-3.5 py-2 text-gray-700 hover:bg-gray-50">My Profile</a>
                            <a href="{{ route('password.form') }}" class="block px-3.5 py-2 text-gray-700 hover:bg-gray-50">Change Password</a>
                            <a href="{{ route('home') }}" class="block px-3.5 py-2 text-gray-700 hover:bg-gray-50">Public Website</a>
                            <form action="{{ route('logout') }}" method="POST" class="border-t border-gray-100 mt-1 pt-1">
                                @csrf
                                <button type="submit" class="w-full text-left px-3.5 py-2 text-rose-600 font-semibold hover:bg-rose-50">Sign Out</button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Page Body -->
            <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto space-y-6">
                @if(session('ok'))
                    <div class="rounded-xl bg-emerald-50 ring-1 ring-emerald-200 text-emerald-800 px-4 py-3 text-sm font-medium no-print">{{ session('ok') }}</div>
                @endif
                @if(session('error'))
                    <div class="rounded-xl bg-rose-50 ring-1 ring-rose-200 text-rose-800 px-4 py-3 text-sm font-medium no-print">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="rounded-xl bg-rose-50 ring-1 ring-rose-200 text-rose-800 px-4 py-3 text-sm no-print">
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
