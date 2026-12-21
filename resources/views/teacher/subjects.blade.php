@extends('layouts.app')
@section('title', 'Subject List')
@section('page_title', 'My Assigned Subjects')

@section('content')
<div class="space-y-4" x-data="{
    bulkOpen: false,
    bulkStep: 1,
    bulkClassId: @js((string) ($selectedClass?->id ?? $classes->first()?->id ?? '')),
    defaultFull: 100,
    defaultPass: 33,
    rawText: '',
    parsed: [],
    parseError: '',
    classNames: @js($classes->pluck('name', 'id')),
    openBulk(classId = null) {
        if (classId) {
            this.bulkClassId = String(classId);
        }
        this.bulkStep = 1;
        this.parseError = '';
        this.bulkOpen = true;
    },
    closeBulk() {
        this.bulkOpen = false;
        this.parseError = '';
    },
    selectedClassLabel() {
        return this.classNames[this.bulkClassId] || '';
    },
    parseRawSubjects() {
        this.parseError = '';
        if (!this.bulkClassId) {
            this.parseError = 'Please select a Class first.';
            return;
        }
        const lines = (this.rawText || '').split(/\r?\n/).map(l => l.trim()).filter(l => l.length > 0);
        if (lines.length === 0) {
            this.parseError = 'Please paste at least one subject name.';
            return;
        }

        const rows = [];
        lines.forEach((line, idx) => {
            const parts = line.split(/[\t|,]+|\s+[-–—]\s+/).map(p => p.trim()).filter(Boolean);
            let name = line;
            let code = '';
            let full = Number(this.defaultFull) || 100;
            let pass = Number(this.defaultPass) || 33;

            if (parts.length >= 4) {
                name = parts[0];
                code = parts[1];
                full = parseFloat(parts[2]) || full;
                pass = parseFloat(parts[3]) || pass;
            } else if (parts.length === 3) {
                name = parts[0];
                if (/^\d+(\.\d+)?$/.test(parts[1]) && /^\d+(\.\d+)?$/.test(parts[2])) {
                    full = parseFloat(parts[1]);
                    pass = parseFloat(parts[2]);
                } else {
                    code = parts[1];
                    full = parseFloat(parts[2]) || full;
                }
            } else if (parts.length === 2) {
                name = parts[0];
                if (/^\d+(\.\d+)?$/.test(parts[1])) {
                    full = parseFloat(parts[1]);
                } else {
                    code = parts[1];
                }
            } else if (line.includes('-')) {
                const dashParts = line.split('-').map(p => p.trim()).filter(Boolean);
                if (dashParts.length >= 2 && /^[A-Za-z0-9]+$/.test(dashParts[dashParts.length - 1]) && dashParts[dashParts.length - 1].length <= 12) {
                    const tail = dashParts[dashParts.length - 1];
                    if (/^\d+$/.test(tail)) {
                        full = parseFloat(tail);
                        name = dashParts.slice(0, -1).join(' ');
                    } else if (/^[A-Za-z]{2,}\d*$/.test(tail) && tail === tail.toUpperCase()) {
                        code = tail;
                        name = dashParts.slice(0, -1).join(' ');
                    }
                }
            }

            if (name) {
                rows.push({
                    uid: Date.now() + idx + Math.random(),
                    name,
                    code: code.toUpperCase(),
                    full_marks: full,
                    pass_marks: pass,
                });
            }
        });

        if (rows.length === 0) {
            this.parseError = 'No valid subject names found.';
            return;
        }
        this.parsed = rows;
        this.bulkStep = 2;
    },
    addRow() {
        this.parsed.push({
            uid: Date.now() + Math.random(),
            name: '',
            code: '',
            full_marks: Number(this.defaultFull) || 100,
            pass_marks: Number(this.defaultPass) || 33,
        });
    },
    removeRow(idx) {
        this.parsed.splice(idx, 1);
    },
    duplicateNames() {
        const counts = {};
        this.parsed.forEach(r => {
            const k = (r.name || '').trim().toLowerCase();
            if (k) counts[k] = (counts[k] || 0) + 1;
        });
        return Object.keys(counts).filter(k => counts[k] > 1);
    }
}">
    @if(! $selectedClass)
        <!-- Step 1: Class-wise Cards -->
        <div class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-bold text-gray-900">Select a Class to View Subjects</h2>
                    <span class="text-xs text-gray-500">{{ $classes->count() }} class(es)</span>
                </div>
                @if($classes->isNotEmpty())
                    <button type="button" @click="openBulk()" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm transition inline-flex items-center gap-1.5">
                        + Bulk Import Subjects
                    </button>
                @endif
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($classes as $cls)
                    @php
                        $subCount = $subjectsCountByClass->get($cls->id, 0);
                    @endphp
                    <a href="{{ route('teacher.subjects', ['class_id' => $cls->id]) }}"
                       class="erp-card p-5 hover:ring-2 hover:ring-amber-400 transition group flex items-center justify-between gap-4">
                        <div class="min-w-0">
                            <div class="text-lg font-bold text-gray-900 group-hover:text-amber-700 transition truncate">{{ $cls->name }}</div>
                            <div class="text-xs text-gray-500 mt-1">Click to view &amp; edit subjects →</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $subCount }}</div>
                            <div class="text-[11px] font-medium text-gray-400">subject(s)</div>
                        </div>
                    </a>
                @empty
                    <div class="sm:col-span-2 lg:col-span-3 erp-card p-10 text-center text-gray-400 text-sm">
                        No classes assigned to you yet.
                    </div>
                @endforelse
            </div>
        </div>
    @else
        <!-- Step 2: Subjects Table for Selected Class -->
        <div class="space-y-4" x-data="{
            addOpen: false,
            editOpen: false,
            updateUrl: '',
            deleteUrl: '',
            className: '',
            name: '',
            code: '',
            fullMarks: 100,
            passMarks: 33,
            openEdit(sub) {
                this.updateUrl = sub.updateUrl;
                this.deleteUrl = sub.deleteUrl;
                this.className = sub.className;
                this.name = sub.name;
                this.code = sub.code;
                this.fullMarks = sub.fullMarks;
                this.passMarks = sub.passMarks;
                this.editOpen = true;
            }
        }">
            <div class="erp-table-wrap">
                <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                    <div class="flex items-center gap-3">
                        <a href="{{ route('teacher.subjects') }}" class="erp-btn-secondary text-xs py-1.5 px-3">← All Classes</a>
                        <div>
                            <h2 class="font-bold text-gray-900 text-sm">{{ $selectedClass->name }} — Subjects</h2>
                            <div class="text-xs text-gray-500">{{ $subjects->count() }} subject(s)</div>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="openBulk({{ $selectedClass->id }})" class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
                            + Bulk Import Subjects
                        </button>
                        <button type="button" @click="addOpen = true" class="erp-btn-secondary text-xs py-1.5 px-3">
                            + Add Single
                        </button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="text-left px-4 py-2.5">Subject</th>
                                <th class="text-left px-4 py-2.5">Code</th>
                                <th class="text-left px-4 py-2.5">Class</th>
                                <th class="text-right px-4 py-2.5">Full Marks</th>
                                <th class="text-right px-4 py-2.5">Pass Marks</th>
                                <th class="text-right px-4 py-2.5">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($subjects as $sub)
                                @php
                                    $firstSec = $sectionsByClass->get($sub->school_class_id, collect())->first();
                                    $subPayload = [
                                        'updateUrl' => route('teacher.subjects.update', $sub),
                                        'deleteUrl' => route('teacher.subjects.destroy', $sub),
                                        'className' => $sub->schoolClass->name,
                                        'name' => $sub->name,
                                        'code' => $sub->code,
                                        'fullMarks' => (float) $sub->full_marks,
                                        'passMarks' => (float) $sub->pass_marks,
                                    ];
                                @endphp
                                <tr class="hover:bg-gray-50/60">
                                    <td class="px-4 py-3 font-semibold text-gray-900">{{ $sub->name }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-gray-600">{{ $sub->code }}</td>
                                    <td class="px-4 py-3 text-gray-700">{{ $sub->schoolClass->name }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $sub->full_marks }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums text-gray-500">{{ $sub->pass_marks }}</td>
                                    <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                        <button type="button"
                                                @click="openEdit(@js($subPayload))"
                                                class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-gray-100 text-gray-700 hover:bg-amber-100 hover:text-amber-800 transition">
                                            Edit
                                        </button>
                                        <a href="{{ route('teacher.marks', array_filter(['section_id' => $firstSec?->id, 'subject_id' => $sub->id])) }}"
                                           class="text-xs font-semibold text-amber-600 hover:underline">Enter Marks →</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No subjects assigned to {{ $selectedClass->name }} yet. Click <strong>+ Bulk Import Subjects</strong> to add them all at once!</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Edit Subject Modal -->
            <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="editOpen = false">
                <div @click.outside="editOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600" x-text="'Edit Subject · ' + className"></div>
                            <h2 class="text-base font-bold text-gray-900">Update Subject Details</h2>
                        </div>
                        <button type="button" @click="editOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
                    </div>

                    <form :action="updateUrl" method="POST" class="p-6 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject Name *</label>
                            <input type="text" name="name" x-model="name" required maxlength="80" class="erp-input">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject Code *</label>
                            <input type="text" name="code" x-model="code" required maxlength="30" class="erp-input font-mono uppercase">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Full Marks *</label>
                                <input type="number" name="full_marks" x-model="fullMarks" required min="1" max="1000" step="0.5" class="erp-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Pass Marks *</label>
                                <input type="number" name="pass_marks" x-model="passMarks" required min="0" max="1000" step="0.5" class="erp-input">
                            </div>
                        </div>

                        <div class="flex justify-between items-center pt-3 border-t border-gray-100">
                            <button type="submit" form="delete-subject-form" onclick="return confirm('Delete this subject? Only unused subjects (no marks/routine/homework) can be deleted.')" class="text-xs font-semibold text-rose-600 hover:text-rose-700 hover:underline">
                                Delete Subject
                            </button>
                            <div class="flex gap-2">
                                <button type="button" @click="editOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                                <button type="submit" class="erp-btn-primary text-xs">Save Changes</button>
                            </div>
                        </div>
                    </form>

                    <form id="delete-subject-form" :action="deleteUrl" method="POST" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                </div>
            </div>

            <!-- Add Single Subject Modal -->
            <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="addOpen = false">
                <div @click.outside="addOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Add Subject · {{ $selectedClass->name }}</div>
                            <h2 class="text-base font-bold text-gray-900">New Subject</h2>
                        </div>
                        <button type="button" @click="addOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
                    </div>

                    <form action="{{ route('teacher.subjects.store') }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="school_class_id" value="{{ $selectedClass->id }}">

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject Name *</label>
                            <input type="text" name="name" required maxlength="80" placeholder="e.g. Bangla, English, Mathematics" class="erp-input">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject Code (Optional)</label>
                            <input type="text" name="code" maxlength="30" placeholder="Auto-generated if blank" class="erp-input font-mono uppercase">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Full Marks *</label>
                                <input type="number" name="full_marks" value="100" required min="1" max="1000" step="0.5" class="erp-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Pass Marks *</label>
                                <input type="number" name="pass_marks" value="33" required min="0" max="1000" step="0.5" class="erp-input">
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                            <button type="button" @click="addOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">+ Add Subject</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- 2-Step Bulk Import Subjects Modal -->
    <div x-show="bulkOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="closeBulk()">
        <div @click.outside="closeBulk()" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600" x-text="bulkStep === 1 ? 'Step 1 of 2 · Class & Raw Subject List' : 'Step 2 of 2 · Review, Edit & Save Subjects'"></div>
                    <h2 class="text-base font-bold text-gray-900 mt-0.5">
                        <span x-show="bulkStep === 1">Bulk Import Subjects</span>
                        <span x-show="bulkStep === 2" x-cloak>Confirm Parsed Subjects</span>
                    </h2>
                </div>
                <button type="button" @click="closeBulk()" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
            </div>

            <!-- Step 1: Class + Defaults + Raw Textarea -->
            <div x-show="bulkStep === 1" class="p-6 space-y-4 overflow-y-auto">
                <div x-show="parseError" x-cloak class="rounded-lg bg-rose-50 ring-1 ring-rose-200 text-rose-700 px-3.5 py-2.5 text-xs font-medium" x-text="parseError"></div>

                <div class="grid sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-1">
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class *</label>
                        <select x-model="bulkClassId" class="erp-input">
                            @foreach($classes as $cls)
                                <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Default Full Marks</label>
                        <input type="number" x-model="defaultFull" min="1" max="1000" step="0.5" class="erp-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Default Pass Marks</label>
                        <input type="number" x-model="defaultPass" min="0" max="1000" step="0.5" class="erp-input">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Paste Subjects List (One per line) *</label>
                    <textarea x-model="rawText" rows="8" class="erp-input font-mono text-xs"
                              placeholder="Bangla&#10;English&#10;Mathematics&#10;General Science, 100, 33&#10;ICT | ICT-1 | 50 | 17"></textarea>
                    <p class="text-[11px] text-gray-500 mt-1.5">
                        খালি লাইন অটো বাদ পড়বে। সাপোর্ট করে: <code>Bangla</code>, <code>Name, Full, Pass</code>, <code>Name, CODE</code>, <code>Name | CODE | Full | Pass</code> অথবা Excel কপি-পেস্ট। Code খালি থাকলে নিজেই তৈরি হবে।
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" @click="closeBulk()" class="erp-btn-secondary text-xs">Cancel</button>
                    <button type="button" @click="parseRawSubjects()" class="erp-btn-primary text-xs">Parse &amp; Preview →</button>
                </div>
            </div>

            <!-- Step 2: Editable Review Table -->
            <form x-show="bulkStep === 2" x-cloak action="{{ route('teacher.subjects.bulk-import') }}" method="POST" class="flex flex-col flex-1 min-h-0">
                @csrf
                <input type="hidden" name="school_class_id" :value="bulkClassId">

                <div class="p-6 space-y-3 overflow-y-auto flex-1">
                    <div class="flex flex-wrap items-center justify-between gap-2 bg-amber-50/70 ring-1 ring-amber-200 rounded-lg px-3.5 py-2.5 text-xs">
                        <span>
                            Adding <strong class="text-gray-900" x-text="parsed.length"></strong> subject(s) into
                            <strong class="text-amber-800" x-text="selectedClassLabel()"></strong>
                        </span>
                        <button type="button" @click="addRow()" class="font-semibold text-emerald-700 hover:underline">+ Add Row</button>
                    </div>

                    <div x-show="duplicateNames().length > 0" x-cloak class="rounded-lg bg-rose-50 ring-1 ring-rose-200 text-rose-700 px-3.5 py-2 text-xs font-medium">
                        Duplicate subject name(s): <span x-text="duplicateNames().join(', ')"></span>
                    </div>

                    <div class="border border-gray-200 rounded-xl overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                                <tr>
                                    <th class="px-2.5 py-2 text-center w-14">Serial</th>
                                    <th class="px-2.5 py-2 text-left">Subject Name *</th>
                                    <th class="px-2.5 py-2 text-left w-28">Code (Opt)</th>
                                    <th class="px-2.5 py-2 text-center w-24">Full *</th>
                                    <th class="px-2.5 py-2 text-center w-24">Pass *</th>
                                    <th class="px-2 py-2 w-8"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <template x-for="(row, idx) in parsed" :key="row.uid">
                                    <tr>
                                        <td class="px-2.5 py-2 text-center font-bold text-gray-600 tabular-nums" x-text="idx + 1"></td>
                                        <td class="px-2.5 py-2">
                                            <input type="text" :name="'subjects[' + idx + '][name]'" x-model="row.name" required maxlength="80" class="erp-input py-1.5 text-xs">
                                        </td>
                                        <td class="px-2.5 py-2">
                                            <input type="text" :name="'subjects[' + idx + '][code]'" x-model="row.code" maxlength="30" placeholder="Auto" class="erp-input py-1.5 text-xs font-mono uppercase">
                                        </td>
                                        <td class="px-2 py-2">
                                            <input type="number" :name="'subjects[' + idx + '][full_marks]'" x-model="row.full_marks" required min="1" max="1000" step="0.5" class="erp-input py-1.5 px-2 text-xs text-center min-w-[82px]">
                                        </td>
                                        <td class="px-2 py-2">
                                            <input type="number" :name="'subjects[' + idx + '][pass_marks]'" x-model="row.pass_marks" required min="0" max="1000" step="0.5" class="erp-input py-1.5 px-2 text-xs text-center min-w-[82px]">
                                        </td>
                                        <td class="px-2 py-2 text-center">
                                            <button type="button" @click="removeRow(idx)" class="text-rose-500 hover:text-rose-700 font-bold text-sm" title="Remove row">×</button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-between items-center gap-2 shrink-0">
                    <button type="button" @click="bulkStep = 1; parseError = ''" class="erp-btn-secondary text-xs">← Back</button>
                    <button type="submit" :disabled="parsed.length === 0"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                        Confirm &amp; Save Subjects
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
