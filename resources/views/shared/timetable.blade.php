@extends('layouts.app')
@section('title', 'Routine')
@section('page_title', $mode === 'admin' ? 'Class Routine Management' : 'Weekly Class Routine')

@section('content')
@php
    $isAdminEditor = $mode === 'admin' && ! auth()->user()->hasRole('super_admin');
@endphp

@if($mode === 'admin')
    <div x-data="{
        createOpen: {{ $errors->any() || session('error') ? 'true' : 'false' }},
        secId: @js((string) (old('section_id') ?? $selectedSectionId ?? $sections->first()?->id ?? '')),
        subId: @js((string) old('subject_id', '')),
        sectionClassMap: @js($sections->pluck('school_class_id', 'id')),
        allSubjects: @js($subjects->map(fn ($s) => ['id' => (string) $s->id, 'class_id' => (int) $s->school_class_id, 'name' => $s->name])->values()),
        filteredSubjects() {
            const clsId = this.sectionClassMap[this.secId];
            if (!clsId) return this.allSubjects;
            return this.allSubjects.filter(s => s.class_id === Number(clsId));
        },
        onSectionChange() {
            const allowed = this.filteredSubjects().map(s => s.id);
            if (!allowed.includes(this.subId)) {
                this.subId = allowed[0] || '';
            }
        }
    }" class="space-y-4">
        <div class="erp-card p-4 flex flex-wrap justify-between items-center gap-3">
            <form method="GET" class="flex flex-wrap items-center gap-2">
                <label class="text-xs font-semibold text-gray-500 uppercase">Filter Class:</label>
                <select name="section_id" onchange="this.form.submit()" class="erp-input py-1.5 text-xs min-w-[180px]">
                    <option value="">All Classes &amp; Sections</option>
                    @foreach($sections as $s)
                        <option value="{{ $s->id }}" @selected($selectedSectionId == $s->id)>
                            {{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}
                        </option>
                    @endforeach
                </select>
            </form>

            @if($isAdminEditor)
                <button type="button" @click="createOpen = true; onSectionChange()" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm transition inline-flex items-center gap-1.5">
                    + Create Routine
                </button>
            @else
                <span class="px-2.5 py-1 rounded-md bg-gray-100 ring-1 ring-gray-200 text-xs font-semibold text-gray-600">Read-Only View</span>
            @endif
        </div>

        @if($isAdminEditor)
            <!-- Create Routine Modal -->
            <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px]" @keydown.escape.window="createOpen = false">
                <div @click.outside="createOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-lg overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Auto Clash Detection</div>
                            <h2 class="text-base font-bold text-gray-900">Create Class Routine Period</h2>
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
                                    <template x-for="sub in filteredSubjects()" :key="sub.id">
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
                            <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm">
                                Save Routine Period
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
@endif

<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-4 mt-4">
    @foreach($days as $day)
        <div class="erp-card p-4">
            <h3 class="font-bold text-gray-900 border-b border-gray-100 pb-2 mb-3 text-sm">{{ $day }}</h3>
            <div class="space-y-2 text-sm">
                @forelse($entries->get($day, collect()) as $e)
                    <div class="border border-gray-100 rounded-xl p-3 flex justify-between gap-2 bg-gray-50/50">
                        <div class="min-w-0">
                            <div class="font-semibold text-gray-900 truncate">{{ $e->subject->name }}</div>
                            <div class="text-xs text-gray-500 mt-0.5">
                                @if($mode !== 'student') {{ $e->section->name === 'None' ? $e->schoolClass->name : $e->schoolClass->name.' ('.$e->section->name.')' }} · @endif
                                @if($mode !== 'teacher') {{ $e->employee->user->name }} @endif
                                {{ $e->room ? '· Room '.$e->room : '' }}
                            </div>
                            <div class="text-[11px] font-semibold text-amber-600 mt-1">{{ $e->start_time }} – {{ $e->end_time }}</div>
                        </div>
                        @if($isAdminEditor)
                            <form action="{{ route('admin.timetable.destroy', $e) }}" method="POST" onsubmit="return confirm('Remove this period?');">
                                @csrf
                                @method('DELETE')
                                <button class="text-rose-500 text-sm font-bold hover:text-rose-700 px-1" title="Remove">×</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="text-xs text-gray-400 py-3">No periods scheduled.</div>
                @endforelse
            </div>
        </div>
    @endforeach
</div>
@endsection
