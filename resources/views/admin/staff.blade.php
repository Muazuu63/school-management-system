@extends('layouts.app')
@section('title', 'Staff & Assignments')
@section('page_title', 'Staff & Teacher Assignments')

@section('content')
@php
    $canEditStaff = ! auth()->user()->hasRole('super_admin');
@endphp

@if($canEditStaff)
    <div class="grid lg:grid-cols-2 gap-5">
        <div class="erp-card p-5">
            <h2 class="font-bold text-gray-900 text-sm mb-3">Add Staff / Teacher</h2>
            <form action="{{ route('admin.staff.store') }}" method="POST" autocomplete="off" class="grid sm:grid-cols-2 gap-2.5">
                @csrf
                <input type="text" name="name" required placeholder="Full Name" autocomplete="off" class="erp-input">
                <input type="text" name="employee_no" required placeholder="Employee ID (T1005)" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="erp-input font-mono">
                <input type="text" name="designation" required placeholder="Designation" autocomplete="off" class="erp-input">
                <input type="text" name="phone" required placeholder="Phone" autocomplete="off" class="erp-input">
                <input type="number" name="basic_salary" required placeholder="Basic Salary" autocomplete="off" class="erp-input">
                <select name="role" class="erp-input">
                    <option value="teacher">Teacher</option>
                    <option value="accountant">Accountant</option>
                    <option value="librarian">Librarian</option>
                    <option value="admin">Admin</option>
                </select>
                <x-password-input name="password" minlength="8" placeholder="Password (8+)" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="rounded-lg border-gray-300 py-2" />
                <button class="rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-semibold py-2 shadow-sm">Create Staff</button>
            </form>
        </div>

        <div class="erp-card p-5">
            <h2 class="font-bold text-gray-900 text-sm mb-3">Assign Teacher to Section &amp; Subject</h2>
            <form action="{{ route('admin.assignments.store') }}" method="POST" class="grid sm:grid-cols-2 gap-2.5">
                @csrf
                <select name="employee_id" required class="erp-input">
                    @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user->name }} ({{ $emp->employee_no }})</option>@endforeach
                </select>
                <select name="section_id" required class="erp-input">
                    @foreach($classes as $c)
                        @foreach($c->sections as $s)
                            <option value="{{ $s->id }}">{{ $s->name === 'None' ? $c->name : $c->name.' – '.$s->name }}</option>
                        @endforeach
                    @endforeach
                </select>
                <select name="subject_id" class="erp-input">
                    <option value="">All / Class Teacher</option>
                    @foreach($classes as $c)
                        @foreach($c->subjects as $sub)
                            <option value="{{ $sub->id }}">{{ $c->name }}: {{ $sub->name }}</option>
                        @endforeach
                    @endforeach
                </select>
                <label class="flex items-center gap-2 text-xs font-medium text-gray-700 px-2">
                    <input type="checkbox" name="is_class_teacher" value="1" class="accent-amber-600">
                    <span>Class Teacher</span>
                </label>
                <button class="sm:col-span-2 erp-btn-primary text-xs py-2">Save Assignment</button>
            </form>
        </div>
    </div>
@else
    <div class="rounded-xl bg-gray-100 ring-1 ring-gray-200 px-4 py-2.5 text-xs font-semibold text-gray-600">
        Read-Only View — Super Admin cannot add staff or modify teacher assignments.
    </div>
@endif

<!-- Staff Directory -->
<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-2">
        <h2 class="font-bold text-gray-900 text-sm">Staff Directory ({{ $employees->count() }})</h2>
        <div class="flex gap-2">
            <a href="{{ route('admin.academics') }}" class="erp-btn-secondary text-xs">← Classes</a>
            <a href="{{ route('admin.timetable') }}" class="erp-btn-secondary text-xs">Routine →</a>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="text-left px-4 py-2.5">ID</th>
                    <th class="text-left px-4 py-2.5">Name</th>
                    <th class="text-left px-4 py-2.5">Role</th>
                    <th class="text-left px-4 py-2.5">Designation</th>
                    <th class="text-left px-4 py-2.5">Phone</th>
                    <th class="text-right px-4 py-2.5">Salary</th>
                    <th class="text-center px-4 py-2.5">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($employees as $emp)
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3 font-mono text-xs font-semibold text-amber-700">{{ $emp->employee_no }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $emp->user?->name }}</td>
                        <td class="px-4 py-3 text-xs capitalize text-gray-600">{{ $emp->user?->roleValue() }}</td>
                        <td class="px-4 py-3 text-xs text-gray-700">{{ $emp->designation }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $emp->phone }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-xs font-semibold text-gray-800">{{ number_format((float) $emp->basic_salary, 0) }}</td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $emp->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">
                                {{ ucfirst($emp->status) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">No staff members found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Teacher Assignments -->
<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100">
        <h2 class="font-bold text-gray-900 text-sm">Teacher Class &amp; Subject Assignments ({{ $assignments->count() }})</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="text-left px-4 py-2.5">Teacher</th>
                    <th class="text-left px-4 py-2.5">Class &amp; Section</th>
                    <th class="text-left px-4 py-2.5">Subject</th>
                    <th class="text-center px-4 py-2.5">Class Teacher</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($assignments as $a)
                    @php
                        $secLabel = $a->section?->name === 'None' ? $a->schoolClass?->name : ($a->schoolClass?->name.' – '.$a->section?->name);
                    @endphp
                    <tr class="hover:bg-gray-50/60">
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $a->employee?->user?->name }}</td>
                        <td class="px-4 py-3 text-gray-700">{{ $secLabel }}</td>
                        <td class="px-4 py-3 text-xs text-gray-600">{{ $a->subject?->name ?? 'All Subjects' }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($a->is_class_teacher)
                                <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 ring-1 ring-amber-200 text-[11px] font-semibold">Yes</span>
                            @else
                                <span class="text-xs text-gray-400">—</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-gray-400">No assignments yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
