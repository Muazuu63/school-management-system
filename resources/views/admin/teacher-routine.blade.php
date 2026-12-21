@extends('layouts.app')
@section('title', ($teacher->user?->name ?? 'Teacher').' — Routine')
@section('page_title', ($teacher->user?->name ?? 'Teacher').' — Class Routine')

@section('content')
<div class="space-y-4" x-data="{
    copyOpen: false,
    copySourceDay: '',
    copySourceCount: 0,
    targetDays: [],
    allDays: @js($days),
    otherDays() {
        return this.allDays.filter(d => d !== this.copySourceDay);
    },
    openCopy(day, count) {
        this.copySourceDay = day;
        this.copySourceCount = count;
        this.targetDays = this.otherDays();
        this.copyOpen = true;
    },
    toggleAllTargets(checked) {
        this.targetDays = checked ? this.otherDays() : [];
    }
}">
    <!-- Top Header & Actions -->
    <div class="erp-card p-4 flex flex-wrap items-center justify-between gap-3 no-print">
        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('admin.timetable') }}" class="erp-btn-secondary text-xs py-1.5 px-3">← Back to Routine</a>
            <div>
                <h2 class="text-base font-bold text-gray-900">{{ $teacher->user?->name ?? 'Teacher' }}</h2>
                <div class="text-xs text-gray-500">
                    ID: <span class="font-mono font-semibold text-gray-700">{{ $teacher->employee_no }}</span>
                    @if($teacher->designation) · {{ $teacher->designation }} @endif
                    · Total Weekly Periods: <strong class="text-amber-700">{{ $totalPeriods }}</strong>
                </div>
            </div>
        </div>
        <button type="button" onclick="window.print()" class="erp-btn-primary text-xs py-2 px-4">
            Print Routine
        </button>
    </div>

    <!-- Print-only Header -->
    <div class="hidden print:block text-center border-b border-gray-300 pb-3 mb-4">
        <h1 class="text-xl font-bold">{{ \App\Models\Setting::getValue('school_name', 'Sunrise Model School') }}</h1>
        <p class="text-sm font-semibold mt-1">Teacher Routine: {{ $teacher->user?->name }} ({{ $teacher->employee_no }})</p>
        @if($selectedDay)
            <p class="text-xs text-gray-600">Day: {{ $selectedDay }}</p>
        @else
            <p class="text-xs text-gray-600">Full Weekly Routine (Saturday – Thursday)</p>
        @endif
    </div>

    <!-- Day Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2 no-print">
        <a href="{{ route('admin.timetable.teacher', $teacher) }}"
           class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ ! $selectedDay ? 'bg-amber-600 text-white shadow-sm' : 'bg-white ring-1 ring-gray-200 text-gray-700 hover:bg-amber-50 hover:text-amber-800' }}">
            All Days ({{ $totalPeriods }})
        </a>
        @foreach($days as $day)
            @php
                $cnt = $countsByDay->get($day, 0);
            @endphp
            <a href="{{ route('admin.timetable.teacher', ['employee' => $teacher->id, 'day' => $day]) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-semibold transition {{ $selectedDay === $day ? 'bg-amber-600 text-white shadow-sm' : 'bg-white ring-1 ring-gray-200 text-gray-700 hover:bg-amber-50 hover:text-amber-800' }}">
                {{ $day }} ({{ $cnt }})
            </a>
        @endforeach
    </div>

    <!-- Periods Table(s) -->
    @php
        $daysToShow = $selectedDay ? [$selectedDay] : $days;
    @endphp
    <div class="space-y-4">
        @foreach($daysToShow as $day)
            @php
                $dayRows = $entries->get($day, collect())->sortBy('start_time')->values();
            @endphp
            <div class="erp-table-wrap">
                <div class="px-5 py-3 border-b border-gray-100 flex flex-wrap items-center justify-between gap-2 bg-gray-50/60">
                    <div class="flex items-center gap-2">
                        <h3 class="font-bold text-gray-900 text-sm">{{ $day }}</h3>
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 ring-1 ring-amber-200 text-[11px] font-semibold tabular-nums">
                            {{ $dayRows->count() }} period(s)
                        </span>
                    </div>
                    @if($canEdit && $dayRows->isNotEmpty())
                        <button type="button"
                                @click="openCopy('{{ $day }}', {{ $dayRows->count() }})"
                                class="rounded-lg bg-emerald-600 px-3 py-1.5 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm no-print transition">
                            Copy {{ $day }} → Other Days
                        </button>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                            <tr>
                                <th class="text-center px-4 py-2.5 w-16">#</th>
                                <th class="text-left px-4 py-2.5 w-44">Time</th>
                                <th class="text-left px-4 py-2.5">Class</th>
                                <th class="text-left px-4 py-2.5">Subject</th>
                                <th class="text-left px-4 py-2.5 w-28">Room</th>
                                @if($canEdit)
                                    <th class="text-right px-4 py-2.5 w-24 no-print">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($dayRows as $e)
                                @php
                                    $classLabel = $e->section->name === 'None'
                                        ? $e->schoolClass->name
                                        : $e->schoolClass->name.' – '.$e->section->name;
                                @endphp
                                <tr class="hover:bg-gray-50/60">
                                    <td class="px-4 py-3 text-center font-bold text-gray-500 tabular-nums">{{ $loop->iteration }}</td>
                                    <td class="px-4 py-3 font-semibold text-amber-700 tabular-nums whitespace-nowrap">{{ $e->start_time }} – {{ $e->end_time }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $classLabel }}</td>
                                    <td class="px-4 py-3 text-gray-800">{{ $e->subject->name }}</td>
                                    <td class="px-4 py-3 text-xs text-gray-500">{{ $e->room ?: '—' }}</td>
                                    @if($canEdit)
                                        <td class="px-4 py-3 text-right no-print">
                                            <form action="{{ route('admin.timetable.destroy', $e) }}" method="POST" class="inline" onsubmit="return confirm('Remove this period?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canEdit ? 6 : 5 }}" class="px-4 py-6 text-center text-xs text-gray-400">
                                        No periods scheduled for {{ $day }}.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    @if($canEdit)
        <!-- Copy Day Modal -->
        <div x-show="copyOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-[1px] no-print" @keydown.escape.window="copyOpen = false">
            <div @click.outside="copyOpen = false" class="bg-white rounded-2xl ring-1 ring-gray-950/10 shadow-2xl w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/70">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-600">Copy Teacher Routine</div>
                        <h3 class="text-base font-bold text-gray-900" x-text="'Copy ' + copySourceDay + ' → Other Days'"></h3>
                    </div>
                    <button type="button" @click="copyOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:bg-gray-200 text-lg leading-none">×</button>
                </div>

                <form action="{{ route('admin.timetable.copy-day') }}" method="POST" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="employee_id" value="{{ $teacher->id }}">
                    <input type="hidden" name="source_day" :value="copySourceDay">

                    <div class="rounded-lg bg-amber-50/70 ring-1 ring-amber-200 px-3.5 py-2 text-xs text-gray-700">
                        Copying <strong x-text="copySourceCount"></strong> period(s) of <strong>{{ $teacher->user?->name }}</strong> from <strong x-text="copySourceDay"></strong>.
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-gray-600 uppercase">Select Target Days *</span>
                            <label class="flex items-center gap-1.5 text-xs font-semibold text-amber-700 cursor-pointer">
                                <input type="checkbox" :checked="targetDays.length === otherDays().length" @change="toggleAllTargets($event.target.checked)" class="accent-amber-600">
                                <span>Select All</span>
                            </label>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <template x-for="d in otherDays()" :key="d">
                                <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-xs font-medium text-gray-800 cursor-pointer hover:bg-amber-50/40">
                                    <input type="checkbox" name="target_days[]" :value="d" x-model="targetDays" class="accent-emerald-600">
                                    <span x-text="d"></span>
                                </label>
                            </template>
                        </div>
                    </div>

                    <label class="flex items-start gap-2 rounded-lg bg-gray-50 border border-gray-200 px-3 py-2 text-xs text-gray-700 cursor-pointer">
                        <input type="checkbox" name="replace_target" value="1" class="mt-0.5 accent-rose-600">
                        <span><strong>Replace</strong> this teacher's existing periods on selected days (before copying).</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-gray-100">
                        <button type="button" @click="copyOpen = false" class="erp-btn-secondary text-xs">Cancel</button>
                        <button type="submit" :disabled="targetDays.length === 0" class="rounded-lg bg-emerald-600 px-4 py-2 text-white text-xs font-semibold hover:bg-emerald-500 shadow-sm disabled:opacity-50">
                            Copy Routine
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection
