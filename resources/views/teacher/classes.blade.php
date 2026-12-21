@extends('layouts.app')
@section('title', 'Class List')
@section('page_title', 'My Assigned Classes')

@section('content')
<div class="space-y-5" x-data="{
    editOpen: false,
    updateUrl: '',
    deleteUrl: '',
    classInput: '',
    sectionChoice: 'None',
    customSection: '',
    room: '',
    capacity: 40,
    stdSections: ['None', 'A', 'B', 'C', 'D', 'E', 'F'],
    openEdit(sec) {
        this.updateUrl = sec.updateUrl;
        this.deleteUrl = sec.deleteUrl;
        this.classInput = sec.className;
        if (this.stdSections.includes(sec.sectionName)) {
            this.sectionChoice = sec.sectionName;
            this.customSection = '';
        } else {
            this.sectionChoice = '__custom__';
            this.customSection = sec.sectionName;
        }
        this.room = sec.room || '';
        this.capacity = sec.capacity || 40;
        this.editOpen = true;
    },
    formattedClass() {
        const c = (this.classInput || '').trim();
        if (!c) return '';
        return /^\d{1,2}$/.test(c) ? 'Class ' + parseInt(c, 10) : c;
    },
    resolvedSection() {
        if (this.sectionChoice === '__custom__') return (this.customSection || '').trim();
        return this.sectionChoice;
    },
    previewLabel() {
        const c = this.formattedClass();
        const s = this.resolvedSection();
        if (!c) return '';
        return s && s.toLowerCase() !== 'none' ? c + ' – ' + s : c;
    },
    subAddOpen: false,
    subClassId: '',
    subClassName: '',
    subName: '',
    subCode: '',
    subFullMarks: 100,
    subPassMarks: 33,
    openAddSubject(classId, className) {
        this.subClassId = classId;
        this.subClassName = className;
        this.subName = '';
        this.subCode = '';
        this.subFullMarks = 100;
        this.subPassMarks = 33;
        this.subAddOpen = true;
    }
}">
    <div class="flex flex-wrap justify-between items-center gap-3">
        <p class="text-sm text-gray-500">Classes and sections currently assigned to you. Click <strong>Edit</strong> to rename a class/section or update room &amp; capacity.</p>
        <a href="{{ route('teacher.attendance', ['import' => 1]) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
            + Create Class &amp; Import Students
        </a>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($sections as $sec)
            @php
                $label = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                $secAssignments = $assignmentsBySection->get($sec->id, collect());
                $isClassTeacher = $secAssignments->contains('is_class_teacher', true);
                $secPayload = [
                    'updateUrl' => route('teacher.sections.update', $sec),
                    'deleteUrl' => route('teacher.sections.destroy', $sec),
                    'className' => $sec->schoolClass->name,
                    'sectionName' => $sec->name,
                    'room' => $sec->room ?? '',
                    'capacity' => $sec->capacity ?? 40,
                ];
            @endphp
            <div class="erp-card p-5 space-y-4">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <h2 class="text-lg font-bold text-gray-900 truncate">{{ $label }}</h2>
                        <div class="text-xs text-gray-500 mt-0.5">{{ $sec->room ? 'Room '.$sec->room.' · ' : '' }}Capacity: {{ $sec->capacity }}</div>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        @if($isClassTeacher)
                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-200">Class Teacher</span>
                        @endif
                        <button type="button"
                                @click="openEdit(@js($secPayload))"
                                class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-amber-100 hover:text-amber-800 transition">
                            Edit
                        </button>
                    </div>
                </div>

                <div class="flex items-center gap-4 text-sm">
                    <div>
                        <span class="text-xs text-gray-500 block">Active Students</span>
                        <span class="text-2xl font-bold text-gray-900 tabular-nums">{{ $sec->students_count }}</span>
                    </div>
                    <div class="border-l border-gray-200 pl-4 min-w-0">
                        <span class="text-xs text-gray-500 block">Assigned Subjects</span>
                        <span class="text-xs font-medium text-gray-700">
                            {{ $secAssignments->pluck('subject.name')->filter()->join(', ') ?: ($isClassTeacher ? 'All Class Subjects' : '—') }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-2 border-t border-gray-100">
                    <a href="{{ route('teacher.attendance', ['section_id' => $sec->id]) }}" class="erp-btn-primary text-xs text-center">Attendance</a>
                    <a href="{{ route('teacher.students', ['section_id' => $sec->id]) }}" class="erp-btn-secondary text-xs text-center">Students</a>
                    <a href="{{ route('teacher.subjects', ['class_id' => $sec->school_class_id]) }}" class="erp-btn-secondary text-xs text-center">Subjects</a>
                    <a href="{{ route('teacher.exams', ['class_id' => $sec->school_class_id]) }}" class="erp-btn-secondary text-xs text-center">Exams</a>
                </div>
                <button type="button"
                        @click="openAddSubject({{ $sec->school_class_id }}, @js($sec->schoolClass->name))"
                        class="w-full py-1.5 rounded-lg bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 text-xs font-semibold hover:bg-emerald-100 transition">
                    + Add Subject to {{ $sec->schoolClass->name }}
                </button>
            </div>
        @empty
            <div class="sm:col-span-2 lg:col-span-3 erp-card p-10 text-center text-gray-400 text-sm">
                No classes assigned yet. Click <strong>+ Create Class &amp; Import Students</strong> to start!
            </div>
        @endforelse
    </div>

    <!-- Edit Class & Section Modal -->
    <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="editOpen = false">
        <div @click.outside="editOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Manage Class &amp; Section</div>
                    <h2 class="text-base font-bold text-gray-900">Edit Class / Section</h2>
                </div>
                <button type="button" @click="editOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
            </div>

            <form :action="updateUrl" method="POST" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="redirect_to" value="classes">
                <input type="hidden" name="class_name" :value="formattedClass()">
                <input type="hidden" name="section_name" :value="resolvedSection()">

                <div class="grid sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class *</label>
                        <input type="text" x-model="classInput" required placeholder="e.g. 7 (or Class 7)" class="erp-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Section *</label>
                        <select x-model="sectionChoice" class="erp-input">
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

                <div x-show="sectionChoice === '__custom__'" x-cloak>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Custom Section Name *</label>
                    <input type="text" x-model="customSection" :required="sectionChoice === '__custom__'" placeholder="e.g. Rose, Science" class="erp-input">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Room (Optional)</label>
                        <input type="text" name="room" x-model="room" placeholder="e.g. 201" class="erp-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Capacity</label>
                        <input type="number" name="capacity" x-model="capacity" min="1" max="500" class="erp-input">
                    </div>
                </div>

                <div x-show="previewLabel()" class="rounded-lg bg-amber-50/70 ring-1 ring-amber-200 px-3.5 py-2 text-xs text-gray-700">
                    Will save as: <strong class="text-amber-800" x-text="previewLabel()"></strong>
                </div>

                <div class="flex justify-between items-center pt-3 border-t border-gray-100">
                    <button type="submit" form="delete-class-section-form" onclick="return confirm('Delete this section? Only empty sections can be deleted.')" class="text-xs font-semibold text-rose-600 hover:text-rose-700 hover:underline">
                        Delete Section
                    </button>
                    <div class="flex gap-2">
                        <button type="button" @click="editOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                        <button type="submit" class="erp-btn-primary text-xs">Save Changes</button>
                    </div>
                </div>
            </form>

            <form id="delete-class-section-form" :action="deleteUrl" method="POST" class="hidden">
                @csrf
                @method('DELETE')
                <input type="hidden" name="redirect_to" value="classes">
            </form>
        </div>
    </div>

    <!-- Add Subject Modal -->
    <div x-show="subAddOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="subAddOpen = false">
        <div @click.outside="subAddOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600" x-text="'Add Subject · ' + subClassName"></div>
                    <h2 class="text-base font-bold text-gray-900">New Subject</h2>
                </div>
                <button type="button" @click="subAddOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
            </div>

            <form action="{{ route('teacher.subjects.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="school_class_id" :value="subClassId">

                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject Name *</label>
                    <input type="text" name="name" x-model="subName" required maxlength="80" placeholder="e.g. Bangla, English, Mathematics" class="erp-input">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject Code (Optional)</label>
                    <input type="text" name="code" x-model="subCode" maxlength="30" placeholder="Auto-generated if blank (e.g. BAN-1)" class="erp-input font-mono uppercase">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Full Marks *</label>
                        <input type="number" name="full_marks" x-model="subFullMarks" required min="1" max="1000" step="0.5" class="erp-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Pass Marks *</label>
                        <input type="number" name="pass_marks" x-model="subPassMarks" required min="0" max="1000" step="0.5" class="erp-input">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                    <button type="button" @click="subAddOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">+ Add Subject</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
