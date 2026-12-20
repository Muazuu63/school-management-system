@extends('layouts.app')
@section('title', 'Admissions Queue')
@section('page_title', 'Online Admission Applications')

@section('content')
<div class="flex gap-2">
    <a href="{{ route('admin.admissions') }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold {{ !request('status') ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">All</a>
    <a href="{{ route('admin.admissions', ['status' => 'pending']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold {{ request('status') === 'pending' ? 'bg-amber-500 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Pending</a>
    <a href="{{ route('admin.admissions', ['status' => 'approved']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold {{ request('status') === 'approved' ? 'bg-emerald-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Approved</a>
    <a href="{{ route('admin.admissions', ['status' => 'rejected']) }}" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold {{ request('status') === 'rejected' ? 'bg-rose-600 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Rejected</a>
</div>

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="text-left px-4 py-3">App No</th>
                    <th class="text-left px-4 py-3">Applicant</th>
                    <th class="text-left px-4 py-3">Class</th>
                    <th class="text-left px-4 py-3">Guardian</th>
                    <th class="text-center px-4 py-3">Status</th>
                    <th class="text-right px-4 py-3">Review</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($admissions as $adm)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $adm->application_no }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $adm->student_name }}</td>
                        <td class="px-4 py-3">{{ $adm->appliedClass->name }}</td>
                        <td class="px-4 py-3 text-xs">{{ $adm->guardian_name }}<div class="text-slate-400">{{ $adm->guardian_phone }}</div></td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ match($adm->status){ 'approved' => 'bg-emerald-100 text-emerald-700', 'rejected' => 'bg-rose-100 text-rose-700', default => 'bg-amber-100 text-amber-800' } }}">{{ ucfirst($adm->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($adm->status === 'pending')
                                <div class="flex justify-end gap-2">
                                    <form action="{{ route('admin.admissions.approve', $adm) }}" method="POST" class="flex gap-1.5 items-center">
                                        @csrf
                                        <select name="section_id" required class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                            @foreach($adm->appliedClass->sections as $sec)
                                                <option value="{{ $sec->id }}">{{ $sec->name }}</option>
                                            @endforeach
                                        </select>
                                        <button class="px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">Approve</button>
                                    </form>
                                    <form action="{{ route('admin.admissions.reject', $adm) }}" method="POST">@csrf
                                        <button class="px-2.5 py-1 rounded-lg border border-rose-300 text-rose-600 text-xs font-semibold hover:bg-rose-50">Reject</button>
                                    </form>
                                </div>
                            @elseif($adm->createdStudent)
                                <span class="font-mono text-xs text-emerald-700">ID: {{ $adm->createdStudent->student_no }}</span>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-400">No admission applications yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $admissions->links() }}</div>
</div>
@endsection
