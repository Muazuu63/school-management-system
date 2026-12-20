@extends('layouts.app')
@section('title', 'Promotions & Enrollment')
@section('page_title', 'Student Promotions & Enrollment History')

@section('content')
<div class="erp-card p-5">
    <form action="{{ route('admin.promotions') }}" method="GET" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Current Section</label>
            <select name="section_id" required class="erp-input min-w-[220px]">
                <option value="">Select section</option>
                @foreach($sections as $s)
                    <option value="{{ $s->id }}" @selected($selectedSection?->id === $s->id)>
                        {{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <button class="erp-btn-primary">Load Students</button>
    </form>
</div>

@if($selectedSection)
    <div class="erp-table-wrap">
        <form action="{{ route('admin.promotions.store') }}" method="POST" x-data="{ allChecked: false }">
            @csrf
            <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap justify-between items-end gap-3 bg-gray-50/70">
                <div class="font-bold text-gray-900 text-sm">
                    {{ $selectedSection->name === 'None' ? $selectedSection->schoolClass->name : $selectedSection->schoolClass->name.' – '.$selectedSection->name }}
                    <span class="text-xs font-normal text-gray-500">({{ $students->count() }} active student(s))</span>
                </div>
                @if(! $isReadOnly && $students->isNotEmpty())
                    <div class="flex flex-wrap gap-2 items-end">
                        <div>
                            <label class="block text-[10px] font-semibold uppercase text-gray-500 mb-1">Target Year</label>
                            <select name="target_year_id" required class="erp-input text-xs py-1.5">
                                @foreach($years as $y)
                                    <option value="{{ $y->id }}">{{ $y->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold uppercase text-gray-500 mb-1">Target Section</label>
                            <select name="target_section_id" required class="erp-input text-xs py-1.5">
                                @foreach($sections as $s)
                                    <option value="{{ $s->id }}">{{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-[10px] font-semibold uppercase text-gray-500 mb-1">Action</label>
                            <select name="action" required class="erp-input text-xs py-1.5">
                                <option value="promoted">Promote</option>
                                <option value="transferred">Transfer Section</option>
                                <option value="repeated">Repeat</option>
                            </select>
                        </div>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
                            Apply to Selected
                        </button>
                    </div>
                @elseif($isReadOnly)
                    <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View</span>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                        <tr>
                            @if(! $isReadOnly)
                                <th class="px-4 py-2.5 w-12 text-center">
                                    <input type="checkbox" x-model="allChecked" @change="document.querySelectorAll('.promo-chk').forEach(el => el.checked = allChecked)" class="accent-amber-600">
                                </th>
                            @endif
                            <th class="px-4 py-2.5 text-center w-20">Serial No</th>
                            <th class="px-4 py-2.5 text-left">Student</th>
                            <th class="px-4 py-2.5 text-left">Student ID</th>
                            <th class="px-4 py-2.5 text-left">Academic Year</th>
                            <th class="px-4 py-2.5 text-right">Past Enrollments</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($students as $st)
                            <tr class="hover:bg-gray-50/60">
                                @if(! $isReadOnly)
                                    <td class="px-4 py-2.5 text-center">
                                        <input type="checkbox" name="student_ids[]" value="{{ $st->id }}" class="promo-chk accent-amber-600">
                                    </td>
                                @endif
                                <td class="px-4 py-2.5 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2.5 font-medium text-gray-900">{{ $st->user->name }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs text-gray-600">{{ $st->student_no }}</td>
                                <td class="px-4 py-2.5 text-xs text-gray-600">{{ $st->academicYear?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right text-xs text-gray-500">{{ $st->enrollments->count() }} record(s)</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No active students in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>
    </div>
@endif

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 font-bold text-sm text-gray-900">Recent Enrollment History</div>
    <div class="overflow-x-auto">
        <table class="w-full text-xs">
            <thead class="bg-gray-50/80 uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Student</th>
                    <th class="px-4 py-2.5 text-left">Student ID</th>
                    <th class="px-4 py-2.5 text-left">Year</th>
                    <th class="px-4 py-2.5 text-left">Class &amp; Section</th>
                    <th class="px-4 py-2.5 text-center">Status</th>
                    <th class="px-4 py-2.5 text-left">Period</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($history as $h)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-2.5 font-medium text-gray-900">{{ $h->student?->user?->name ?? '—' }}</td>
                        <td class="px-4 py-2.5 font-mono text-gray-600">{{ $h->student?->student_no ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-gray-600">{{ $h->academicYear?->name ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-gray-700">{{ $h->section?->name === 'None' ? $h->schoolClass?->name : $h->schoolClass?->name.' – '.$h->section?->name }}</td>
                        <td class="px-4 py-2.5 text-center">
                            <span class="px-2 py-0.5 rounded-md font-semibold {{ match($h->status){
                                'active' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                'promoted' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
                                'transferred' => 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
                                default => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200',
                            } }}">{{ ucfirst($h->status) }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-gray-500">{{ $h->started_on?->format('Y-m-d') ?? '—' }} → {{ $h->ended_on?->format('Y-m-d') ?? 'Present' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No enrollment history yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
