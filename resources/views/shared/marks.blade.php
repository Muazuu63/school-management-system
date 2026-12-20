@extends('layouts.app')
@section('title', $isReadOnly ? 'Marks Report' : 'Marks Entry')
@section('page_title', $isReadOnly ? 'Exam Marks Report (Read-Only)' : 'Exam Marks Entry & Results')

@section('content')
@php
    $baseRoute = $isTeacher ? 'teacher.marks' : 'admin.marks';
    $storeRoute = $isTeacher ? 'teacher.marks.store' : 'admin.marks.store';
    $quickImportRoute = $isTeacher ? 'teacher.marks.quick-import' : 'admin.marks.quick-import';
    $marksExportRoute = $isTeacher ? 'teacher.exports.marks' : 'admin.exports.marks';
    $resultsExportRoute = $isTeacher ? 'teacher.exports.results' : 'admin.exports.results';
    $defaultExamId = $selectedExam?->id ?? $exams->first()?->id ?? '';
    $classOptions = $sections->pluck('schoolClass.name')->filter()->unique()->values()->all();
    $subjectOptions = $subjects->map(fn ($sub) => [
        'class_name' => $sub->schoolClass->name,
        'name' => $sub->name,
        'full_marks' => (float) $sub->full_marks,
        'pass_marks' => (float) $sub->pass_marks,
    ])->values()->all();
    $initClassName = $selectedSection?->schoolClass?->name ?? ($classOptions[0] ?? '');
    $initClassChoice = in_array($initClassName, $classOptions, true) ? $initClassName : ($initClassName !== '' ? '__custom__' : '');
    $initSubjectName = $selectedSubject?->name ?? '';
    $initSubjectExists = collect($subjectOptions)->contains(fn ($s) => $s['name'] === $initSubjectName && ($initClassName === '' || $s['class_name'] === $initClassName));
    $initSubjectChoice = $initSubjectExists ? $initSubjectName : ($initSubjectName !== '' ? '__custom__' : '');
@endphp

