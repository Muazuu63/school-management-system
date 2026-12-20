@extends('layouts.app')
@section('title', 'Super Admin Overview')
@section('page_title', 'System Overview & Governance')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Total Users</div>
        <div class="text-3xl font-extrabold text-slate-900 mt-1">{{ $stats['users'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Active Students</div>
        <div class="text-3xl font-extrabold text-indigo-700 mt-1">{{ $stats['students'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Active Staff</div>
        <div class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $stats['staff'] }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <div class="text-xs font-semibold text-slate-500 uppercase">Fee Outstanding</div>
        <div class="text-2xl font-extrabold text-rose-600 mt-1">{{ \App\Support\Money::format($stats['due_amount']) }}</div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 space-y-3">
        <h2 class="font-bold text-slate-900">System Health</h2>
        <div class="text-sm space-y-2">
            <div class="flex justify-between"><span class="text-slate-500">Database</span><span class="font-semibold text-emerald-700">{{ $stats['db_status'] }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Laravel</span><span class="font-semibold">{{ $stats['laravel_version'] }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">PHP</span><span class="font-semibold">{{ $stats['php_version'] }}</span></div>
            <div class="flex justify-between"><span class="text-slate-500">Pending Admissions</span><span class="font-semibold text-amber-600">{{ $stats['pending_admissions'] }}</span></div>
        </div>
        <div class="pt-3 flex flex-wrap gap-2">
            <a href="{{ route('superadmin.users') }}" class="px-3.5 py-2 rounded-lg bg-indigo-600 text-white text-xs font-semibold hover:bg-indigo-700">Manage Users</a>
            <a href="{{ route('superadmin.settings') }}" class="px-3.5 py-2 rounded-lg border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50">Settings</a>
        </div>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5">
        <div class="flex items-center justify-between mb-3">
            <h2 class="font-bold text-slate-900">Recent Audit Activity</h2>
            <a href="{{ route('superadmin.audit-logs') }}" class="text-xs font-semibold text-indigo-600 hover:underline">View full log</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-slate-500 uppercase bg-slate-50">
                    <tr><th class="text-left px-3 py-2">Time</th><th class="text-left px-3 py-2">User</th><th class="text-left px-3 py-2">Summary</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentLogs as $log)
                        <tr>
                            <td class="px-3 py-2 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M, H:i') }}</td>
                            <td class="px-3 py-2 font-medium text-slate-800 whitespace-nowrap">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-3 py-2 text-slate-600">{{ $log->summary }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-3 py-6 text-center text-slate-400">No activity recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
