@extends('layouts.app')
@section('title', 'Academics & Staff')
@section('page_title', 'Academics, Classes, Subjects & Staff')

@section('content')
<div class="grid lg:grid-cols-3 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 text-sm mb-3">Add Class</h2>
        <form action="{{ route('admin.classes.store') }}" method="POST" class="space-y-2.5">
            @csrf
            <input type="text" name="name" required placeholder="e.g. Class 9" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="number" name="numeric_level" required min="1" max="12" placeholder="Level (1–12)" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <button class="w-full py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Add Class</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 text-sm mb-3">Add Section</h2>
        <form action="{{ route('admin.sections.store') }}" method="POST" class="space-y-2.5">
            @csrf
            <select name="school_class_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            <div class="grid grid-cols-3 gap-2">
                <input type="text" name="name" required placeholder="Sec A" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <input type="text" name="room" placeholder="Room" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <input type="number" name="capacity" value="40" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button class="w-full py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Add Section</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 text-sm mb-3">Add Subject</h2>
        <form action="{{ route('admin.subjects.store') }}" method="POST" class="space-y-2.5">
            @csrf
            <select name="school_class_id" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
            </select>
            <div class="grid grid-cols-2 gap-2">
                <input type="text" name="name" required placeholder="Mathematics" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <input type="text" name="code" required placeholder="MATH-6" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <input type="number" name="full_marks" value="100" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
                <input type="number" name="pass_marks" value="33" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button class="w-full py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">Add Subject</button>
        </form>
    </div>
</div>

<div class="grid lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 mb-3">Add Staff / Teacher</h2>
        <form action="{{ route('admin.staff.store') }}" method="POST" class="grid sm:grid-cols-2 gap-2.5">
            @csrf
            <input type="text" name="name" required placeholder="Full Name" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="employee_no" required placeholder="Employee ID (T1005)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="designation" required placeholder="Designation" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="text" name="phone" required placeholder="Phone" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <input type="number" name="basic_salary" required placeholder="Basic Salary" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <select name="role" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="teacher">Teacher</option>
                <option value="accountant">Accountant</option>
                <option value="librarian">Librarian</option>
                <option value="admin">Admin</option>
            </select>
            <input type="password" name="password" required minlength="8" placeholder="Password (8+)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <button class="rounded-xl bg-emerald-600 text-white text-xs font-semibold py-2">Create Staff</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5">
        <h2 class="font-bold text-slate-900 mb-3">Assign Teacher to Section &amp; Subject</h2>
        <form action="{{ route('admin.assignments.store') }}" method="POST" class="grid sm:grid-cols-2 gap-2.5">
            @csrf
            <select name="employee_id" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($employees as $emp)<option value="{{ $emp->id }}">{{ $emp->user->name }} ({{ $emp->employee_no }})</option>@endforeach
            </select>
            <select name="section_id" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                @foreach($classes as $c)
                    @foreach($c->sections as $s)
                        <option value="{{ $s->id }}">{{ $c->name }} – {{ $s->name }}</option>
                    @endforeach
                @endforeach
            </select>
            <select name="subject_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">All / Class Teacher</option>
                @foreach($classes as $c)
                    @foreach($c->subjects as $sub)
                        <option value="{{ $sub->id }}">{{ $c->name }}: {{ $sub->name }}</option>
                    @endforeach
                @endforeach
            </select>
            <label class="flex items-center gap-2 text-xs text-slate-700 px-2"><input type="checkbox" name="is_class_teacher" value="1"> Class Teacher</label>
            <button class="sm:col-span-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold py-2">Save Assignment</button>
        </form>
    </div>
</div>

<div class="bg-white rounded-2xl border border-slate-200 p-5">
    <h2 class="font-bold text-slate-900 mb-3">Classes Overview</h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
        @foreach($classes as $c)
            <div class="border border-slate-200 rounded-xl p-4 space-y-2">
                <div class="font-bold text-slate-900">{{ $c->name }}</div>
                <div class="text-xs text-slate-500">Sections: {{ $c->sections->pluck('name')->join(', ') ?: 'None' }}</div>
                <div class="text-xs text-slate-500">Subjects: {{ $c->subjects->pluck('name')->join(', ') ?: 'None' }}</div>
            </div>
        @endforeach
    </div>
</div>
@endsection