<div class="space-y-4"
     @if(! $isReadOnly)
     x-data="{
         quickOpen: false,
         quickStep: 1,
         classOptions: @js($classOptions),
         subjectOptions: @js($subjectOptions),
         knownStudents: @js($knownStudents ?? []),
         qExamId: @js((string) $defaultExamId),
         qClassChoice: @js($initClassChoice),
         qCustomClass: @js($initClassChoice === '__custom__' ? $initClassName : ''),
         qSectionChoice: @js($selectedSection && in_array($selectedSection->name, ['None','A','B','C','D','E','F'], true) ? $selectedSection->name : 'A'),
         qCustomSection: '',
         qSubjectChoice: @js($initSubjectChoice),
         qCustomSubject: @js($initSubjectChoice === '__custom__' ? $initSubjectName : ''),
         qFullMarks: @js($selectedSubject ? (float) $selectedSubject->full_marks : 100),
         qPassMarks: @js($selectedSubject ? (float) $selectedSubject->pass_marks : 33),
         qRaw: '',
         qRows: [],
         qError: '',
         filteredSubjects() {
             const cls = this.qFormattedClass();
             const list = cls
                 ? this.subjectOptions.filter(s => s.class_name === cls)
                 : this.subjectOptions;
             const seen = new Set();
             return list.filter(s => {
                 const k = s.name.toLowerCase();
                 if (seen.has(k)) return false;
                 seen.add(k);
                 return true;
             });
         },
         onClassChange() {
             const avail = this.filteredSubjects().map(s => s.name);
             if (this.qSubjectChoice !== '__custom__' && this.qSubjectChoice !== '' && !avail.includes(this.qSubjectChoice)) {
                 this.qSubjectChoice = '';
             }
         },
         onSubjectChange() {
             if (this.qSubjectChoice === '__custom__' || !this.qSubjectChoice) return;
             const match = this.filteredSubjects().find(s => s.name === this.qSubjectChoice);
             if (match) {
                 this.qFullMarks = match.full_marks;
                 this.qPassMarks = match.pass_marks;
             }
         },
         qFormattedClass() {
             const raw = this.qClassChoice === '__custom__' ? this.qCustomClass : this.qClassChoice;
             const c = (raw || '').trim();
             if (!c) return '';
             return /^\d{1,2}$/.test(c) ? 'Class ' + parseInt(c, 10) : c;
         },
         qResolvedSubject() {
             const raw = this.qSubjectChoice === '__custom__' ? this.qCustomSubject : this.qSubjectChoice;
             return (raw || '').trim();
         },
         qResolvedSection() {
             if (this.qSectionChoice === '__custom__') return (this.qCustomSection || '').trim();
             return this.qSectionChoice;
         },
         qPreviewLabel() {
             const c = this.qFormattedClass();
             const s = this.qResolvedSection();
             if (!c) return '';
             return s && s.toLowerCase() !== 'none' ? c + ' – ' + s : c;
         },
         openQuickAdd() {
             this.qError = '';
             this.quickStep = 1;
             this.quickOpen = true;
         },
         closeQuickAdd() {
             this.quickOpen = false;
             this.qError = '';
         },
         lookupByName(name) {
             const key = (name || '').trim().toLowerCase().replace(/\s+/g, ' ');
             if (!key) return null;
             const cls = this.qFormattedClass();
             const sec = this.qResolvedSection();
             const exactInTarget = this.knownStudents.find(s =>
                 s.name.toLowerCase().replace(/\s+/g, ' ') === key &&
                 (!cls || s.class_name === cls) &&
                 (!sec || s.section_name === sec)
             );
             if (exactInTarget) return exactInTarget;
             const exactInClass = this.knownStudents.find(s =>
                 s.name.toLowerCase().replace(/\s+/g, ' ') === key &&
                 (!cls || s.class_name === cls)
             );
             if (exactInClass) return exactInClass;
             return this.knownStudents.find(s => s.name.toLowerCase().replace(/\s+/g, ' ') === key) || null;
         },
         lookupById(studentNo) {
             const key = (studentNo || '').trim().toLowerCase();
             if (!key) return null;
             return this.knownStudents.find(s => s.student_no.toLowerCase() === key) || null;
         },
         onRowNameInput(row) {
             if ((row.student_no || '').trim() === '') {
                 const m = this.lookupByName(row.name);
                 if (m) {
                     row.student_no = m.student_no;
                     row.matched = true;
                 }
             }
         },
         onRowIdInput(row) {
             const m = this.lookupById(row.student_no);
             if (m) {
                 row.matched = true;
                 if (!(row.name || '').trim()) row.name = m.name;
             } else {
                 row.matched = false;
             }
         },
         qParse() {
             this.qError = '';
             if (!this.qExamId) {
                 this.qError = 'Please select an Exam.';
                 return;
             }
             if (!this.qFormattedClass()) {
                 this.qError = 'Please select or enter a Class (e.g. 7 or Class 7).';
                 return;
             }
             if (this.qSectionChoice === '__custom__' && !this.qResolvedSection()) {
                 this.qError = 'Please enter a custom Section name or pick None / A / B / C.';
                 return;
             }
             if (!this.qResolvedSubject()) {
                 this.qError = 'Please select or enter a Subject name (e.g. Mathematics).';
                 return;
             }
             const full = parseFloat(this.qFullMarks);
             const pass = parseFloat(this.qPassMarks);
             if (isNaN(full) || full <= 0) {
                 this.qError = 'Full Marks must be greater than 0.';
                 return;
             }
             if (isNaN(pass) || pass < 0 || pass > full) {
                 this.qError = 'Pass Marks must be between 0 and Full Marks.';
                 return;
             }
             const lines = this.qRaw.split(/\r?\n/).map(l => l.trim()).filter(l => l.length > 0);
             if (lines.length === 0) {
                 this.qError = 'Please paste at least one row (e.g. Ayaan Karim-85 or Ayaan Karim-2600001-85).';
                 return;
             }
             const rows = [];
             const bad = [];
             let autoMatched = 0;
             let missingIds = 0;
             lines.forEach((line, idx) => {
                 const parts = line.split(/[\s]*[-–—,|:\t]+[\s]*/).map(p => p.trim()).filter(Boolean);
                 let name = '';
                 let studentNo = '';
                 let marks = '';
                 let matched = false;
                 if (parts.length >= 3) {
                     const last = parts[parts.length - 1];
                     const secondLast = parts[parts.length - 2];
                     if (/^\d+(\.\d+)?$/.test(last)) {
                         marks = last;
                         studentNo = secondLast;
                         name = parts.slice(0, -2).join(' - ');
                         const byId = this.lookupById(studentNo);
                         if (byId) {
                             matched = true;
                             autoMatched++;
                             if (!name) name = byId.name;
                         }
                     } else {
                         bad.push('Line ' + (idx + 1));
                         return;
                     }
                 } else if (parts.length === 2) {
                     const [p0, p1] = parts;
                     const p1IsNumber = /^\d+(\.\d+)?$/.test(p1);
                     const p0IsIdLike = /^[A-Za-z0-9]+$/.test(p0) && /\d/.test(p0);
                     const p1MatchesKnownId = !!this.lookupById(p1);
                     const p1Num = p1IsNumber ? parseFloat(p1) : NaN;
                     const p1LooksLikeMark = p1IsNumber && !p1MatchesKnownId && (p1.includes('.') || (p1.replace(/^0+/, '').length <= 3 && p1Num <= full));

                     if (p0IsIdLike && p1IsNumber) {
                         // Format: ID-Mark (e.g. 2600001-85)
                         studentNo = p0;
                         marks = p1;
                         const byId = this.lookupById(studentNo);
                         if (byId) {
                             name = byId.name;
                             matched = true;
                             autoMatched++;
                         }
                     } else if (p1LooksLikeMark) {
                         // Format: Name-Mark (e.g. Imran Hossain-78) -> auto-lookup Student ID!
                         name = p0;
                         marks = p1;
                         const byName = this.lookupByName(name);
                         if (byName) {
                             studentNo = byName.student_no;
                             name = byName.name;
                             matched = true;
                             autoMatched++;
                         } else {
                             missingIds++;
                         }
                     } else if (/^[A-Za-z0-9]+$/.test(p1)) {
                         // Format: Name-ID (e.g. Ayaan Karim-2600001)
                         name = p0;
                         studentNo = p1;
                         const byId = this.lookupById(studentNo);
                         if (byId) {
                             matched = true;
                             autoMatched++;
                         }
                     } else {
                         bad.push('Line ' + (idx + 1));
                         return;
                     }
                 } else {
                     bad.push('Line ' + (idx + 1));
                     return;
                 }
                 rows.push({ uid: Date.now() + idx + Math.random(), name, student_no: studentNo, marks, matched });
             });
             if (rows.length === 0) {
                 this.qError = 'Could not parse any valid rows. Example: Imran Hossain-78 or Ayaan Karim-2600001-85';
                 return;
             }
             this.qRows = rows;
             const notes = [];
             if (bad.length > 0) notes.push(bad.length + ' line(s) skipped (' + bad.join(', ') + ').');
             if (missingIds > 0) notes.push(missingIds + ' student(s) had no matching Student ID — please enter their ID.');
             this.qError = notes.join(' ');
             this.quickStep = 2;
         },
         qAddRow() {
             this.qRows.push({ uid: Date.now() + Math.random(), name: '', student_no: '', marks: '', matched: false });
         },
         qRemoveRow(index) {
             this.qRows.splice(index, 1);
         },
         qDuplicateIds() {
             const counts = {};
             this.qRows.forEach(r => {
                 const k = (r.student_no || '').trim().toLowerCase();
                 if (k) counts[k] = (counts[k] || 0) + 1;
             });
             return Object.keys(counts).filter(k => counts[k] > 1);
         },
         qMissingIds() {
             return this.qRows.filter(r => !(r.student_no || '').trim()).length;
         },
         qMatchedCount() {
             return this.qRows.filter(r => r.matched).length;
         },
         qHasOverMax() {
             const full = parseFloat(this.qFullMarks) || 0;
             return this.qRows.some(r => r.marks !== '' && r.marks !== null && parseFloat(r.marks) > full);
         }
     }"
     @endif
