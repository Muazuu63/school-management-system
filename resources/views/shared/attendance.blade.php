@extends('layouts.app')
@section('title', 'Attendance')
@section('page_title', $isReadOnly ? 'Attendance Report (Read-Only)' : 'Class Attendance Register')

@section('content')
@php
    $baseRoute = $isTeacher ? 'teacher.attendance' : 'admin.attendance';
    $storeRoute = $isTeacher ? 'teacher.attendance.store' : 'admin.attendance.store';
@endphp

<div class="space-y-5"
     @if($isTeacher)
     x-data="{
         importOpen: @js(request()->boolean('import')),
         importStep: 1,
         classInput: '',
         sectionChoice: 'A',
         customSection: '',
         rawText: '',
         parsed: [],
         parseError: '',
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
         openImport() {
             this.parseError = '';
             this.importStep = 1;
             this.importOpen = true;
         },
         closeImport() {
             this.importOpen = false;
             this.parseError = '';
         },
         parseRaw() {
             this.parseError = '';
             if (!this.formattedClass()) {
                 this.parseError = 'Please enter a Class (e.g. 7 or Class 7).';
                 return;
             }
             if (this.sectionChoice === '__custom__' && !this.resolvedSection()) {
                 this.parseError = 'Please enter a custom Section name or choose None / A / B / C.';
                 return;
             }
             const lines = this.rawText.split(/\r?\n/).map(l => l.trim()).filter(l => l.length > 0);
             if (lines.length === 0) {
                 this.parseError = 'Please paste at least one student line (e.g. Ayaan Karim-2600001).';
                 return;
             }
             const rows = [];
             const bad = [];
             lines.forEach((line, idx) => {
                 let name = '';
                 let studentNo = '';
                 const match = line.match(/^(.*?)[\s]*[-–—,|:\t]+[\s]*([A-Za-z0-9]+)$/);
                 if (match) {
                     name = match[1].trim();
                     studentNo = match[2].trim();
                 } else {
                     bad.push(`Line ${idx + 1}: &quot;${line}&quot;`);
                 }
                 if (name && studentNo) {
                     rows.push({ uid: Date.now() + idx + Math.random(), name, student_no: studentNo });
                 } else if (match) {
                     bad.push(`Line ${idx + 1}: &quot;${line}&quot;`);
                 }
             });
             if (rows.length === 0) {
                 this.parseError = 'Could not parse any valid Name-ID lines. Format example: Ayaan Karim-2600001';
                 return;
             }
             this.parsed = rows;
             if (bad.length > 0) {
                 this.parseError = bad.length + ' line(s) were skipped. Please review below or go back to fix.';
             }
             this.importStep = 2;
         },
         addRow() {
             this.parsed.push({ uid: Date.now() + Math.random(), name: '', student_no: '' });
         },
         removeRow(index) {
             this.parsed.splice(index, 1);
         },
         duplicateIds() {
             const counts = {};
             this.parsed.forEach(r => {
                 const k = (r.student_no || '').trim().toLowerCase();
                 if (k) counts[k] = (counts[k] || 0) + 1;
             });
             return Object.keys(counts).filter(k => counts[k] > 1);
         }
     }"
     @endif
