@extends('layouts.app')
@section('title', 'Routine')
@section('page_title', $mode === 'admin' ? 'Class Routine Management' : 'Weekly Class Routine')

@section('content')
@php
    $isAdminEditor = $mode === 'admin' && ! auth()->user()->hasRole('super_admin');
@endphp

@if($mode === 'admin')
    @php
        $subjectListJson = $subjects->map(fn ($s) => [
            'id' => (string) $s->id,
            'class_id' => (int) $s->school_class_id,
            'name' => $s->name,
            'code' => strtoupper($s->code),
        ])->values();

        $teacherListJson = $teachers->map(fn ($t) => [
            'id' => (string) $t->id,
            'name' => $t->user?->name ?? 'Teacher',
            'emp_no' => strtoupper($t->employee_no ?? ''),
        ])->values();

        $defaultSecId = (string) (old('section_id') ?? $selectedSectionId ?? $sections->first()?->id ?? '');
    @endphp

    <script>
        window.routineManager = function () {
            return {
        // Shared lookups
        days: @js($days),
        sectionClassMap: @js($sections->pluck('school_class_id', 'id')),
        sectionLabelMap: @js($sections->mapWithKeys(fn ($s) => [$s->id => $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name])),
        allSubjects: @js($subjectListJson),
        allTeachers: @js($teacherListJson),

        // Single period modal
        createOpen: false,
        secId: @js($defaultSecId),
        subId: @js((string) old('subject_id', '')),

        // Full routine builder modal
        fullOpen: false,
        fullSecId: @js($defaultSecId),
        fullReplace: false,
        fullRows: [],

        // Raw data 2-step import modal
        rawOpen: false,
        rawStep: 1,
        rawSecId: '',
        rawDayMode: @js($days[0] ?? 'Saturday'),
        rawDefaultTeacherId: @js((string) ($teachers->first()?->id ?? '')),
        rawDefaultRoom: '',
        rawText: '',
        rawRows: [],
        rawError: '',
        rawReplace: false,

        subjectsFor(sectionId) {
            const clsId = this.sectionClassMap[sectionId];
            if (!clsId) return [];
            return this.allSubjects.filter(s => s.class_id === Number(clsId));
        },
        onSectionChange() {
            const allowed = this.subjectsFor(this.secId).map(s => s.id);
            if (!allowed.includes(this.subId)) {
                this.subId = allowed[0] || '';
            }
        },
        onFullRowSectionChange(row) {
            const allowed = this.subjectsFor(row.section_id).map(s => s.id);
            if (!allowed.includes(String(row.subject_id))) {
                row.subject_id = allowed[0] || '';
            }
        },
        openFullBuilder() {
            const defSec = String(this.fullSecId || @js($defaultSecId));
            if (this.fullRows.length === 0) {
                const subs = this.subjectsFor(defSec);
                const defTeacher = String(this.allTeachers[0]?.id || '');
                const presets = [
                    ['09:00', '09:45'],
                    ['09:45', '10:30'],
                    ['10:30', '11:15'],
                    ['11:30', '12:15'],
                    ['12:15', '13:00'],
                ];
                this.fullRows = presets.map((slot, idx) => ({
                    uid: Date.now() + idx + Math.random(),
                    section_id: defSec,
                    day_of_week: this.days[0] || 'Saturday',
                    start_time: slot[0],
                    end_time: slot[1],
                    subject_id: subs[idx]?.id || subs[0]?.id || '',
                    employee_id: defTeacher,
                    room: '',
                }));
            }
            this.fullOpen = true;
        },
        addFullRow() {
            const last = this.fullRows[this.fullRows.length - 1];
            const secId = String(last?.section_id || this.fullSecId || @js($defaultSecId));
            const subs = this.subjectsFor(secId);
            let nextStart = '09:00';
            let nextEnd = '09:45';
            if (last && last.end_time) {
                nextStart = last.end_time;
                const [h, m] = last.end_time.split(':').map(Number);
                const total = h * 60 + m + 45;
                const nh = String(Math.floor(total / 60) % 24).padStart(2, '0');
                const nm = String(total % 60).padStart(2, '0');
                nextEnd = nh + ':' + nm;
            }
            this.fullRows.push({
                uid: Date.now() + Math.random(),
                section_id: secId,
                day_of_week: last?.day_of_week || this.days[0] || 'Saturday',
                start_time: nextStart,
                end_time: nextEnd,
                subject_id: subs[0]?.id || '',
                employee_id: last?.employee_id || String(this.allTeachers[0]?.id || ''),
                room: last?.room || '',
            });
        },
        removeFullRow(idx) {
            this.fullRows.splice(idx, 1);
        },

        // ===== Raw Data Parser =====
        openRawImport() {
            this.rawError = '';
            this.rawStep = 1;
            this.rawOpen = true;
        },
        toEnglishDigits(str) {
            const bn = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
            let out = String(str || '');
            bn.forEach((d, i) => { out = out.replaceAll(d, String(i)); });
            return out;
        },
        matchSectionId(token) {
            const raw = this.toEnglishDigits(token || '').trim().toLowerCase();
            if (!raw) return '';
            const cleaned = raw
                .replace(/^ক্লাস\s*/, 'class ')
                .replace(/\s*[:\-–—]\s*$/, '')
                .replace(/\s+/g, ' ')
                .trim();

            const entries = Object.entries(this.sectionLabelMap);
            // Exact label match (e.g. &quot;class 1&quot; or &quot;class 1 – a&quot;)
            const exact = entries.find(([id, label]) => label.toLowerCase().replace(/\s+/g, ' ') === cleaned);
            if (exact) return String(exact[0]);

            // Match bare number or &quot;class 1&quot; against &quot;Class 1&quot; / &quot;Class 1 – A&quot;
            const numMatch = cleaned.match(/^(?:class\s*)?(\d{1,2})$/);
            if (numMatch) {
                const target = 'class ' + parseInt(numMatch[1], 10);
                const byClass = entries.find(([id, label]) => {
                    const base = label.toLowerCase().split('–')[0].split('-')[0].trim();
                    return base === target;
                });
                if (byClass) return String(byClass[0]);
            }

            // Fallback partial match
            const partial = entries.find(([id, label]) => label.toLowerCase().includes(cleaned));
            return partial ? String(partial[0]) : '';
        },
        normalizeDay(token) {
            const t = (token || '').trim().toLowerCase();
            const map = {
                'sat': 'Saturday', 'saturday': 'Saturday', 'শনি': 'Saturday', 'শনিবার': 'Saturday',
                'sun': 'Sunday', 'sunday': 'Sunday', 'রবি': 'Sunday', 'রবিবার': 'Sunday',
                'mon': 'Monday', 'monday': 'Monday', 'সোম': 'Monday', 'সোমবার': 'Monday',
                'tue': 'Tuesday', 'tues': 'Tuesday', 'tuesday': 'Tuesday', 'মঙ্গল': 'Tuesday', 'মঙ্গলবার': 'Tuesday',
                'wed': 'Wednesday', 'wednesday': 'Wednesday', 'বুধ': 'Wednesday', 'বুধবার': 'Wednesday',
                'thu': 'Thursday', 'thur': 'Thursday', 'thurs': 'Thursday', 'thursday': 'Thursday', 'বৃহঃ': 'Thursday', 'বৃহস্পতি': 'Thursday', 'বৃহস্পতিবার': 'Thursday',
            };
            return map[t] || null;
        },
        normalizeTime(raw) {
            const s = this.toEnglishDigits(raw || '').trim().toUpperCase().replace('.', ':');
            const m = s.match(/^(\d{1,2}):(\d{2})\s*(AM|PM)?$/);
            if (!m) return null;
            let h = parseInt(m[1], 10);
            const min = m[2];
            const ampm = m[3];
            if (ampm === 'PM' && h < 12) h += 12;
            if (ampm === 'AM' && h === 12) h = 0;
            if (h > 23) return null;
            return String(h).padStart(2, '0') + ':' + min;
        },
        matchSubjectId(token, sectionId) {
            const q = (token || '').trim().toLowerCase();
            if (!q || !sectionId) return '';
            const subs = this.subjectsFor(sectionId);
            const exact = subs.find(s => s.name.toLowerCase() === q || s.code.toLowerCase() === q);
            if (exact) return exact.id;
            // Prefer longest matching subject name so &quot;English Grammar&quot; beats &quot;English&quot;
            const sorted = [...subs].sort((a, b) => b.name.length - a.name.length);
            const partial = sorted.find(s => s.name.toLowerCase().includes(q) || q.includes(s.name.toLowerCase()));
            return partial ? partial.id : '';
        },
        matchTeacherId(token) {
            const q = (token || '').trim().toLowerCase();
            if (!q) return String(this.rawDefaultTeacherId || '');
            const exact = this.allTeachers.find(t => t.name.toLowerCase() === q || t.emp_no.toLowerCase() === q);
            if (exact) return exact.id;
            const partial = this.allTeachers.find(t => t.name.toLowerCase().includes(q));
            return partial ? partial.id : String(this.rawDefaultTeacherId || '');
        },
        onRawRowSectionChange(row) {
            const allowed = this.subjectsFor(row.section_id).map(s => s.id);
            if (!allowed.includes(String(row.subject_id))) {
                row.subject_id = this.matchSubjectId(row.raw_subject || '', row.section_id) || '';
            }
        },
        parseRawRoutine() {
            this.rawError = '';
            const rawLines = (this.rawText || '').split(/\r?\n/).map(l => l.trim()).filter(Boolean);
            if (rawLines.length === 0) {
                this.rawError = 'Please paste at least one routine line.';
                return;
            }

            const rows = [];
            const skipped = [];
            const defaultDays = this.rawDayMode === '__all__' ? [...this.days] : [this.rawDayMode || this.days[0] || 'Saturday'];
            let lastDay = defaultDays[0];

            rawLines.forEach((origLine, idx) => {
                const line = this.toEnglishDigits(origLine).trim();
                let rowSecId = this.rawSecId ? String(this.rawSecId) : '';
                let day = null;
                let start = null;
                let end = null;
                let subToken = '';
                let teacherToken = '';
                let room = this.rawDefaultRoom || '';

                // Split by | , tab, em-dash/en-dash/hyphen with surrounding spaces, or leading "Class N:"
                const normalized = line.replace(/^((?:class|ক্লাস)\s*\d{1,2}(?:\s*[-–—]\s*[A-Za-z0-9]+)?)\s*:\s*/i, '$1 | ');
                let parts = normalized.split(/[\t|,]+|\s+[—–\-]+\s+/).map(p => p.trim()).filter(Boolean);

                // Fallback: single-string space-separated formats like "Sunday 09:00-09:45 Bangla"
                if (parts.length === 1) {
                    const spaceMatch = normalized.match(/^(\S+)\s+(\d{1,2}[:.]\d{2}\s*(?:AM|PM)?\s*[-–—]\s*\d{1,2}[:.]\d{2}\s*(?:AM|PM)?)\s+(.+)$/i);
                    if (spaceMatch) {
                        parts = [spaceMatch[1], spaceMatch[2], spaceMatch[3]];
                    }
                }

                // Order-independent smart token classification
                const remaining = [];
                for (let i = 0; i < parts.length; i++) {
                    const token = parts[i].trim();
                    if (!token) continue;

                    // 1) Time range (e.g. "7:00–7:40" or "09:00 AM - 09:45 AM")
                    if (!start || !end) {
                        const rangeMatch = token.match(/^(\d{1,2}[:.]\d{2}\s*(?:AM|PM)?)\s*[-–—to]+\s*(\d{1,2}[:.]\d{2}\s*(?:AM|PM)?)$/i);
                        if (rangeMatch) {
                            const s = this.normalizeTime(rangeMatch[1]);
                            const e = this.normalizeTime(rangeMatch[2]);
                            if (s && e) {
                                start = s;
                                end = e;
                                continue;
                            }
                        }

                        // Two adjacent single-time tokens (e.g. Excel columns "09:00" | "09:45")
                        const singleStart = this.normalizeTime(token);
                        if (singleStart && i + 1 < parts.length) {
                            const singleEnd = this.normalizeTime(parts[i + 1]);
                            if (singleEnd) {
                                start = singleStart;
                                end = singleEnd;
                                i++;
                                continue;
                            }
                        }
                    }

                    // 2) Day name (English or Bengali)
                    if (!day) {
                        const maybeDay = this.normalizeDay(token);
                        if (maybeDay) {
                            day = maybeDay;
                            lastDay = maybeDay;
                            continue;
                        }
                    }

                    // 3) Class / Section token (e.g. "Class 2", "Class 6 - A", "ক্লাস ২")
                    if (/^(class|ক্লাস)\s*\d{1,2}/i.test(token)) {
                        const matchedSec = this.matchSectionId(token);
                        if (matchedSec) {
                            rowSecId = matchedSec;
                            continue;
                        }
                    }

                    remaining.push(token);
                }

                subToken = remaining[0] || '';
                teacherToken = remaining[1] || '';
                if (remaining[2]) room = remaining[2];

                if (!start || !end) {
                    skipped.push('Line ' + (idx + 1));
                    return;
                }

                // Fallback section in visual sort order (never JS numeric-key order!)
                if (!rowSecId) {
                    rowSecId = @js($defaultSecId);
                }

                // Expand across all selected days if line did not explicitly specify a day
                const targetDays = day ? [day] : (this.rawDayMode === '__all__' ? [...this.days] : [lastDay]);
                targetDays.forEach((dName, dIdx) => {
                    rows.push({
                        uid: Date.now() + idx + dIdx * 0.01 + Math.random(),
                        section_id: rowSecId,
                        day_of_week: dName,
                        start_time: start,
                        end_time: end,
                        subject_id: this.matchSubjectId(subToken, rowSecId),
                        raw_subject: subToken,
                        employee_id: this.matchTeacherId(teacherToken),
                        room: room,
                    });
                });
            });

            if (rows.length === 0) {
                this.rawError = 'Could not parse any valid routine lines. Example: Class 1: ৭:০০–৭:৪০ — English  OR  Sunday | 09:00-09:45 | Bangla';
                return;
            }
            if (skipped.length > 0) {
                this.rawError = skipped.length + ' line(s) skipped (' + skipped.join(', ') + '). Please review below.';
            }
            this.rawRows = rows;
            this.rawStep = 2;
        },
        addRawRow() {
            const secId = this.rawSecId || @js($defaultSecId);
            const subs = this.subjectsFor(secId);
            const last = this.rawRows[this.rawRows.length - 1];
            this.rawRows.push({
                uid: Date.now() + Math.random(),
                section_id: last?.section_id || secId,
                day_of_week: last?.day_of_week || this.days[0] || 'Saturday',
                start_time: last?.end_time || '09:00',
                end_time: '10:30',
                subject_id: subs[0]?.id || '',
                raw_subject: '',
                employee_id: String(this.rawDefaultTeacherId || this.allTeachers[0]?.id || ''),
                room: this.rawDefaultRoom || '',
            });
        },
        removeRawRow(idx) {
            this.rawRows.splice(idx, 1);
        },

        // Copy Day modal
        copyOpen: false,
        copySourceDay: '',
        copySourceCount: 0,
        copyTargetDays: [],
        copyOtherDays() {
            return this.days.filter(d => d !== this.copySourceDay);
        },
        openCopyDay(day, count) {
            this.copySourceDay = day;
            this.copySourceCount = count;
            this.copyTargetDays = this.copyOtherDays();
            this.copyOpen = true;
        },
        toggleAllCopyDays(checked) {
            this.copyTargetDays = checked ? this.copyOtherDays() : [];
        }
            };
        };
    </script>

    <div x-data="routineManager()" class="space-y-4">
        <div class="erp-card p-4 flex flex-wrap justify-between items-center gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <label class="text-xs font-semibold text-gray-500 uppercase">Class:</label>
                    <select name="section_id" onchange="this.form.submit()" class="erp-input py-1.5 text-xs min-w-[160px]">
                        <option value="">All Classes</option>
                        @foreach($sections as $s)
                            <option value="{{ $s->id }}" @selected($selectedSectionId == $s->id)>
                                {{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <label class="text-xs font-semibold text-gray-500 uppercase">Teacher:</label>
                    <select name="employee_id" onchange="this.form.submit()" class="erp-input py-1.5 text-xs min-w-[170px]">
                        <option value="">All Teachers</option>
                        @foreach($teachers as $t)
                            <option value="{{ $t->id }}" @selected(($selectedEmployeeId ?? null) == $t->id)>
                                {{ $t->user->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @if($selectedSectionId || ($selectedEmployeeId ?? null))
                    <a href="{{ route('admin.timetable') }}" class="text-xs font-semibold text-amber-600 hover:underline">Reset</a>
                @endif
            </form>

            @if($isAdminEditor)
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="openFullBuilder()" class="erp-btn-primary text-xs py-2 px-3.5 inline-flex items-center gap-1.5">
                        + Create Full Routine
                    </button>
                    <button type="button" @click="openRawImport()" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm transition inline-flex items-center gap-1.5">
                        + Raw Data Import
                    </button>
                    <button type="button" @click="createOpen = true; onSectionChange()" class="erp-btn-secondary text-xs py-2 px-3">
                        + Add Single Period
                    </button>
                </div>
            @else
                <span class="px-2.5 py-1 rounded-md bg-gray-100 ring-1 ring-gray-200 text-xs font-semibold text-gray-600">Read-Only View</span>
            @endif
        </div>

        @if($isAdminEditor)
            <!-- OPTION 1: Full Class Routine Builder Modal -->
            <div x-show="fullOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="fullOpen = false">
                <div @click.outside="fullOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70 shrink-0">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-600">Batch Routine Builder</div>
                            <h2 class="text-base font-bold text-gray-900">Create Full Class Routine at Once</h2>
                        </div>
                        <button type="button" @click="fullOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 text-lg leading-none">×</button>
                    </div>

                    <form action="{{ route('admin.timetable.bulk-import') }}" method="POST" class="flex flex-col flex-1 min-h-0">
                        @csrf
                        <div class="p-5 space-y-3 overflow-y-auto flex-1">
                            <div class="flex justify-end">
                                <button type="button" @click="addFullRow()" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-500">
                                    + Add Period Row
                                </button>
                            </div>

                            <div class="border border-gray-200 rounded-xl overflow-x-auto">
                                <table class="w-full text-xs">
                                    <thead class="bg-gray-50 text-gray-500 uppercase border-b border-gray-200">
                                        <tr>
                                            <th class="px-2.5 py-2 text-left min-w-[120px]">Class *</th>
                                            <th class="px-2.5 py-2 text-left min-w-[120px]">Day *</th>
                                            <th class="px-2.5 py-2 text-left min-w-[110px]">Start *</th>
                                            <th class="px-2.5 py-2 text-left min-w-[110px]">End *</th>
                                            <th class="px-2.5 py-2 text-left min-w-[175px]">Subject *</th>
                                            <th class="px-2.5 py-2 text-left min-w-[160px]">Teacher *</th>
                                            <th class="px-2.5 py-2 text-left w-24">Room</th>
                                            <th class="px-2 py-2 w-8"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <template x-for="(row, idx) in fullRows" :key="row.uid">
                                            <tr>
                                                <td class="px-2 py-2">
                                                    <select :name="'periods[' + idx + '][section_id]'" x-model="row.section_id" @change="onFullRowSectionChange(row)" required class="erp-input py-1.5 text-xs">
                                                        @foreach($sections as $s)
                                                            <option value="{{ $s->id }}">{{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <select :name="'periods[' + idx + '][day_of_week]'" x-model="row.day_of_week" required class="erp-input py-1.5 text-xs">
                                                        <template x-for="d in days" :key="d">
                                                            <option :value="d" :selected="d === row.day_of_week" x-text="d"></option>
                                                        </template>
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input type="time" :name="'periods[' + idx + '][start_time]'" x-model="row.start_time" required class="erp-input py-1.5 text-xs">
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input type="time" :name="'periods[' + idx + '][end_time]'" x-model="row.end_time" required class="erp-input py-1.5 text-xs">
                                                </td>
                                                <td class="px-2 py-2">
                                                    <select :name="'periods[' + idx + '][subject_id]'" x-model="row.subject_id" required class="erp-input py-1.5 text-xs">
                                                        <option value="">Select subject...</option>
                                                        <template x-for="sub in subjectsFor(row.section_id)" :key="sub.id">
                                                            <option :value="sub.id" :selected="sub.id === String(row.subject_id)" x-text="sub.name"></option>
                                                        </template>
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <select :name="'periods[' + idx + '][employee_id]'" x-model="row.employee_id" required class="erp-input py-1.5 text-xs">
                                                        <template x-for="t in allTeachers" :key="t.id">
                                                            <option :value="t.id" :selected="t.id === String(row.employee_id)" x-text="t.name"></option>
                                                        </template>
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input type="text" :name="'periods[' + idx + '][room]'" x-model="row.room" placeholder="Room" class="erp-input py-1.5 text-xs">
                                                </td>
                                                <td class="px-2 py-2 text-center">
                                                    <button type="button" @click="removeFullRow(idx)" class="text-rose-500 hover:text-rose-700 font-bold text-sm">×</button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-between items-center shrink-0">
                            <span class="text-xs text-gray-500">Total periods: <strong class="text-gray-900" x-text="fullRows.length"></strong></span>
                            <div class="flex gap-2">
                                <button type="button" @click="fullOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                                <button type="submit" :disabled="fullRows.length === 0" class="erp-btn-primary text-xs disabled:opacity-50">Save Full Routine</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- OPTION 2: 2-Step Raw Data Routine Import Modal -->
            <div x-show="rawOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="rawOpen = false">
                <div @click.outside="rawOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-5xl max-h-[90vh] flex flex-col overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70 shrink-0">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600" x-text="rawStep === 1 ? 'Step 1 of 2 · Class & Raw Routine Input' : 'Step 2 of 2 · Review, Match & Save Routine'"></div>
                            <h2 class="text-base font-bold text-gray-900 mt-0.5">
                                <span x-show="rawStep === 1">Import Class Routine from Raw Data</span>
                                <span x-show="rawStep === 2" x-cloak>Confirm Parsed Routine Periods</span>
                            </h2>
                        </div>
                        <button type="button" @click="rawOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 text-lg leading-none">×</button>
                    </div>

                    <!-- Step 1 -->
                    <div x-show="rawStep === 1" class="p-6 space-y-4 overflow-y-auto">
                        <div x-show="rawError" x-cloak class="rounded-lg bg-rose-50 ring-1 ring-rose-200 text-rose-700 px-3.5 py-2.5 text-xs font-medium" x-text="rawError"></div>

                        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section</label>
                                <select x-model="rawSecId" class="erp-input">
                                    <option value="">Auto-detect (Multi-Class)</option>
                                    @foreach($sections as $s)
                                        <option value="{{ $s->id }}">{{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Apply To Day(s)</label>
                                <select x-model="rawDayMode" class="erp-input">
                                    <option value="__all__">All Days (Sat–Thu)</option>
                                    @foreach($days as $d)
                                        <option value="{{ $d }}">{{ $d }} Only</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Default Teacher</label>
                                <select x-model="rawDefaultTeacherId" class="erp-input">
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}">{{ $t->user->name }} ({{ $t->employee_no }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Default Room (Opt)</label>
                                <input type="text" x-model="rawDefaultRoom" placeholder="e.g. 101" class="erp-input">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Paste Raw Routine Data (One period per line) *</label>
                            <textarea x-model="rawText" rows="9" class="erp-input font-mono text-xs"
                                      placeholder="Class 1: ৭:০০–৭:৪০ — English&#10;Class 2: ৮:২০–৯:০০ — English Grammar&#10;Class 3: ৭:৪০–৮:২০ — English&#10;Sunday | 09:00-09:45 | বাংলা | Farzana Akter | 101"></textarea>
                            <p class="text-[11px] text-gray-500 mt-1.5">
                                বাংলা সংখ্যা (<code>৭:০০–৭:৪০</code>), <strong>Multi-Class</strong> (<code>Class 1: ৭:০০–৭:৪০ — English</code>), <code>Day | Start-End | Subject | Teacher | Room</code>, কমা, ট্যাব (Excel) — সবই অটো সাপোর্ট করে!
                            </p>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100">
                            <button type="button" @click="rawOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                            <button type="button" @click="parseRawRoutine()" class="erp-btn-primary text-xs">Parse &amp; Preview →</button>
                        </div>
                    </div>

                    <!-- Step 2 -->
                    <form x-show="rawStep === 2" x-cloak action="{{ route('admin.timetable.bulk-import') }}" method="POST" class="flex flex-col flex-1 min-h-0">
                        @csrf
                        <input type="hidden" name="section_id" :value="rawSecId">

                        <div class="p-5 space-y-3 overflow-y-auto flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2 bg-amber-50/70 ring-1 ring-amber-200 rounded-lg px-3.5 py-2.5 text-xs">
                                <span>
                                    Ready to save <strong class="text-gray-900" x-text="rawRows.length"></strong> period(s)
                                    <span x-show="rawSecId" class="text-amber-800 font-semibold" x-text="'for ' + (sectionLabelMap[rawSecId] || '')"></span>
                                    <span x-show="!rawSecId" class="text-amber-800 font-semibold">(Multi-Class Auto-Detected)</span>
                                </span>
                                <div class="flex items-center gap-3">
                                    <label class="flex items-center gap-1.5 text-xs text-gray-700 cursor-pointer">
                                        <input type="checkbox" name="replace_existing" value="1" x-model="rawReplace" class="accent-rose-600">
                                        <span>Replace existing routine</span>
                                    </label>
                                    <button type="button" @click="addRawRow()" class="font-semibold text-emerald-700 hover:underline">+ Add Row</button>
                                </div>
                            </div>

                            <div x-show="rawError" x-cloak class="rounded-lg bg-amber-50 ring-1 ring-amber-300 text-amber-800 px-3.5 py-2 text-xs" x-text="rawError"></div>

                            <div class="border border-gray-200 rounded-xl overflow-x-auto">
                                <table class="w-full text-xs">
                                    <thead class="bg-gray-50 text-gray-500 uppercase border-b border-gray-200">
                                        <tr>
                                            <th class="px-2 py-2 text-center w-9">#</th>
                                            <th class="px-2 py-2 text-left min-w-[115px]">Class *</th>
                                            <th class="px-2 py-2 text-left min-w-[115px]">Day *</th>
                                            <th class="px-2 py-2 text-left min-w-[100px]">Start *</th>
                                            <th class="px-2 py-2 text-left min-w-[100px]">End *</th>
                                            <th class="px-2 py-2 text-left min-w-[170px]">Subject *</th>
                                            <th class="px-2 py-2 text-left min-w-[155px]">Teacher *</th>
                                            <th class="px-2 py-2 text-left w-20">Room</th>
                                            <th class="px-2 py-2 w-7"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100">
                                        <template x-for="(row, idx) in rawRows" :key="row.uid">
                                            <tr :class="!row.subject_id ? 'bg-amber-50/60' : ''">
                                                <td class="px-2 py-2 text-center font-bold text-gray-500" x-text="idx + 1"></td>
                                                <td class="px-2 py-2">
                                                    <select :name="'periods[' + idx + '][section_id]'" x-model="row.section_id" @change="onRawRowSectionChange(row)" required class="erp-input py-1.5 text-xs">
                                                        @foreach($sections as $s)
                                                            <option value="{{ $s->id }}">{{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <select :name="'periods[' + idx + '][day_of_week]'" x-model="row.day_of_week" required class="erp-input py-1.5 text-xs">
                                                        <template x-for="d in days" :key="d">
                                                            <option :value="d" :selected="d === row.day_of_week" x-text="d"></option>
                                                        </template>
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input type="time" :name="'periods[' + idx + '][start_time]'" x-model="row.start_time" required class="erp-input py-1.5 text-xs">
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input type="time" :name="'periods[' + idx + '][end_time]'" x-model="row.end_time" required class="erp-input py-1.5 text-xs">
                                                </td>
                                                <td class="px-2 py-2">
                                                    <select :name="'periods[' + idx + '][subject_id]'" x-model="row.subject_id" required class="erp-input py-1.5 text-xs">
                                                        <option value="">Select subject...</option>
                                                        <template x-for="sub in subjectsFor(row.section_id)" :key="sub.id">
                                                            <option :value="sub.id" :selected="sub.id === String(row.subject_id)" x-text="sub.name"></option>
                                                        </template>
                                                    </select>
                                                    <div x-show="!row.subject_id && row.raw_subject" class="text-[10px] text-amber-700 mt-0.5" x-text="'Parsed: ' + row.raw_subject"></div>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <select :name="'periods[' + idx + '][employee_id]'" x-model="row.employee_id" required class="erp-input py-1.5 text-xs">
                                                        <template x-for="t in allTeachers" :key="t.id">
                                                            <option :value="t.id" :selected="t.id === String(row.employee_id)" x-text="t.name"></option>
                                                        </template>
                                                    </select>
                                                </td>
                                                <td class="px-2 py-2">
                                                    <input type="text" :name="'periods[' + idx + '][room]'" x-model="row.room" placeholder="Room" class="erp-input py-1.5 text-xs">
                                                </td>
                                                <td class="px-2 py-2 text-center">
                                                    <button type="button" @click="removeRawRow(idx)" class="text-rose-500 hover:text-rose-700 font-bold text-sm">×</button>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="px-6 py-4 border-t border-gray-100 bg-gray-50/70 flex justify-between items-center shrink-0">
                            <button type="button" @click="rawStep = 1; rawError = ''" class="erp-btn-secondary text-xs">← Back</button>
                            <button type="submit" :disabled="rawRows.length === 0" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm disabled:opacity-50">
                                Confirm &amp; Save Routine
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Single Period Modal -->
            <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="createOpen = false">
                <div @click.outside="createOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-gray-500">Single Period</div>
                            <h2 class="text-base font-bold text-gray-900">Add Single Routine Period</h2>
                        </div>
                        <button type="button" @click="createOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 hover:text-gray-700 text-lg leading-none" aria-label="Close">×</button>
                    </div>

                    <form action="{{ route('admin.timetable.store') }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section *</label>
                                <select name="section_id" x-model="secId" @change="onSectionChange()" required class="erp-input">
                                    @foreach($sections as $s)
                                        <option value="{{ $s->id }}">{{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject *</label>
                                <select name="subject_id" x-model="subId" required class="erp-input">
                                    <option value="">Select subject...</option>
                                    <template x-for="sub in subjectsFor(secId)" :key="sub.id">
                                        <option :value="sub.id" :selected="sub.id === subId" x-text="sub.name"></option>
                                    </template>
                                </select>
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Teacher *</label>
                                <select name="employee_id" required class="erp-input">
                                    @foreach($teachers as $t)
                                        <option value="{{ $t->id }}" @selected(old('employee_id') == $t->id)>{{ $t->user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Day of Week *</label>
                                <select name="day_of_week" required class="erp-input">
                                    @foreach($days as $d)
                                        <option value="{{ $d }}" @selected(old('day_of_week') === $d)>{{ $d }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid sm:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Start Time *</label>
                                <input type="time" name="start_time" required value="{{ old('start_time', '09:00') }}" class="erp-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">End Time *</label>
                                <input type="time" name="end_time" required value="{{ old('end_time', '09:45') }}" class="erp-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Room (Opt)</label>
                                <input type="text" name="room" value="{{ old('room') }}" placeholder="e.g. 201" class="erp-input">
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                            <button type="button" @click="createOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                            <button type="submit" class="erp-btn-primary text-xs">Save Routine Period</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Copy Day Routine Modal -->
            <div x-show="copyOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="copyOpen = false">
                <div @click.outside="copyOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-md overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Duplicate Day Routine</div>
                            <h2 class="text-base font-bold text-gray-900" x-text="'Copy ' + copySourceDay + ' → Other Days'"></h2>
                        </div>
                        <button type="button" @click="copyOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 text-lg leading-none">×</button>
                    </div>

                    <form action="{{ route('admin.timetable.copy-day') }}" method="POST" class="p-6 space-y-4">
                        @csrf
                        <input type="hidden" name="source_day" :value="copySourceDay">
                        @if($selectedSectionId)
                            <input type="hidden" name="section_id" value="{{ $selectedSectionId }}">
                        @endif
                        @if($selectedEmployeeId ?? null)
                            <input type="hidden" name="employee_id" value="{{ $selectedEmployeeId }}">
                        @endif

                        <div class="rounded-lg bg-amber-50/70 ring-1 ring-amber-200 px-3.5 py-2 text-xs text-gray-700">
                            Copying <strong x-text="copySourceCount"></strong> period(s) from <strong x-text="copySourceDay"></strong>
                            @if($selectedSectionId || ($selectedEmployeeId ?? null))
                                <span class="text-amber-800 font-medium">(current filter applied)</span>
                            @else
                                <span class="text-gray-500">(all classes &amp; teachers)</span>
                            @endif
                        </div>

                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-gray-600 uppercase">Select Target Days *</span>
                                <label class="flex items-center gap-1.5 text-xs font-semibold text-amber-700 cursor-pointer">
                                    <input type="checkbox" :checked="copyTargetDays.length === copyOtherDays().length" @change="toggleAllCopyDays($event.target.checked)" class="accent-amber-600">
                                    <span>Select All</span>
                                </label>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <template x-for="d in copyOtherDays()" :key="d">
                                    <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs font-medium text-gray-800 cursor-pointer hover:bg-amber-50/40">
                                        <input type="checkbox" name="target_days[]" :value="d" x-model="copyTargetDays" class="accent-emerald-600">
                                        <span x-text="d"></span>
                                    </label>
                                </template>
                            </div>
                        </div>

                        <label class="flex items-start gap-2 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-700 cursor-pointer">
                            <input type="checkbox" name="replace_target" value="1" class="mt-0.5 accent-rose-600">
                            <span><strong>Replace</strong> existing periods on selected target days (before copying).</span>
                        </label>

                        <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                            <button type="button" @click="copyOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                            <button type="submit" :disabled="copyTargetDays.length === 0" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm disabled:opacity-50">
                                Copy Routine
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
@endif

@if($mode !== 'admin')
    @php
        $totalWeeklyPeriods = $entries->flatten()->count();
        $todayName = now()->format('l');
        $activeDay = $selectedDay ?? null;
        $routineRoute = $mode === 'teacher' ? 'teacher.timetable' : 'student.timetable';
        $classColorPalette = [
            ['border' => 'border-l-amber-500', 'badge' => 'bg-amber-100 text-amber-900 ring-amber-300', 'time' => 'bg-amber-50 text-amber-900 ring-amber-200'],
            ['border' => 'border-l-emerald-500', 'badge' => 'bg-emerald-100 text-emerald-900 ring-emerald-300', 'time' => 'bg-emerald-50 text-emerald-900 ring-emerald-200'],
            ['border' => 'border-l-sky-500', 'badge' => 'bg-sky-100 text-sky-900 ring-sky-300', 'time' => 'bg-sky-50 text-sky-900 ring-sky-200'],
            ['border' => 'border-l-violet-500', 'badge' => 'bg-violet-100 text-violet-900 ring-violet-300', 'time' => 'bg-violet-50 text-violet-900 ring-violet-200'],
            ['border' => 'border-l-rose-500', 'badge' => 'bg-rose-100 text-rose-900 ring-rose-300', 'time' => 'bg-rose-50 text-rose-900 ring-rose-200'],
            ['border' => 'border-l-indigo-500', 'badge' => 'bg-indigo-100 text-indigo-900 ring-indigo-300', 'time' => 'bg-indigo-50 text-indigo-900 ring-indigo-200'],
        ];
    @endphp

    @if(! $activeDay)
        <!-- Step 1: Clickable Day Cards -->
        <div class="space-y-4">
            <div class="erp-card p-4 flex flex-wrap items-center justify-between gap-3 no-print">
                <div>
                    <h2 class="text-sm font-bold text-gray-900">Select a Day to View Classes</h2>
                    <div class="text-xs text-gray-500 mt-0.5">
                        Total weekly periods: <strong class="text-gray-900">{{ $totalWeeklyPeriods }}</strong>
                        @if(in_array($todayName, $days, true))
                            · Today is <strong class="text-amber-600">{{ $todayName }}</strong> ({{ $entries->get($todayName, collect())->count() }} class(es))
                        @endif
                    </div>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($days as $day)
                    @php
                        $isToday = $day === $todayName;
                        $dayList = $entries->get($day, collect())->sortBy('start_time')->values();
                        $firstSlot = $dayList->first();
                        $lastSlot = $dayList->last();
                        $timeSpan = ($firstSlot && $lastSlot)
                            ? (preg_match('/^\d{2}:\d{2}/', $firstSlot->start_time) ? \Carbon\Carbon::createFromFormat('H:i', substr($firstSlot->start_time, 0, 5))->format('h:i A') : $firstSlot->start_time)
                              .' – '.
                              (preg_match('/^\d{2}:\d{2}/', $lastSlot->end_time) ? \Carbon\Carbon::createFromFormat('H:i', substr($lastSlot->end_time, 0, 5))->format('h:i A') : $lastSlot->end_time)
                            : 'No classes';
                    @endphp
                    <a href="{{ route($routineRoute, ['day' => $day]) }}"
                       class="erp-card p-5 flex items-center justify-between gap-4 transition group {{ $isToday ? 'ring-2 ring-amber-400 bg-amber-50/30 hover:bg-amber-50/60' : 'hover:ring-2 hover:ring-amber-300 hover:bg-gray-50/60' }}">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-extrabold text-gray-900 group-hover:text-amber-700 transition">{{ $day }}</h3>
                                @if($isToday)
                                    <span class="px-2 py-0.5 rounded bg-amber-600 text-white text-[10px] font-bold uppercase tracking-wide">Today</span>
                                @endif
                            </div>
                            <div class="text-xs font-semibold text-gray-600 mt-1.5 tabular-nums">{{ $timeSpan }}</div>
                            <div class="text-xs font-semibold text-amber-600 mt-2">View schedule →</div>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-3xl font-extrabold tabular-nums {{ $dayList->isNotEmpty() ? 'text-amber-600' : 'text-gray-300' }}">{{ $dayList->count() }}</div>
                            <div class="text-[11px] font-semibold text-gray-400 uppercase">period(s)</div>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    @else
        <!-- Step 2: Dedicated Day Routine Page -->
        @php
            $dayEntries = $entries->get($activeDay, collect())->sortBy('start_time')->values();
            $isToday = $activeDay === $todayName;
        @endphp
        <div class="space-y-4">
            <div class="erp-card p-4 flex flex-wrap items-center justify-between gap-3 no-print">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route($routineRoute) }}" class="erp-btn-secondary text-xs py-1.5 px-3">← All Days</a>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-extrabold text-gray-900">{{ $activeDay }}</h2>
                            @if($isToday)
                                <span class="px-2 py-0.5 rounded bg-amber-600 text-white text-[10px] font-bold uppercase">Today</span>
                            @endif
                        </div>
                        <div class="text-xs text-gray-500">{{ $dayEntries->count() }} class(es) scheduled</div>
                    </div>
                </div>
                <button type="button" onclick="window.print()" class="erp-btn-primary text-xs py-2 px-4">
                    Print {{ $activeDay }}
                </button>
            </div>

            <!-- Quick Day Switcher Tabs -->
            <div class="flex flex-wrap items-center gap-2 no-print">
                @foreach($days as $d)
                    <a href="{{ route($routineRoute, ['day' => $d]) }}"
                       class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $activeDay === $d ? 'bg-amber-600 text-white shadow-sm' : 'bg-white ring-1 ring-gray-200 text-gray-700 hover:bg-amber-50 hover:text-amber-800' }}">
                        {{ $d }} ({{ $entries->get($d, collect())->count() }})
                    </a>
                @endforeach
            </div>

            <!-- Print-only Header -->
            <div class="hidden print:block text-center border-b border-gray-300 pb-3 mb-4">
                <h1 class="text-xl font-bold">{{ \App\Models\Setting::getValue('school_name', 'Sunrise Model School') }}</h1>
                <p class="text-sm font-semibold mt-1">{{ auth()->user()->name }} — {{ $activeDay }} Class Routine</p>
            </div>

            <!-- Period Cards -->
            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($dayEntries as $e)
                    @php
                        $colorIdx = ($e->school_class_id ?? $loop->index) % count($classColorPalette);
                        $palette = $classColorPalette[$colorIdx];
                        $classText = $e->section?->name === 'None'
                            ? $e->schoolClass?->name
                            : ($e->schoolClass?->name.' – '.$e->section?->name);
                        $startFormatted = preg_match('/^\d{2}:\d{2}/', $e->start_time)
                            ? \Carbon\Carbon::createFromFormat('H:i', substr($e->start_time, 0, 5))->format('h:i A')
                            : $e->start_time;
                        $endFormatted = preg_match('/^\d{2}:\d{2}/', $e->end_time)
                            ? \Carbon\Carbon::createFromFormat('H:i', substr($e->end_time, 0, 5))->format('h:i A')
                            : $e->end_time;
                    @endphp
                    <div class="rounded-2xl border border-gray-200 border-l-4 {{ $palette['border'] }} bg-white p-5 shadow-sm hover:shadow-md transition flex flex-col justify-between gap-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-gray-900 text-white text-xs font-bold tracking-wide">
                                P{{ $loop->iteration }}
                            </span>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md ring-1 {{ $palette['time'] }} text-xs font-extrabold tabular-nums">
                                {{ $startFormatted }} – {{ $endFormatted }}
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="text-base font-extrabold text-gray-900 leading-snug">{{ $e->subject->name }}</div>
                            @if($mode !== 'student' && $classText)
                                <span class="shrink-0 px-2.5 py-1 rounded-md ring-1 {{ $palette['badge'] }} text-xs font-bold">
                                    {{ $classText }}
                                </span>
                            @endif
                        </div>

                        @if(($mode !== 'teacher' && $e->employee?->user?->name) || $e->room || $mode === 'teacher')
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-gray-100 text-xs">
                                <div class="flex flex-wrap items-center gap-2 text-gray-600 font-medium">
                                    @if($mode !== 'teacher' && $e->employee?->user?->name)
                                        <span>{{ $e->employee->user->name }}</span>
                                    @endif
                                    @if($e->room)
                                        <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 font-semibold">Room {{ $e->room }}</span>
                                    @endif
                                </div>
                                @if($mode === 'teacher')
                                    <a href="{{ route('teacher.attendance', array_filter(['section_id' => $e->section_id, 'subject_id' => $e->subject_id, 'time' => substr($e->start_time, 0, 5), 'mode' => 'take'])) }}"
                                       class="rounded-lg bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 px-3 py-1 font-bold hover:bg-emerald-600 hover:text-white transition no-print">
                                        Take Attendance →
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="sm:col-span-2 lg:col-span-3 erp-card p-10 text-center text-gray-400 text-sm">
                        No classes scheduled for {{ $activeDay }}.
                    </div>
                @endforelse
            </div>
        </div>
    @endif
@else
<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4 mt-4 items-start">
    @foreach($days as $day)
        @php
            $dayEntries = $entries->get($day, collect());
            $groupedByTeacher = $dayEntries->groupBy(fn ($item) => $item->employee_id)->sortBy(fn ($group) => $group->first()->employee?->user?->name ?? '');
        @endphp
        <div class="erp-card p-4">
            <div class="flex items-center justify-between gap-2 border-b border-gray-100 pb-2.5 mb-3">
                <div class="flex items-center gap-2 min-w-0">
                    <h3 class="font-bold text-gray-900 text-sm">{{ $day }}</h3>
                    @if($dayEntries->isNotEmpty())
                        <span class="px-2 py-0.5 rounded-full bg-gray-100 text-[11px] font-bold text-gray-700 tabular-nums">{{ $dayEntries->count() }}</span>
                    @endif
                </div>
                @if($isAdminEditor && $dayEntries->isNotEmpty())
                    <button type="button"
                            @click="openCopyDay('{{ $day }}', {{ $dayEntries->count() }})"
                            class="px-2 py-1 rounded-md bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 text-[11px] font-semibold hover:bg-emerald-600 hover:text-white transition shrink-0">
                        Copy Day →
                    </button>
                @endif
            </div>

            @if($dayEntries->isEmpty())
                <div class="text-xs text-gray-400 py-3">No periods scheduled.</div>
            @else
                <div class="space-y-2.5">
                    @foreach($groupedByTeacher as $teacherId => $teacherGroup)
                        @php
                            $teacherName = $teacherGroup->first()->employee?->user?->name ?? 'Teacher';
                        @endphp
                        <a href="{{ route('admin.timetable.teacher', ['employee' => $teacherId, 'day' => $day]) }}"
                           class="block rounded-xl border border-gray-200 bg-white px-3.5 py-3 hover:border-amber-400 hover:ring-2 hover:ring-amber-200 hover:bg-amber-50/40 transition group">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="text-xs font-bold text-gray-900 group-hover:text-amber-800 truncate">{{ $teacherName }}</div>
                                    <div class="text-[10px] text-gray-500 mt-0.5">{{ $teacherGroup->count() }} period(s) · View details →</div>
                                </div>
                                <span class="shrink-0 px-2 py-0.5 rounded-full bg-amber-100 text-[10px] font-bold text-amber-800 tabular-nums">{{ $teacherGroup->count() }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</div>
</div>
@endif
@endsection