>

<div class="erp-card p-5 flex flex-wrap justify-between items-end gap-3">
    <form action="{{ route($baseRoute) }}" method="GET" class="flex-1 grid sm:grid-cols-4 gap-3 items-end min-w-[260px]">
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Exam</label>
            <select name="exam_id" required class="erp-input">
                <option value="">Select Exam</option>
                @foreach($exams as $ex)<option value="{{ $ex->id }}" @selected($selectedExam?->id === $ex->id)>{{ $ex->name }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Section</label>
            <select name="section_id" id="marks-section-select" required class="erp-input">
                <option value="">Select Section</option>
                @foreach($sections as $s)<option value="{{ $s->id }}" data-class-id="{{ $s->school_class_id }}" @selected($selectedSection?->id === $s->id)>{{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }} ({{ $s->active_students_count ?? 0 }})</option>@endforeach
            </select>
        </div>
        <div>
            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject</label>
            <select name="subject_id" id="marks-subject-select" required class="erp-input">
                <option value="">Select Subject</option>
                @foreach($subjects as $sub)<option value="{{ $sub->id }}" data-class-id="{{ $sub->school_class_id }}" @selected($selectedSubject?->id === $sub->id)>{{ $sub->schoolClass->name }}: {{ $sub->name }}</option>@endforeach
            </select>
        </div>
        <button type="submit" @if(! $isReadOnly) name="popup" value="1" @endif class="erp-btn-primary">{{ $isReadOnly ? 'View Marks' : 'Load Sheet' }}</button>
    </form>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const secEl = document.getElementById('marks-section-select');
            const subEl = document.getElementById('marks-subject-select');
            if (!secEl || !subEl) return;
            const syncSubjects = (autoPick) => {
                const secOpt = secEl.options[secEl.selectedIndex];
                const classId = secOpt ? secOpt.getAttribute('data-class-id') : '';
                let firstMatch = null;
                let hasValidSelection = false;
                Array.from(subEl.options).forEach((opt, i) => {
                    if (i === 0) return;
                    const optClass = opt.getAttribute('data-class-id');
                    const show = !classId || optClass === classId;
                    opt.hidden = !show;
                    if (show && !firstMatch) firstMatch = opt;
                    if (show && opt.value === subEl.value) hasValidSelection = true;
                });
                if (autoPick && classId && !hasValidSelection) {
                    subEl.value = firstMatch ? firstMatch.value : '';
                }
            };
            secEl.addEventListener('change', () => syncSubjects(true));
            syncSubjects(false);
        });
    </script>

    @if(! $isReadOnly)
        <button type="button" @click="openQuickAdd()" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-sm font-semibold hover:bg-emerald-500 shadow-sm transition inline-flex items-center gap-1.5 shrink-0">
            <span>+ Quick Add</span>
        </button>
    @endif
