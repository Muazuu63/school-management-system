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
    <div class="erp-card p-5">
        <h2 class="font-bold text-gray-900 text-sm mb-3">Add Staff / Teacher</h2>
        <form action="{{ route('admin.staff.store') }}" method="POST" autocomplete="off" class="grid sm:grid-cols-2 gap-2.5">
            @csrf
            <input type="text" name="name" required placeholder="Full Name" autocomplete="off" class="erp-input">
            <input type="text" name="employee_no" required placeholder="Employee ID (T1005)" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="erp-input">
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

<div class="bg-white rounded-2xl border border-slate-200 p-5" x-data="{
    secOpen: false,
    secUpdateUrl: '',
    secDeleteUrl: '',
    secClassInput: '',
    secChoice: 'None',
    secCustom: '',
    secRoom: '',
    secCapacity: 40,
    stdSections: ['None', 'A', 'B', 'C', 'D', 'E', 'F'],
    openSec(s) {
        this.secUpdateUrl = s.updateUrl;
        this.secDeleteUrl = s.deleteUrl;
        this.secClassInput = s.className;
        if (this.stdSections.includes(s.sectionName)) {
            this.secChoice = s.sectionName;
            this.secCustom = '';
        } else {
            this.secChoice = '__custom__';
            this.secCustom = s.sectionName;
        }
        this.secRoom = s.room || '';
        this.secCapacity = s.capacity || 40;
        this.secOpen = true;
    },
    fmtClass() {
        const c = (this.secClassInput || '').trim();
        if (!c) return '';
        return /^\d{1,2}$/.test(c) ? 'Class ' + parseInt(c, 10) : c;
    },
    resSec() {
        return this.secChoice === '__custom__' ? (this.secCustom || '').trim() : this.secChoice;
    },
    subOpen: false,
    subUpdateUrl: '',
    subDeleteUrl: '',
    subClassName: '',
    subName: '',
    subCode: '',
    subFull: 100,
    subPass: 33,
    openSub(sub) {
        this.subUpdateUrl = sub.updateUrl;
        this.subDeleteUrl = sub.deleteUrl;
        this.subClassName = sub.className;
        this.subName = sub.name;
        this.subCode = sub.code;
        this.subFull = sub.fullMarks;
        this.subPass = sub.passMarks;
        this.subOpen = true;
    }
}">
    <h2 class="font-bold text-slate-900 mb-3">Classes Overview</h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
        @php
            $canEditAcademics = ! auth()->user()->hasRole('super_admin');
        @endphp
        @foreach($classes as $c)
            <div class="border border-slate-200 rounded-xl p-4 space-y-3">
                <div class="font-bold text-slate-900">{{ $c->name }}</div>
                <div class="space-y-1">
                    <div class="text-[11px] font-semibold uppercase text-slate-400">Sections</div>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($c->sections as $s)
                            @php
                                $secPayload = [
                                    'updateUrl' => route('admin.sections.update', $s),
                                    'deleteUrl' => route('admin.sections.destroy', $s),
                                    'className' => $c->name,
                                    'sectionName' => $s->name,
                                    'room' => $s->room ?? '',
                                    'capacity' => $s->capacity ?? 40,
                                ];
                            @endphp
                            @if($canEditAcademics)
                                <button type="button" @click="openSec(@js($secPayload))" class="px-2 py-0.5 rounded-md bg-slate-100 hover:bg-amber-100 text-xs text-slate-700 hover:text-amber-800 font-medium transition">
                                    {{ $s->name }} <span class="text-slate-400">✎</span>
                                </button>
                            @else
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-xs text-slate-700 font-medium">{{ $s->name }}</span>
                            @endif
                        @empty
                            <span class="text-xs text-slate-400">None</span>
                        @endforelse
                    </div>
                </div>
                <div class="space-y-1">
                    <div class="text-[11px] font-semibold uppercase text-slate-400">Subjects</div>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse($c->subjects as $sub)
                            @php
                                $subPayload = [
                                    'updateUrl' => route('admin.subjects.update', $sub),
                                    'deleteUrl' => route('admin.subjects.destroy', $sub),
                                    'className' => $c->name,
                                    'name' => $sub->name,
                                    'code' => $sub->code,
                                    'fullMarks' => (float) $sub->full_marks,
                                    'passMarks' => (float) $sub->pass_marks,
                                ];
                            @endphp
                            @if($canEditAcademics)
                                <button type="button" @click="openSub(@js($subPayload))" class="px-2 py-0.5 rounded-md bg-amber-50 hover:bg-amber-100 ring-1 ring-amber-200 text-xs text-amber-800 font-medium transition">
                                    {{ $sub->name }} <span class="text-amber-500">✎</span>
                                </button>
                            @else
                                <span class="px-2 py-0.5 rounded-md bg-slate-50 ring-1 ring-slate-200 text-xs text-slate-700">{{ $sub->name }}</span>
                            @endif
                        @empty
                            <span class="text-xs text-slate-400">None</span>
                        @endforelse
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if($canEditAcademics)
        <!-- Edit Section Modal -->
        <div x-show="secOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="secOpen = false">
            <div @click.outside="secOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                    <h3 class="text-base font-bold text-gray-900">Edit Class / Section</h3>
                    <button type="button" @click="secOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 text-lg leading-none">×</button>
                </div>
                <form :action="secUpdateUrl" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_to" value="classes">
                    <input type="hidden" name="class_name" :value="fmtClass()">
                    <input type="hidden" name="section_name" :value="resSec()">
                    <div class="grid sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class *</label>
                            <input type="text" x-model="secClassInput" required class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Section *</label>
                            <select x-model="secChoice" class="erp-input">
                                <option value="None">None</option>
                                <option value="A">A</option>
                                <option value="B">B</option>
                                <option value="C">C</option>
                                <option value="D">D</option>
                                <option value="E">E</option>
                                <option value="F">F</option>
                                <option value="__custom__">Edit (Custom)</option>
                            </select>
                        </div>
                    </div>
                    <div x-show="secChoice === '__custom__'" x-cloak>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Custom Section Name *</label>
                        <input type="text" x-model="secCustom" :required="secChoice === '__custom__'" class="erp-input">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Room</label>
                            <input type="text" name="room" x-model="secRoom" class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Capacity</label>
                            <input type="number" name="capacity" x-model="secCapacity" min="1" max="500" class="erp-input">
                        </div>
                    </div>
                    <div class="flex justify-between items-center pt-3 border-t border-gray-100">
                        <button type="submit" form="admin-delete-section-form" onclick="return confirm('Delete this empty section?')" class="text-xs font-semibold text-rose-600 hover:underline">Delete Section</button>
                        <div class="flex gap-2">
                            <button type="button" @click="secOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                            <button type="submit" class="erp-btn-primary text-xs">Save Changes</button>
                        </div>
                    </div>
                </form>
                <form id="admin-delete-section-form" :action="secDeleteUrl" method="POST" class="hidden">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="redirect_to" value="classes">
                </form>
            </div>
        </div>

        <!-- Edit Subject Modal -->
        <div x-show="subOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="subOpen = false">
            <div @click.outside="subOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600" x-text="'Edit Subject · ' + subClassName"></div>
                        <h3 class="text-base font-bold text-gray-900">Update Subject</h3>
                    </div>
                    <button type="button" @click="subOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 text-lg leading-none">×</button>
                </div>
                <form :action="subUpdateUrl" method="POST" class="p-6 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject Name *</label>
                        <input type="text" name="name" x-model="subName" required class="erp-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject Code *</label>
                        <input type="text" name="code" x-model="subCode" required class="erp-input font-mono uppercase">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Full Marks *</label>
                            <input type="number" name="full_marks" x-model="subFull" required min="1" max="1000" step="0.5" class="erp-input">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Pass Marks *</label>
                            <input type="number" name="pass_marks" x-model="subPass" required min="0" max="1000" step="0.5" class="erp-input">
                        </div>
                    </div>
                    <div class="flex justify-between items-center pt-3 border-t border-gray-100">
                        <button type="submit" form="admin-delete-subject-form" onclick="return confirm('Delete this unused subject?')" class="text-xs font-semibold text-rose-600 hover:underline">Delete Subject</button>
                        <div class="flex gap-2">
                            <button type="button" @click="subOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                            <button type="submit" class="erp-btn-primary text-xs">Save Changes</button>
                        </div>
                    </div>
                </form>
                <form id="admin-delete-subject-form" :action="subDeleteUrl" method="POST" class="hidden">
                    @csrf
                    @method('DELETE')
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