>

    <div class="erp-card p-5 flex flex-wrap justify-between items-end gap-3">
        <form action="{{ route($baseRoute) }}" method="GET" class="flex flex-wrap gap-3 items-end"
              x-data="{
                  secId: @js((string) ($selectedSection?->id ?? '')),
                  subId: @js((string) ($selectedSubjectId ?? '')),
                  sectionClassMap: @js($sections->pluck('school_class_id', 'id')),
                  allSubjects: @js($subjects->map(fn ($s) => ['id' => (string) $s->id, 'class_id' => (int) $s->school_class_id, 'name' => $s->name])->values()),
                  filteredSubjects() {
                      const clsId = this.sectionClassMap[this.secId];
                      if (!clsId) return [];
                      return this.allSubjects.filter(s => s.class_id === Number(clsId));
                  },
                  onSectionChange() {
                      const allowed = this.filteredSubjects().map(s => s.id);
                      if (!allowed.includes(this.subId)) {
                          this.subId = '';
                      }
                  }
              }">
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section</label>
                <select name="section_id" x-model="secId" @change="onSectionChange()" required class="erp-input min-w-[160px]">
                    <option value="">Select section</option>
                    @foreach($sections as $sec)
                        <option value="{{ $sec->id }}" @selected($selectedSection?->id === $sec->id)>{{ $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Date</label>
                <input type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" class="erp-input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Time</label>
                <input type="time" name="time" value="{{ $time }}" class="erp-input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject</label>
                <select name="subject_id" x-model="subId" class="erp-input min-w-[165px]">
                    <option value="">All / General</option>
                    <template x-for="sub in filteredSubjects()" :key="sub.id">
                        <option :value="sub.id" :selected="sub.id === subId" x-text="sub.name"></option>
                    </template>
                </select>
            </div>
            <button type="submit" @if(! $isReadOnly) name="mode" value="take" @endif class="erp-btn-primary">{{ $isReadOnly ? 'View Attendance' : 'Take Attendance' }}</button>
        </form>

        @if($isTeacher)
            <button type="button" @click="openImport()" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-sm font-semibold hover:bg-emerald-500 shadow-sm transition inline-flex items-center gap-1.5">
                <span>+ Create Class &amp; Import Students</span>
            </button>
        @endif
    </div>

    @if($selectedSection)
        @php
            $counts = ['present' => 0, 'absent' => 0, 'late' => 0, 'leave' => 0, 'unmarked' => 0];
            $initialStatuses = [];
            $hasMarkedRecords = false;

            foreach ($students as $st) {
                $status = $existing[$st->id] ?? null;
                if ($status && isset($counts[$status])) {
                    $counts[$status]++;
                    $initialStatuses[$st->id] = $status;
                    $hasMarkedRecords = true;
                } else {
                    $counts['unmarked']++;
                    $initialStatuses[$st->id] = 'present';
                }
            }
        @endphp

        <div class="space-y-4"
             x-data="{
                 editing: @js($startEditing && $students->isNotEmpty()),
                 showEditFields: false,
                 editSectionId: @js((string) $selectedSection->id),
                 editDate: @js($date),
                 editTime: @js($time),
                 editSubjectId: @js((string) ($selectedSubjectId ?? '')),
                 origDate: @js($date),
                 origTime: @js($time),
                 origSubjectId: @js((string) ($selectedSubjectId ?? '')),
                 origSectionId: @js((string) $selectedSection->id),
                 baseUrl: @js(route($baseRoute)),
                 hasMarkedRecords: @js($hasMarkedRecords),
                 statuses: @js($initialStatuses),
                 original: @js($initialStatuses),
                 copyableSessions: @js($copyableSessions),
                 copySourceTime: @js(! empty($copyableSessions) ? end($copyableSessions)['time'] : ''),
                 copiedNotice: '',
                 bulk: '',
                 init() {
                     if (this.editing) {
                         this.syncBulk();
                     }
                 },
                 startEdit(withMeta = true) {
                     this.statuses = { ...this.original };
                     this.editSectionId = this.origSectionId;
                     this.editDate = this.origDate;
                     this.editTime = this.origTime;
                     this.editSubjectId = this.origSubjectId;
                     this.copiedNotice = '';
                     this.syncBulk();
                     this.showEditFields = withMeta;
                     this.editing = true;
                 },
                 cancelEdit() {
                     this.statuses = { ...this.original };
                     this.editSectionId = this.origSectionId;
                     this.editDate = this.origDate;
                     this.editTime = this.origTime;
                     this.editSubjectId = this.origSubjectId;
                     this.copiedNotice = '';
                     this.showEditFields = false;
                     this.editing = false;
                 },
                 switchEditSection() {
                     if (this.editSectionId && this.editSectionId !== this.origSectionId) {
                         const params = new URLSearchParams({
                             section_id: this.editSectionId,
                             date: this.editDate || this.origDate,
                             time: this.editTime || this.origTime,
                             mode: 'take',
                         });
                         window.location.href = this.baseUrl + '?' + params.toString();
                     }
                 },
                 isSessionMoved() {
                     return this.hasMarkedRecords && (this.editDate !== this.origDate || this.editTime !== this.origTime);
                 },
                 copyFromSession(targetTime = null) {
                     const t = targetTime || this.copySourceTime;
                     const session = this.copyableSessions.find(s => s.time === t);
                     if (!session) return;
                     let copied = 0;
                     Object.keys(this.statuses).forEach(id => {
                         if (session.statuses[id]) {
                             this.statuses[id] = session.statuses[id];
                             copied++;
                         }
                     });
                     this.syncBulk();
                     this.copiedNotice = 'Copied ' + copied + ' student(s) from ' + session.full_label + '!';
                 },
                 setAll(val) {
                     this.bulk = val;
                     this.copiedNotice = '';
                     Object.keys(this.statuses).forEach(id => this.statuses[id] = val);
                 },
                 syncBulk() {
                     const vals = Object.values(this.statuses);
                     if (vals.length === 0) { this.bulk = ''; return; }
                     if (vals.every(v => v === 'present')) { this.bulk = 'present'; }
                     else if (vals.every(v => v === 'absent')) { this.bulk = 'absent'; }
                     else { this.bulk = ''; }
                 },
                 countOf(type) {
                     return Object.values(this.statuses).filter(v => v === type).length;
                 }
             }">

            @if(! empty($savedSessions))
                <div x-show="!editing" @if($startEditing && $students->isNotEmpty()) x-cloak @endif class="erp-card px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-gray-500 uppercase">Saved Times ({{ $date }}):</span>
                        @foreach($savedSessions as $sess)
                            @php
                                $isCurrentTime = $sess['time'] === $time;
                            @endphp
                            <a href="{{ route($baseRoute, array_filter(['section_id' => $selectedSection->id, 'date' => $date, 'time' => $sess['time'], 'subject_id' => $sess['subject_id']])) }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg font-semibold transition {{ $isCurrentTime ? 'bg-amber-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-amber-100 hover:text-amber-800' }}">
                                <span>{{ $sess['full_label'] }}</span>
                                <span class="text-[11px] {{ $isCurrentTime ? 'text-amber-100' : 'text-gray-500' }}">
                                    (P:{{ $sess['present'] }} A:{{ $sess['absent'] }})
                                </span>
                            </a>
                        @endforeach
                    </div>
                    @if(! $isReadOnly && ! empty($copyableSessions))
                        <span class="text-[11px] text-emerald-700 font-medium">
                            নতুন টাইমে এডিট করলে আগের হাজিরা কপি করতে পারবেন।
                        </span>
                    @endif
                </div>
            @endif

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
                <div class="erp-stat py-3"><div class="text-xs text-gray-500">Present</div><div class="text-2xl font-bold text-emerald-700 tabular-nums">{{ $counts['present'] }}</div></div>
                <div class="erp-stat py-3"><div class="text-xs text-gray-500">Absent</div><div class="text-2xl font-bold text-rose-600 tabular-nums">{{ $counts['absent'] }}</div></div>
                <div class="erp-stat py-3"><div class="text-xs text-gray-500">Late</div><div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $counts['late'] }}</div></div>
                <div class="erp-stat py-3"><div class="text-xs text-gray-500">Leave</div><div class="text-2xl font-bold text-gray-700 tabular-nums">{{ $counts['leave'] }}</div></div>
                <div class="erp-stat py-3"><div class="text-xs text-gray-500">Not Marked</div><div class="text-2xl font-bold text-gray-400 tabular-nums">{{ $counts['unmarked'] }}</div></div>
            </div>

            <!-- VIEW MODE -->
            <div x-show="!editing" @if($startEditing && $students->isNotEmpty()) x-cloak @endif class="erp-table-wrap">
                <div class="px-5 py-3.5 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3">
                    <div class="font-bold text-gray-900 text-sm">
                        {{ $selectedSection->name === 'None' ? $selectedSection->schoolClass->name : $selectedSection->schoolClass->name.' – '.$selectedSection->name }} · {{ $date }}
                        @if($time)
                            <span class="text-amber-600 font-semibold">· {{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('h:i A') }}</span>
                        @endif
                        @if($selectedSubject)
                            <span class="px-2 py-0.5 ml-1 rounded-md bg-amber-50 text-amber-800 ring-1 ring-amber-200 text-xs font-semibold">{{ $selectedSubject->name }}</span>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @php
                            $attExportRoute = $isTeacher ? 'teacher.exports.attendance' : 'admin.exports.attendance';
                        @endphp
                        <a href="{{ route($attExportRoute, ['section_id' => $selectedSection->id]) }}" class="erp-btn-secondary text-xs">
                            Export Total Excel (.xlsx)
                        </a>
                        @if($isReadOnly)
                            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View · Marked by Teachers / Admin</span>
                        @elseif($students->isNotEmpty())
                            <button type="button" @click="startEdit({{ $hasMarkedRecords ? 'true' : 'false' }})" class="erp-btn-primary text-xs">
                                {{ $hasMarkedRecords ? 'Edit Attendance' : 'Take Attendance' }}
                            </button>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="text-center px-4 py-2.5 w-24">Serial No</th>
                                <th class="text-left px-4 py-2.5">Student</th>
                                <th class="text-left px-4 py-2.5">Student ID</th>
                                <th class="text-center px-4 py-2.5">Status</th>
                                <th class="text-left px-4 py-2.5">Marked By</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($students as $st)
                                @php
                                    $rec = $records->get($st->id);
                                @endphp
                                <tr class="hover:bg-gray-50/60">
                                    <td class="px-4 py-3 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $st->user->name }}</td>
                                    <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-600">{{ $st->student_no }}</td>
                                    <td class="px-4 py-3 text-center">
                                        @if($rec)
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold {{ match($rec->status){
                                                'present' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                                                'absent' => 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                                                'late' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                                                default => 'bg-gray-100 text-gray-700 ring-1 ring-gray-200',
                                            } }}">{{ ucfirst($rec->status) }}</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-md text-xs font-medium bg-gray-50 text-gray-400 ring-1 ring-gray-200">Not marked</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-gray-500">
                                        {{ $rec?->marker?->name ?? '—' }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No active students in this section.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Editable panel for Admin and Teacher -->
            @if(! $isReadOnly)
                @php
                    $classSubjects = $subjects->where('school_class_id', $selectedSection->school_class_id)->values();
                @endphp
                <div x-show="editing" @if(! ($startEditing && $students->isNotEmpty())) x-cloak @endif class="erp-table-wrap">
                    <form action="{{ route($storeRoute) }}" method="POST">
                        @csrf
                        @if($hasMarkedRecords)
                            <input type="hidden" name="original_section_id" value="{{ $selectedSection->id }}">
                            <input type="hidden" name="original_date" value="{{ $date }}">
                            <input type="hidden" name="original_time" value="{{ $time }}">
                        @endif

                        <div class="px-5 py-3.5 border-b border-gray-100 space-y-3">
                            <div class="flex flex-wrap justify-between items-center gap-3">
                                <div class="flex flex-wrap items-center gap-2 font-bold text-gray-900 text-sm">
                                    <span x-show="showEditFields" x-cloak class="px-2.5 py-0.5 rounded-md bg-amber-100 text-amber-800 text-xs font-bold uppercase tracking-wide">Editing</span>
                                    <span>
                                        {{ $selectedSection->name === 'None' ? $selectedSection->schoolClass->name : $selectedSection->schoolClass->name.' – '.$selectedSection->name }}
                                    </span>
                                    <span x-show="!showEditFields" class="inline-flex flex-wrap items-center gap-1.5">
                                        <span class="text-gray-400">·</span>
                                        <span>{{ $date }}</span>
                                        @if($time)
                                            <span class="text-amber-600 font-semibold">· {{ \Carbon\Carbon::createFromFormat('H:i', $time)->format('h:i A') }}</span>
                                        @endif
                                        @if($selectedSubject)
                                            <span class="px-2 py-0.5 ml-0.5 rounded-md bg-amber-50 text-amber-800 ring-1 ring-amber-200 text-xs font-semibold">{{ $selectedSubject->name }}</span>
                                        @endif
                                    </span>
                                    <span x-show="showEditFields && isSessionMoved()" x-cloak class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 ring-1 ring-sky-200 text-[11px] font-semibold">
                                        Save করলে নতুন Date / Time-এ আপডেট (move) হয়ে যাবে
                                    </span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="cancelEdit()" class="erp-btn-secondary text-xs">Cancel</button>
                                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm transition">Save Attendance</button>
                                </div>
                            </div>

                            <div x-show="showEditFields" x-cloak class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 rounded-xl bg-amber-50/50 ring-1 ring-amber-200/70 p-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Class &amp; Section</label>
                                    <select name="section_id" x-model="editSectionId" @change="switchEditSection()" class="erp-input py-1.5 text-xs bg-white">
                                        @foreach($sections as $sec)
                                            <option value="{{ $sec->id }}" @selected($selectedSection->id === $sec->id)>{{ $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Date</label>
                                    <input type="date" name="date" x-model="editDate" max="{{ today()->toDateString() }}" required class="erp-input py-1.5 text-xs bg-white">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Time</label>
                                    <input type="time" name="time" x-model="editTime" required class="erp-input py-1.5 text-xs bg-white">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-gray-600 uppercase mb-1">Subject</label>
                                    <select name="subject_id" x-model="editSubjectId" class="erp-input py-1.5 text-xs bg-white">
                                        <option value="">All / General</option>
                                        @foreach($classSubjects as $sub)
                                            <option value="{{ $sub->id }}" @selected($selectedSubjectId === $sub->id)>{{ $sub->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                                    <tr>
                                        <th class="text-center px-4 py-2.5 w-24">Serial No</th>
                                        <th class="text-left px-4 py-2.5">Student</th>
                                        <th class="text-left px-4 py-2.5">Student ID</th>
                                        <th class="text-left px-4 py-2.5">Status</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @if($students->isNotEmpty())
                                        <tr class="bg-amber-50/60 border-b border-amber-200/70">
                                            <td class="px-4 py-2.5 text-center text-xs font-bold text-amber-700">ALL</td>
                                            <td class="px-4 py-2.5 text-xs font-semibold text-gray-600" colspan="2">
                                                Quick Mark All
                                                <span class="ml-2 font-normal text-gray-500 hidden sm:inline">
                                                    (P: <strong class="text-emerald-700" x-text="countOf('present')"></strong> ·
                                                     A: <strong class="text-rose-600" x-text="countOf('absent')"></strong> ·
                                                     L: <strong class="text-amber-600" x-text="countOf('late')"></strong> ·
                                                     Lv: <strong class="text-gray-700" x-text="countOf('leave')"></strong>)
                                                </span>
                                            </td>
                                            <td class="px-4 py-2.5">
                                                <div class="flex flex-wrap items-center justify-between gap-3 text-xs font-bold">
                                                    <div class="flex flex-wrap gap-4">
                                                        <label class="flex items-center gap-1.5 cursor-pointer text-emerald-700">
                                                            <input type="radio" name="_bulk_attendance" value="present" :checked="bulk === 'present'" @change="setAll('present')" class="accent-emerald-600">
                                                            <span>All Present</span>
                                                        </label>
                                                        <label class="flex items-center gap-1.5 cursor-pointer text-rose-600">
                                                            <input type="radio" name="_bulk_attendance" value="absent" :checked="bulk === 'absent'" @change="setAll('absent')" class="accent-rose-600">
                                                            <span>All Absent</span>
                                                        </label>
                                                    </div>

                                                    @if(! empty($copyableSessions))
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            @if(count($copyableSessions) === 1)
                                                                <button type="button"
                                                                        @click="copyFromSession('{{ $copyableSessions[0]['time'] }}')"
                                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-500 shadow-sm transition">
                                                                    <span>Copy from {{ $copyableSessions[0]['full_label'] }}</span>
                                                                </button>
                                                            @else
                                                                <select x-model="copySourceTime" class="rounded-lg border border-amber-300 bg-white px-2 py-1 text-xs font-semibold text-gray-800">
                                                                    @foreach($copyableSessions as $cs)
                                                                        <option value="{{ $cs['time'] }}">{{ $cs['full_label'] }} (P:{{ $cs['present'] }} A:{{ $cs['absent'] }})</option>
                                                                    @endforeach
                                                                </select>
                                                                <button type="button"
                                                                        @click="copyFromSession()"
                                                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-500 shadow-sm transition">
                                                                    Copy Previous
                                                                </button>
                                                            @endif
                                                            <span x-show="copiedNotice" x-cloak class="text-[11px] font-semibold text-emerald-700 bg-emerald-50 ring-1 ring-emerald-200 px-2 py-0.5 rounded-md" x-text="copiedNotice"></span>
                                                        </div>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endif

                                    @foreach($students as $st)
                                        <tr class="hover:bg-gray-50/60">
                                            <td class="px-4 py-3 text-center font-bold text-gray-700 tabular-nums">{{ $loop->iteration }}</td>
                                            <td class="px-4 py-3 font-medium text-gray-900">{{ $st->user->name }}</td>
                                            <td class="px-4 py-3 font-mono text-xs font-semibold text-gray-600">{{ $st->student_no }}</td>
                                            <td class="px-4 py-3">
                                                <div class="flex flex-wrap gap-3 text-xs font-semibold">
                                                    @foreach(['present' => 'Present', 'absent' => 'Absent', 'late' => 'Late', 'leave' => 'Leave'] as $val => $lbl)
                                                        <label class="flex items-center gap-1.5 cursor-pointer">
                                                            <input type="radio"
                                                                   name="status[{{ $st->id }}]"
                                                                   value="{{ $val }}"
                                                                   x-model="statuses[{{ $st->id }}]"
                                                                   @change="syncBulk()"
                                                                   class="{{ match($val){ 'present' => 'accent-emerald-600', 'absent' => 'accent-rose-600', 'late' => 'accent-amber-500', default => 'accent-gray-600' } }}">
                                                            <span class="{{ match($val){ 'present' => 'text-emerald-700', 'absent' => 'text-rose-600', 'late' => 'text-amber-600', default => 'text-gray-600' } }}">{{ $lbl }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    @endif

    <!-- Teacher 2-Step Bulk Class & Student Import Modal -->
    @if($isTeacher)
        <div x-show="importOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="closeImport()">
            <div @click.outside="closeImport()" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <!-- Modal Header -->
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600" x-text="importStep === 1 ? 'Step 1 of 2 · Raw Roster Input' : 'Step 2 of 2 · Review & Edit Before Saving'"></div>
                        <h2 class="text-base font-bold text-gray-900 mt-0.5">
                            <span x-show="importStep === 1">Create Class &amp; Import Students</span>
                            <span x-show="importStep === 2" x-cloak>Confirm Parsed Students</span>
                        </h2>
                    </div>
                    <button type="button" @click="closeImport()" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
                </div>

                <!-- Step 1: Class Name + Raw Student Lines -->
                <div x-show="importStep === 1" class="p-6 space-y-4 overflow-y-auto">
                    <div x-show="parseError" x-cloak class="rounded-lg bg-rose-50 ring-1 ring-rose-200 text-rose-700 px-3.5 py-2.5 text-xs font-medium" x-text="parseError"></div>

                    <div class="grid sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class *</label>
                            <input type="text" x-model="classInput" placeholder="e.g. 7 (or Class 7)" class="erp-input">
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
                        <input type="text" x-model="customSection" placeholder="e.g. Rose, Science, Morning" class="erp-input">
                    </div>

                    <div x-show="previewLabel()" x-cloak class="rounded-lg bg-amber-50/70 ring-1 ring-amber-200 px-3.5 py-2 text-xs text-gray-700">
                        Preview: <strong class="text-amber-800" x-text="previewLabel()"></strong>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Paste Students List (Name-ID per line) *</label>
                        <textarea x-model="rawText" rows="8" class="erp-input font-mono text-xs"
                                  placeholder="Ayaan Karim-2600001&#10;&#10;Nusrat Jahan-2600002&#10;&#10;Tariqul Islam-2600003&#10;&#10;Tanvir Ahmed-2600006"></textarea>
                        <p class="text-[11px] text-gray-500 mt-1.5">
                            Blank lines are ignored automatically. Supports <code>Name-ID</code>, <code>Name, ID</code>, or <code>Name|ID</code>.
                        </p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                        <button type="button" @click="closeImport()" class="erp-btn-secondary text-xs">Cancel</button>
                        <button type="button" @click="parseRaw()" class="erp-btn-primary text-xs">Parse &amp; Preview →</button>
                    </div>
                </div>

                <!-- Step 2: Editable Preview & Final Save -->
                <form x-show="importStep === 2" x-cloak action="{{ route('teacher.classes.bulk-import') }}" method="POST" class="flex flex-col flex-1 min-h-0">
                    @csrf
                    <input type="hidden" name="class_name" :value="formattedClass()">
                    <input type="hidden" name="section_name" :value="resolvedSection()">

                    <div class="p-6 space-y-3 overflow-y-auto flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-amber-50/70 ring-1 ring-amber-200 rounded-lg px-3.5 py-2.5 text-xs">
                            <span>
                                Importing <strong class="text-gray-900" x-text="parsed.length"></strong> student(s) into
                                <strong class="text-amber-800" x-text="previewLabel()"></strong>
                            </span>
                            <button type="button" @click="addRow()" class="font-semibold text-emerald-700 hover:underline">+ Add Row</button>
                        </div>

                        <div x-show="parseError" x-cloak class="rounded-lg bg-amber-50 ring-1 ring-amber-300 text-amber-800 px-3.5 py-2 text-xs" x-text="parseError"></div>

                        <div x-show="duplicateIds().length > 0" x-cloak class="rounded-lg bg-rose-50 ring-1 ring-rose-200 text-rose-700 px-3.5 py-2 text-xs font-medium">
                            Duplicate Student ID(s) found: <span class="font-mono" x-text="duplicateIds().join(', ')"></span> — please fix before saving.
                        </div>

                        <div class="border border-gray-200 rounded-xl overflow-hidden">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50 text-xs uppercase text-gray-500 border-b border-gray-200">
                                    <tr>
                                        <th class="px-3 py-2 text-center w-16">Serial</th>
                                        <th class="px-3 py-2 text-left">Student Name</th>
                                        <th class="px-3 py-2 text-left w-40">Student ID</th>
                                        <th class="px-3 py-2 w-10"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <template x-for="(row, idx) in parsed" :key="row.uid">
                                        <tr>
                                            <td class="px-3 py-2 text-center font-bold text-gray-600 tabular-nums" x-text="idx + 1"></td>
                                            <td class="px-3 py-2">
                                                <input type="text" :name="'students[' + idx + '][name]'" x-model="row.name" required class="erp-input py-1.5 text-xs">
                                            </td>
                                            <td class="px-3 py-2">
                                                <input type="text" :name="'students[' + idx + '][student_no]'" x-model="row.student_no" required class="erp-input py-1.5 text-xs font-mono">
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <button type="button" @click="removeRow(idx)" class="text-rose-500 hover:text-rose-700 font-bold text-sm" title="Remove row">×</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>
                        <label class="flex items-start gap-2 rounded-lg bg-gray-50 ring-1 ring-gray-200 px-3 py-2 text-xs text-gray-700 cursor-pointer">
                            <input type="checkbox" name="allow_transfer" value="1" class="mt-0.5 accent-amber-600">
                            <span>
                                <strong>Transfer existing students</strong> if a Student ID is already enrolled in another class.
                                <span class="block text-[11px] text-gray-500">Leave unchecked to protect other classes from losing students accidentally.</span>
                            </span>
                        </label>
                    </div>

                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-between items-center gap-2 shrink-0">
                        <button type="button" @click="importStep = 1; parseError = ''" class="erp-btn-secondary text-xs">← Back</button>
                        <button type="submit" :disabled="parsed.length === 0 || duplicateIds().length > 0"
                                class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm disabled:opacity-50 disabled:cursor-not-allowed">
                            Confirm &amp; Save Class
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
