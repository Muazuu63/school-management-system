@extends('layouts.app')
@section('title', 'Subject List')
@section('page_title', 'My Assigned Subjects')

@section('content')
@if(! $selectedClass)
    <!-- Step 1: Class-wise Cards -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-900">Select a Class to View Subjects</h2>
            <span class="text-xs text-gray-500">{{ $classes->count() }} class(es)</span>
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
                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline text-xs text-gray-500">Click <strong>Edit</strong> to update subject details.</span>
                    <button type="button" @click="addOpen = true" class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
                        + Add Subject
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
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-400">No subjects assigned to {{ $selectedClass->name }} yet.</td></tr>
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

        <!-- Add Subject Modal -->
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
@endsection
