@extends('layouts.app')
@section('title', 'Super Admin Overview')
@section('page_title', 'System Overview & Governance')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="erp-stat">
        <div class="flex items-center justify-between text-xs font-medium text-gray-500">
            <span>Total Users</span>
            <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center font-bold">U</span>
        </div>
        <div class="text-3xl font-bold text-gray-900 tabular-nums mt-2">{{ $stats['users'] }}</div>
        <div class="text-xs text-gray-500 mt-1">All registered accounts</div>
    </div>
    <div class="erp-stat">
        <div class="flex items-center justify-between text-xs font-medium text-gray-500">
            <span>Active Students</span>
            <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">S</span>
        </div>
        <div class="text-3xl font-bold text-gray-900 tabular-nums mt-2">{{ $stats['students'] }}</div>
        <div class="text-xs text-emerald-600 font-medium mt-1">Currently enrolled</div>
    </div>
    <div class="erp-stat">
        <div class="flex items-center justify-between text-xs font-medium text-gray-500">
            <span>Active Staff</span>
            <span class="w-7 h-7 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center font-bold">T</span>
        </div>
        <div class="text-3xl font-bold text-gray-900 tabular-nums mt-2">{{ $stats['staff'] }}</div>
        <div class="text-xs text-sky-600 font-medium mt-1">Teachers &amp; officers</div>
    </div>
    <div class="erp-stat">
        <div class="flex items-center justify-between text-xs font-medium text-gray-500">
            <span>Fee Outstanding</span>
            <span class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center font-bold">৳</span>
        </div>
        <div class="text-2xl font-bold text-rose-600 tabular-nums mt-2">{{ \App\Support\Money::format($stats['due_amount']) }}</div>
        <div class="text-xs text-rose-500 mt-1">Pending collection</div>
    </div>
</div>

<div class="grid lg:grid-cols-3 gap-5">
    <div class="erp-card p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-gray-900">System Health</h2>
            <span class="px-2 py-0.5 rounded-md text-xs font-semibold {{ $stats['db_status'] === 'Healthy' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' }}">{{ $stats['db_status'] }}</span>
        </div>
        <div class="text-sm divide-y divide-gray-100">
            <div class="py-2 flex justify-between"><span class="text-gray-500">Framework</span><span class="font-medium text-gray-900">Laravel {{ $stats['laravel_version'] }}</span></div>
            <div class="py-2 flex justify-between"><span class="text-gray-500">Runtime</span><span class="font-medium text-gray-900">PHP {{ $stats['php_version'] }}</span></div>
            <div class="py-2 flex justify-between"><span class="text-gray-500">Pending Admissions</span><span class="font-semibold text-amber-600">{{ $stats['pending_admissions'] }}</span></div>
        </div>
        <div class="pt-1 flex flex-wrap gap-2">
            <a href="{{ route('superadmin.users') }}" class="erp-btn-primary text-xs">Manage Users</a>
            <a href="{{ route('superadmin.settings') }}" class="erp-btn-secondary text-xs">Settings</a>
        </div>
    </div>

    <div class="lg:col-span-2 erp-table-wrap">
        <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
            <h2 class="font-semibold text-gray-900 text-sm">Recent Audit Trail</h2>
            <a href="{{ route('superadmin.audit-logs') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-500">View all →</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs font-medium text-gray-500 bg-gray-50/80 border-b border-gray-100">
                    <tr><th class="text-left px-4 py-2.5">Time</th><th class="text-left px-4 py-2.5">User</th><th class="text-left px-4 py-2.5">Summary</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($recentLogs as $log)
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-2.5 text-xs text-gray-500 tabular-nums whitespace-nowrap">{{ $log->created_at?->format('d M, H:i') }}</td>
                            <td class="px-4 py-2.5 font-medium text-gray-900 whitespace-nowrap">{{ $log->user?->name ?? 'System' }}</td>
                            <td class="px-4 py-2.5 text-gray-600">{{ $log->summary }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-8 text-center text-gray-400">No activity recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
