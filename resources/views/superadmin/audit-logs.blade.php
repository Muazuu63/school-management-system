@extends('layouts.app')
@section('title', 'Audit Trail')
@section('page_title', 'Append-Only Audit Trail')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="text-left px-4 py-3">Timestamp</th>
                    <th class="text-left px-4 py-3">User</th>
                    <th class="text-left px-4 py-3">Action</th>
                    <th class="text-left px-4 py-3">Summary</th>
                    <th class="text-left px-4 py-3">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($logs as $log)
                    <tr>
                        <td class="px-4 py-2.5 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y, H:i:s') }}</td>
                        <td class="px-4 py-2.5 font-medium whitespace-nowrap">{{ $log->user?->name ?? 'System' }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-indigo-700 whitespace-nowrap">{{ $log->action }}</td>
                        <td class="px-4 py-2.5 text-slate-700">{{ $log->summary }}</td>
                        <td class="px-4 py-2.5 font-mono text-xs text-slate-400">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-slate-400">No audit entries yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $logs->links() }}</div>
</div>
@endsection
