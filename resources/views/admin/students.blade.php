@extends('layouts.app')
@section('title', 'Students')
@section('page_title', 'Student Management')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-5" x-data="{ open: false }">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <form action="{{ route('admin.students') }}" method="GET" class="flex flex-wrap gap-2">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, ID, phone..." class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <select name="class_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                <option value="">All Classes</option>
                @foreach($classes as $c)<option value="{{ $c->id }}" @selected(request('class_id') == $c->id)>{{ $c->name }}</option>@endforeach
            </select>
            <button class="px-4 py-2 rounded-xl bg-slate-800 text-white text-sm font-semibold">Filter</button>
        </form>
        <div class="flex flex-wrap gap-2">
            @unless(auth()->user()->hasRole('super_admin'))
                <a href="{{ route('admin.students.remove') }}" class="px-4 py-2 rounded-xl bg-rose-50 text-rose-700 ring-1 ring-rose-200 text-sm font-semibold hover:bg-rose-100">Remove Students</a>
            @endunless
            <button @click="open = !open" class="px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">+ Add Student</button>
        </div>
    </div>

    <form x-show="open" x-cloak action="{{ route('admin.students.store') }}" method="POST" autocomplete="off" class="grid sm:grid-cols-3 lg:grid-cols-4 gap-3 mt-4 pt-4 border-t border-slate-100">
        @csrf
        <input type="text" name="name" required placeholder="Student Name *" autocomplete="off" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <select name="section_id" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">Class / Section *</option>
            @foreach($classes as $c)
                @foreach($c->sections as $s)
                    <option value="{{ $s->id }}">{{ $c->name }} – {{ $s->name }}</option>
                @endforeach
            @endforeach
        </select>
        <input type="number" name="roll" required min="1" placeholder="Roll *" autocomplete="off" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="guardian_name" required placeholder="Guardian Name *" autocomplete="off" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="guardian_phone" required placeholder="Guardian Phone *" autocomplete="off" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <select name="parent_user_id" class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            <option value="">Link Parent (opt)</option>
            @foreach($parents as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->login }})</option>@endforeach
        </select>
        <x-password-input name="password" minlength="8" placeholder="Login Password (8+) *" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="rounded-xl border-slate-300 py-2" />
        <button class="rounded-xl bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 px-4 py-2">Enroll Student</button>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="text-left px-4 py-3">ID</th>
                    <th class="text-left px-4 py-3">Student</th>
                    <th class="text-left px-4 py-3">Class</th>
                    <th class="text-center px-4 py-3">Roll</th>
                    <th class="text-left px-4 py-3">Guardian</th>
                    <th class="text-center px-4 py-3">Status</th>
                    <th class="text-right px-4 py-3">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($students as $st)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-indigo-700 font-semibold">{{ $st->student_no }}</td>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $st->user->name }}</td>
                        <td class="px-4 py-3">{{ $st->schoolClass->name }} ({{ $st->section->name }})</td>
                        <td class="px-4 py-3 text-center">{{ $st->roll }}</td>
                        <td class="px-4 py-3 text-xs">{{ $st->guardian_name }}<div class="text-slate-400">{{ $st->guardian_phone }}</div></td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $st->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">{{ ucfirst($st->status) }}</span>
                        </td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('students.id-card', $st) }}" class="text-xs font-semibold text-indigo-600 hover:underline">ID Card</a>
                            <form action="{{ route('admin.students.toggle', $st) }}" method="POST" class="inline">@csrf
                                <button class="text-xs font-semibold {{ $st->status === 'active' ? 'text-amber-600' : 'text-emerald-600' }} hover:underline">{{ $st->status === 'active' ? 'Disable' : 'Enable' }}</button>
                            </form>
                            @unless(auth()->user()->hasRole('super_admin'))
                                <form action="{{ route('admin.students.destroy', $st) }}" method="POST" class="inline" onsubmit="return confirm('আপনি কি নিশ্চিত {{ addslashes($st->user->name) }} ({{ $st->student_no }}) কে রিমুভ করতে চান? (আগে অটো ব্যাকআপ নেওয়া হবে)');">@csrf @method('DELETE')
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-400">No students found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $students->links() }}</div>
</div>
@endsection