</div>

@if($selectedExam && $selectedSection && $selectedSubject)
    <!-- Export Toolbar -->
    <div class="flex flex-wrap justify-between items-center gap-2">
        <div class="text-xs text-gray-500">
            Showing <strong class="text-gray-800">{{ $selectedSection->name === 'None' ? $selectedSection->schoolClass->name : $selectedSection->schoolClass->name.' – '.$selectedSection->name }}</strong>
            · <strong class="text-gray-800">{{ $selectedSubject->name }}</strong>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route($marksExportRoute, ['exam_id' => $selectedExam->id, 'section_id' => $selectedSection->id, 'subject_id' => $selectedSubject->id]) }}"
               class="erp-btn-secondary text-xs">
                Export Subject Marks (.xlsx)
            </a>
            <a href="{{ route($resultsExportRoute, ['exam' => $selectedExam->id, 'section_id' => $selectedSection->id]) }}"
               class="erp-btn-secondary text-xs">
                Export Class Result Sheet (.xlsx)
            </a>
        </div>
    </div>

    @if($isReadOnly)
        <div class="erp-table-wrap">
            <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                <div class="text-sm font-bold text-gray-900">{{ $selectedExam->name }} · {{ $selectedSubject->name }} (Full: {{ $selectedSubject->full_marks }})</div>
                <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View · Entered by Teachers / Admin</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                        <tr>
                            <th class="px-4 py-2.5 text-center w-20">Serial No</th>
                            <th class="px-4 py-2.5 text-left">Student</th>
                            <th class="px-4 py-2.5 text-left">Student ID</th>
                            <th class="px-4 py-2.5 text-right w-24">Marks</th>
                            <th class="px-4 py-2.5 text-center w-28">Status</th>
                            <th class="px-4 py-2.5 text-left">Entered By</th>
                            <th class="px-4 py-2.5 text-right w-28">Result</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($students as $st)
                            @php
                                $m = $existingMarks->get($st->id);
                            @endphp
                            <tr class="hover:bg-gray-50/60">
                                <td class="px-4 py-2.5 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2.5 font-medium text-gray-900">{{ $st->user->name }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs text-gray-600">{{ $st->student_no }}</td>
                                <td class="px-4 py-2.5 text-right font-bold tabular-nums text-gray-900">
                                    {{ $m ? $m->marks_obtained : '—' }}
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    @if($m)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ match($m->status){
                                            'approved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                            'submitted' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
                                            'returned' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                            default => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200'
                                        } }}">{{ ucfirst($m->status) }}</span>
                                    @else
                                        <span class="text-xs text-gray-400">Pending</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-xs text-gray-500">{{ $m?->enteredBy?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <a href="{{ route('results.card', [$selectedExam, $st]) }}" class="text-xs font-semibold text-amber-600 hover:underline">Result Card</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-400">No active students in this section.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        @php
            $secLabel = $selectedSection->name === 'None'
                ? $selectedSection->schoolClass->name
                : $selectedSection->schoolClass->name.' – '.$selectedSection->name;
        @endphp
        <div x-data="{ marksModalOpen: @js($openPopup) }" class="space-y-4">
            <!-- Saved / Inline Overview Table -->
            <div class="erp-table-wrap">
                <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                    <div class="text-sm font-bold text-gray-900">{{ $selectedExam->name }} · {{ $selectedSubject->name }} (Full: {{ $selectedSubject->full_marks }})</div>
                    <button type="button" @click="marksModalOpen = true" class="erp-btn-primary text-xs">
                        Enter / Edit Marks
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="px-4 py-2.5 text-center w-20">Serial No</th>
                                <th class="px-4 py-2.5 text-left">Student</th>
                                <th class="px-4 py-2.5 text-left">Student ID</th>
                                <th class="px-4 py-2.5 text-right w-28">Marks</th>
                                <th class="px-4 py-2.5 text-center w-28">Status</th>
                                <th class="px-4 py-2.5 text-right w-28">Result</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($students as $st)
                                @php
                                    $m = $existingMarks->get($st->id);
                                @endphp
                                <tr class="hover:bg-gray-50/60">
                                    <td class="px-4 py-2.5 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-2.5 font-medium text-gray-900">{{ $st->user->name }}</td>
                                    <td class="px-4 py-2.5 font-mono text-xs text-gray-600">{{ $st->student_no }}</td>
                                    <td class="px-4 py-2.5 text-right font-bold tabular-nums text-gray-900">{{ $m ? $m->marks_obtained : '—' }}</td>
                                    <td class="px-4 py-2.5 text-center">
                                        @if($m)
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ match($m->status){
                                                'approved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                                'submitted' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
                                                'returned' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                                default => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200'
                                            } }}">{{ ucfirst($m->status) }}</span>
                                        @else
                                            <span class="text-xs text-gray-400">New</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <a href="{{ route('results.card', [$selectedExam, $st]) }}" class="text-xs font-semibold text-amber-600 hover:underline">Result Card</a>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No active students in this section.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Student-wise Marks Entry Popup Modal -->
            <div x-show="marksModalOpen" @if(! $openPopup) x-cloak @endif class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="marksModalOpen = false">
                <div @click.outside="marksModalOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-3xl max-h-[88vh] flex flex-col overflow-hidden">
                    <form action="{{ route($storeRoute) }}" method="POST" class="flex flex-col max-h-[88vh]">
                        @csrf
                        <input type="hidden" name="exam_id" value="{{ $selectedExam->id }}">
                        <input type="hidden" name="section_id" value="{{ $selectedSection->id }}">
                        <input type="hidden" name="subject_id" value="{{ $selectedSubject->id }}">

                        <!-- Popup Header -->
                        <div class="px-6 py-4 border-b border-gray-100 flex items-start justify-between gap-4 bg-gray-50/80 shrink-0">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">{{ $selectedExam->name }} · {{ $secLabel }}</div>
                                <h2 class="text-base font-bold text-gray-900 mt-0.5">
                                    {{ $selectedSubject->name }}
                                    <span class="font-normal text-gray-500 text-xs ml-1">(Full: {{ $selectedSubject->full_marks }} · Pass: {{ $selectedSubject->pass_marks }})</span>
                                </h2>
                            </div>
                            <button type="button" @click="marksModalOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
                        </div>

                        <!-- Scrollable Student List -->
                        <div class="overflow-y-auto flex-1">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-100 sticky top-0 z-10">
                                    <tr>
                                        <th class="px-4 py-2.5 text-center w-20">Serial No</th>
                                        <th class="px-4 py-2.5 text-left">Student Name</th>
                                        <th class="px-4 py-2.5 text-left w-32">Student ID</th>
                                        <th class="px-4 py-2.5 text-left w-40">{{ $selectedSubject->name }} Marks</th>
                                        <th class="px-4 py-2.5 text-center w-24">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($students as $st)
                                        @php
                                            $m = $existingMarks->get($st->id);
                                        @endphp
                                        <tr class="hover:bg-amber-50/30">
                                            <td class="px-4 py-2.5 text-center font-bold text-gray-600 tabular-nums">{{ $loop->iteration }}</td>
                                            <td class="px-4 py-2.5 font-medium text-gray-900">{{ $st->user->name }}</td>
                                            <td class="px-4 py-2.5 font-mono text-xs text-gray-600">{{ $st->student_no }}</td>
                                            <td class="px-4 py-2.5">
                                                <input type="number"
                                                       step="0.01"
                                                       min="0"
                                                       max="{{ $selectedSubject->full_marks }}"
                                                       name="marks[{{ $st->id }}]"
                                                       value="{{ $m?->marks_obtained }}"
                                                       placeholder=""
                                                       @disabled($isTeacher && $m?->status === 'approved')
                                                       class="w-32 rounded-lg border border-gray-300 px-2.5 py-1.5 text-sm font-semibold tabular-nums disabled:bg-gray-100 focus:border-amber-500 focus:ring-2 focus:ring-amber-500/20 outline-none">
                                            </td>
                                            <td class="px-4 py-2.5 text-center">
                                                @if($m)
                                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold {{ match($m->status){
                                                        'approved' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                                        'submitted' => 'bg-amber-50 text-amber-800 ring-1 ring-amber-200',
                                                        'returned' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                                        default => 'bg-gray-100 text-gray-600 ring-1 ring-gray-200'
                                                    } }}">{{ ucfirst($m->status) }}</span>
                                                @else
                                                    <span class="text-xs text-gray-400">New</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="px-4 py-10 text-center text-gray-400">No active students in this section.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Popup Footer -->
                        <div class="px-6 py-3.5 border-t border-gray-100 bg-gray-50/80 flex flex-wrap justify-between items-center gap-3 shrink-0">
                            <span class="text-xs text-gray-500">Total students: <strong class="text-gray-800">{{ $students->count() }}</strong></span>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" @click="marksModalOpen = false" class="erp-btn-secondary text-xs">Close</button>
                                @if($students->isNotEmpty())
                                    <button type="submit" name="submit_action" value="draft" class="erp-btn-secondary text-xs">Save Draft</button>
                                    <button type="submit" name="submit_action" value="submitted" class="rounded-lg bg-amber-500 px-3.5 py-2 text-white text-xs font-semibold hover:bg-amber-400 shadow-sm">Submit for Approval</button>
                                    @if(!$isTeacher)
                                        <button type="submit" name="submit_action" value="approved" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">Save &amp; Approve</button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endif

