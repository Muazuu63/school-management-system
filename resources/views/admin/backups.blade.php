@extends('layouts.app')
@section('title', 'Data Backups')
@section('page_title', 'School Data Vault & Backups')

@section('content')
<div class="erp-card p-5 flex flex-wrap justify-between items-center gap-4">
    <div class="min-w-0">
        <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Protected Local Vault Folder</div>
        <div class="font-mono text-xs sm:text-sm font-bold text-gray-900 mt-1 break-all">{{ $backupFolder }}</div>
        <p class="text-xs text-gray-500 mt-1">
            Auto-backup saves a fresh SQLite snapshot (<code>backups/</code>) and readable JSON files (<code>latest/*.json</code>) every time students, attendance, marks, promotions, or certificates are updated.
        </p>
    </div>
    <form action="{{ route('admin.backups.store') }}" method="POST" class="shrink-0">
        @csrf
        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2.5 text-white text-sm font-semibold hover:bg-emerald-500 shadow-sm">
            Backup Now
        </button>
    </form>
</div>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
    <div class="erp-stat"><div class="text-xs text-gray-500">Total Students</div><div class="text-2xl font-bold text-gray-900 tabular-nums mt-1">{{ $totals['students'] }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Enrollments</div><div class="text-2xl font-bold text-amber-700 tabular-nums mt-1">{{ $totals['enrollments'] }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Attendance Rows</div><div class="text-2xl font-bold text-emerald-700 tabular-nums mt-1">{{ $totals['attendances'] }}</div></div>
    <div class="erp-stat"><div class="text-xs text-gray-500">Mark Entries</div><div class="text-2xl font-bold text-blue-700 tabular-nums mt-1">{{ $totals['marks'] }}</div></div>
</div>

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 font-bold text-sm text-gray-900">Live Students by Class &amp; Section</div>
    <div class="p-4 flex flex-wrap gap-2">
        @foreach($classSummary as $sec)
            @php
                $label = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
            @endphp
            <div class="rounded-lg bg-gray-50 ring-1 ring-gray-200 px-3.5 py-2 text-xs">
                <span class="font-semibold text-gray-800">{{ $label }}:</span>
                <strong class="ml-1 {{ $sec->active_students_count > 0 ? 'text-emerald-700' : 'text-gray-400' }}">{{ $sec->active_students_count }} student(s)</strong>
            </div>
        @endforeach
    </div>
</div>

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 font-bold text-sm text-gray-900">Saved Snapshots ({{ count($snapshots) }})</div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Snapshot File</th>
                    <th class="px-4 py-2.5 text-left">Saved At</th>
                    <th class="px-4 py-2.5 text-right">Size</th>
                    <th class="px-4 py-2.5 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($snapshots as $snap)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-800">{{ $snap['name'] }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $snap['modified_at'] }}</td>
                        <td class="px-4 py-3 text-right font-mono text-xs text-gray-600">{{ $snap['size_kb'] }} KB</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('admin.backups.download', $snap['name']) }}" class="text-xs font-semibold text-amber-600 hover:underline">Download</a>
                            <form action="{{ route('admin.backups.restore') }}" method="POST" class="inline" onsubmit="return confirm('Restore database from {{ $snap['name'] }}? A safety backup of the current database will be saved first.')">
                                @csrf
                                <input type="hidden" name="file" value="{{ $snap['name'] }}">
                                <button type="submit" class="text-xs font-semibold text-emerald-700 hover:underline">Restore</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No snapshots yet. Click "Backup Now" to create your first backup.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