@if(! $isReadOnly)
    <!-- 2-Step Quick Add Marks Popup Modal -->
    <div x-show="quickOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="closeQuickAdd()">
        <div @click.outside="closeQuickAdd()" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
            <!-- Header -->
            <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70 shrink-0">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600" x-text="quickStep === 1 ? 'Step 1 of 2 · Class, Subject & Raw Data' : 'Step 2 of 2 · Review, Edit & Save'"></div>
                    <h2 class="text-base font-bold text-gray-900">Quick Add Marks (Bulk Import)</h2>
                </div>
                <button type="button" @click="closeQuickAdd()" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
            </div>

            <!-- STEP 1: Raw Input -->
            <div x-show="quickStep === 1" class="p-6 space-y-4 overflow-y-auto flex-1">
                <div x-show="qError" x-cloak class="rounded-lg bg-rose-50 ring-1 ring-rose-200 px-3.5 py-2 text-xs font-medium text-rose-700" x-text="qError"></div>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Exam *</label>
                        <select x-model="qExamId" class="erp-input">
                            <option value="">Select Exam</option>
                            @foreach($exams as $ex)
                                <option value="{{ $ex->id }}">{{ $ex->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject *</label>
                        <select x-model="qSubjectChoice" @change="onSubjectChange()" class="erp-input">
                            <option value="">Select Subject</option>
                            <template x-for="sub in filteredSubjects()" :key="sub.name">
                                <option :value="sub.name" x-text="sub.name"></option>
                            </template>
                            <option value="__custom__">Edit (Custom)</option>
                        </select>
                        <input x-show="qSubjectChoice === '__custom__'" x-cloak type="text" x-model="qCustomSubject" placeholder="Type subject name (e.g. Physics)" class="erp-input mt-2">
                    </div>
                </div>

                <div class="grid sm:grid-cols-4 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class *</label>
                        <select x-model="qClassChoice" @change="onClassChange()" class="erp-input">
                            <option value="">Select Class</option>
                            <template x-for="cls in classOptions" :key="cls">
                                <option :value="cls" x-text="cls"></option>
                            </template>
                            <option value="__custom__">Edit (Custom)</option>
                        </select>
                        <input x-show="qClassChoice === '__custom__'" x-cloak type="text" x-model="qCustomClass" placeholder="e.g. 9 (auto becomes Class 9)" class="erp-input mt-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Section *</label>
                        <select x-model="qSectionChoice" class="erp-input">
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
                    <div x-show="qSectionChoice === '__custom__'" x-cloak>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Custom</label>
                        <input type="text" x-model="qCustomSection" placeholder="Rose" class="erp-input">
                    </div>
                </div>

                <div class="grid sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Full Marks *</label>
                        <input type="number" step="0.01" min="1" x-model="qFullMarks" class="erp-input">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Pass Marks *</label>
                        <input type="number" step="0.01" min="0" x-model="qPassMarks" class="erp-input">
                    </div>
                    <div x-show="qPreviewLabel()" class="rounded-lg bg-amber-50/70 ring-1 ring-amber-200 px-3 py-2 text-xs text-gray-700 truncate">
                        Target: <strong class="text-amber-800" x-text="qPreviewLabel()"></strong>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Paste Raw Data (One student per line) *</label>
                    <textarea x-model="qRaw" rows="7" class="erp-input font-mono text-xs leading-relaxed" placeholder="Imran Hossain-78&#10;Sadman Sakib-85&#10;Ayaan Karim-2600001-92&#10;2600006-68"></textarea>
                    <p class="text-[11px] text-gray-500 mt-1">
                        Supported: <code>Name-Mark</code> (auto-fills Student ID!), <code>Name-ID-Mark</code>, <code>ID-Mark</code>, <code>Name, Mark</code>, Excel tab-copy, or <code>Name-ID</code>. Blank lines are ignored.
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                    <button type="button" @click="closeQuickAdd()" class="erp-btn-secondary text-xs">Cancel</button>
                    <button type="button" @click="qParse()" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
                        Parse &amp; Check →
                    </button>
                </div>
            </div>

            <!-- STEP 2: Verify, Edit & Save -->
            <form x-show="quickStep === 2" x-cloak action="{{ route($quickImportRoute) }}" method="POST" class="flex flex-col max-h-[80vh] overflow-hidden">
                @csrf
                <input type="hidden" name="exam_id" :value="qExamId">
                <input type="hidden" name="class_name" :value="qFormattedClass()">
                <input type="hidden" name="section_name" :value="qResolvedSection()">
                <input type="hidden" name="subject_name" :value="qResolvedSubject()">
                <input type="hidden" name="full_marks" :value="qFullMarks">
                <input type="hidden" name="pass_marks" :value="qPassMarks">

                <div class="px-6 py-3 bg-amber-50/70 border-b border-amber-200/70 flex flex-wrap justify-between items-center gap-2 text-xs shrink-0">
                    <div>
                        <strong class="text-gray-900" x-text="qPreviewLabel()"></strong>
                        · <strong class="text-amber-800" x-text="qResolvedSubject()"></strong>
                        <span class="text-gray-500">(Full: <span x-text="qFullMarks"></span> · Pass: <span x-text="qPassMarks"></span>)</span>
                        <span class="ml-2 px-2 py-0.5 rounded-md font-semibold"
                              :class="qMissingIds() === 0 ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'"
                              x-text="'IDs matched: ' + qMatchedCount() + '/' + qRows.length"></span>
                    </div>
                    <button type="button" @click="qAddRow()" class="font-semibold text-emerald-700 hover:underline">+ Add Row</button>
                </div>

                <div x-show="qError" x-cloak class="mx-6 mt-3 rounded-lg bg-amber-50 ring-1 ring-amber-200 px-3.5 py-2 text-xs text-amber-800" x-text="qError"></div>
                <div x-show="qDuplicateIds().length > 0" x-cloak class="mx-6 mt-3 rounded-lg bg-rose-50 ring-1 ring-rose-200 px-3.5 py-2 text-xs font-medium text-rose-700">
                    Duplicate Student ID detected: <span x-text="qDuplicateIds().join(', ')"></span>. Please fix before saving.
                </div>
                <div x-show="qHasOverMax()" x-cloak class="mx-6 mt-3 rounded-lg bg-rose-50 ring-1 ring-rose-200 px-3.5 py-2 text-xs font-medium text-rose-700">
                    One or more marks exceed Full Marks (<span x-text="qFullMarks"></span>).
                </div>

                <div class="overflow-y-auto flex-1 px-6 py-3">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-100 sticky top-0">
                            <tr>
                                <th class="px-2 py-2 text-center w-10">#</th>
                                <th class="px-2 py-2 text-left">Student Name</th>
                                <th class="px-2 py-2 text-left w-36">Student ID *</th>
                                <th class="px-2 py-2 text-left w-28">Marks</th>
                                <th class="px-2 py-2 text-center w-12"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <template x-for="(row, index) in qRows" :key="row.uid">
                                <tr :class="qDuplicateIds().includes((row.student_no || '').trim().toLowerCase()) || !(row.student_no || '').trim() || (row.marks !== '' && parseFloat(row.marks) > parseFloat(qFullMarks)) ? 'bg-rose-50/60' : ''">
                                    <td class="px-2 py-2 text-center text-xs font-bold text-gray-500" x-text="index + 1"></td>
                                    <td class="px-2 py-2">
                                        <input type="text" :name="'rows[' + index + '][name]'" x-model="row.name" @input="onRowNameInput(row)" placeholder="Name (required for new ID)" class="erp-input text-xs py-1.5">
                                    </td>
                                    <td class="px-2 py-2">
                                        <input type="text" :name="'rows[' + index + '][student_no]'" x-model="row.student_no" @input="onRowIdInput(row)" required placeholder="Auto / enter ID" class="erp-input font-mono text-xs py-1.5" :class="row.matched ? 'border-emerald-300 bg-emerald-50/30' : ''">
                                    </td>
                                    <td class="px-2 py-2">
                                        <input type="number" step="0.01" min="0" :max="qFullMarks" :name="'rows[' + index + '][marks]'" x-model="row.marks" placeholder="0" class="erp-input text-xs font-semibold py-1.5">
                                    </td>
                                    <td class="px-2 py-2 text-center">
                                        <button type="button" @click="qRemoveRow(index)" class="text-rose-500 hover:text-rose-700 font-bold text-base leading-none" title="Remove row">×</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-3.5 border-t border-gray-100 bg-gray-50/80 flex flex-wrap justify-between items-center gap-3 shrink-0">
                    <button type="button" @click="quickStep = 1; qError = ''" class="erp-btn-secondary text-xs">← Back</button>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs text-gray-500 mr-1">Rows: <strong class="text-gray-800" x-text="qRows.length"></strong></span>
                        <button type="submit" name="submit_action" value="draft" :disabled="qDuplicateIds().length > 0 || qMissingIds() > 0 || qHasOverMax() || qRows.length === 0" class="erp-btn-secondary text-xs disabled:opacity-50">Save Draft</button>
                        <button type="submit" name="submit_action" value="submitted" :disabled="qDuplicateIds().length > 0 || qMissingIds() > 0 || qHasOverMax() || qRows.length === 0" class="rounded-lg bg-amber-500 px-3.5 py-2 text-white text-xs font-semibold hover:bg-amber-400 shadow-sm disabled:opacity-50">Submit for Approval</button>
                        @if(! $isTeacher)
                            <button type="submit" name="submit_action" value="approved" :disabled="qDuplicateIds().length > 0 || qMissingIds() > 0 || qHasOverMax() || qRows.length === 0" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm disabled:opacity-50">Save &amp; Approve</button>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
@endif
</div>
@endsection
