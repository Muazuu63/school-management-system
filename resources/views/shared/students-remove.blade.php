@extends('layouts.app')
@section('title', 'Remove Students')
@section('page_title', 'Remove Students')

@section('content')
@php
    $routeList = route($routePrefix.'.students.remove');
    $routeBulk = route($routePrefix.'.students.bulk-remove');
    $routeRange = route($routePrefix.'.students.remove-range');
    $routeSection = route($routePrefix.'.students.remove-section');
    $routeBack = route($routePrefix.'.students');
    $totalVisible = $students->count();
@endphp

<!-- Safety Backup Banner -->
<div class="rounded-xl bg-amber-50 ring-1 ring-amber-200 px-4 py-3 text-sm text-amber-900 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-start gap-2.5">
        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
        </svg>
        <div>
            <div class="font-semibold">নিরাপত্তা ব্যাকআপ চালু আছে</div>
            <div class="text-xs text-amber-800 mt-0.5">
                যেকোনো শিক্ষার্থী রিমুভ করার আগে স্বয়ংক্রিয়ভাবে সম্পূর্ণ ডাটাবেসের ব্যাকআপ <code class="font-mono bg-amber-100 px-1 rounded">school_data/backups/</code> ফোল্ডারে সেভ হয়।
                ভুল করে ডিলিট হলে পরে <strong>Data Backups</strong> থেকে রিস্টোর করা যাবে। (Parent/Staff অ্যাকাউন্ট কখনো ডিলিট হয় না।)
            </div>
        </div>
    </div>
    <a href="{{ $routeBack }}" class="erp-btn-secondary text-xs shrink-0">← Student List</a>
</div>

<!-- Quick Section Overview -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
    @foreach($sections as $sec)
        @php
            $label = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
            $isSelected = $selectedSectionId === $sec->id;
        @endphp
        <a href="{{ $routeList }}?section_id={{ $sec->id }}&tab={{ $activeTab }}"
           class="erp-card p-3.5 transition hover:ring-amber-300 {{ $isSelected ? 'ring-2 ring-amber-500 bg-amber-50/40' : '' }}">
            <div class="text-xs font-semibold text-gray-500 truncate">{{ $label }}</div>
            <div class="mt-1 flex items-baseline justify-between">
                <span class="text-2xl font-bold text-gray-900 tabular-nums">{{ $sec->students_count }}</span>
                <span class="text-[11px] font-medium {{ $sec->students_count > 0 ? 'text-amber-600' : 'text-gray-400' }}">students</span>
            </div>
        </a>
    @endforeach
</div>

<!-- Tabbed Removal Console -->
<div class="erp-card overflow-hidden" x-data="{
    tab: '{{ $activeTab }}',
    selectedIds: [],
    allIds: {{ $students->pluck('id')->values()->toJson() }},
    get allChecked() {
        return this.allIds.length > 0 && this.selectedIds.length === this.allIds.length;
    },
    toggleAll(checked) {
        this.selectedIds = checked ? [...this.allIds] : [];
    }
}">
    <!-- Tabs Header -->
    <div class="border-b border-gray-200 px-4 pt-3 flex flex-wrap gap-2 bg-gray-50/60">
        <button type="button" @click="tab = 'select'"
                :class="tab === 'select' ? 'border-rose-600 text-rose-700 bg-white' : 'border-transparent text-gray-600 hover:text-gray-900'"
                class="px-4 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 transition">
            ১. Checkbox / Single Remove
        </button>
        <button type="button" @click="tab = 'range'"
                :class="tab === 'range' ? 'border-rose-600 text-rose-700 bg-white' : 'border-transparent text-gray-600 hover:text-gray-900'"
                class="px-4 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 transition">
            ২. ID Range / List Remove
        </button>
        <button type="button" @click="tab = 'section'"
                :class="tab === 'section' ? 'border-rose-600 text-rose-700 bg-white' : 'border-transparent text-gray-600 hover:text-gray-900'"
                class="px-4 py-2.5 text-sm font-semibold rounded-t-lg border-b-2 transition">
            ৩. Clear Whole Section
        </button>
    </div>

    <!-- TAB 1: Checkbox Bulk & Single Remove -->
    <div x-show="tab === 'select'" x-cloak class="p-5 space-y-4">
        <form action="{{ $routeList }}" method="GET" class="flex flex-wrap gap-3 items-end">
            <input type="hidden" name="tab" value="select">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Search</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Name, Student ID, or Phone..." class="erp-input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section</label>
                <select name="section_id" class="erp-input min-w-[190px]">
                    <option value="">{{ $isTeacher ? 'All Assigned Sections' : 'All Sections' }}</option>
                    @foreach($sections as $sec)
                        @php
                            $label = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                        @endphp
                        <option value="{{ $sec->id }}" @selected($selectedSectionId === $sec->id)>{{ $label }} ({{ $sec->students_count }})</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="erp-btn-primary">Filter</button>
            @if(request()->filled('q') || $selectedSectionId)
                <a href="{{ $routeList }}?tab=select" class="erp-btn-secondary">Reset</a>
            @endif
        </form>

        <!-- Bulk Action Bar -->
        <form id="bulk-remove-form" action="{{ $routeBulk }}" method="POST"
              onsubmit="return confirm('আপনি কি নিশ্চিত নির্বাচিত ' + document.querySelectorAll('input[name=\'student_ids[]\']:checked').length + ' জন শিক্ষার্থীকে স্থায়ীভাবে রিমুভ করতে চান? (আগে অটো ব্যাকআপ নেওয়া হবে)');">
            @csrf
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-gray-50 border border-gray-200 px-4 py-2.5 mb-3">
                <div class="text-sm text-gray-700">
                    মোট পাওয়া গেছে: <strong class="tabular-nums">{{ $totalVisible }}</strong> জন
                    <span class="mx-2 text-gray-300">|</span>
                    নির্বাচিত: <strong class="text-rose-600 tabular-nums" x-text="selectedIds.length">0</strong> জন
                </div>
                <button type="submit"
                        :disabled="selectedIds.length === 0"
                        :class="selectedIds.length === 0 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-rose-700'"
                        class="px-4 py-2 rounded-lg bg-rose-600 text-white text-xs font-semibold transition">
                    Remove Selected (<span x-text="selectedIds.length">0</span>)
                </button>
            </div>

            <div class="overflow-x-auto border border-gray-200 rounded-xl">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-200">
                        <tr>
                            <th class="px-4 py-2.5 w-12 text-center">
                                <input type="checkbox"
                                       class="rounded border-gray-300 text-rose-600 focus:ring-rose-500"
                                       :checked="allChecked"
                                       @change="toggleAll($event.target.checked)"
                                       aria-label="Select all students">
                            </th>
                            <th class="text-center px-3 py-2.5 w-20">Serial No</th>
                            <th class="text-left px-4 py-2.5">Student ID</th>
                            <th class="text-left px-4 py-2.5">Student Name</th>
                            <th class="text-left px-4 py-2.5">Class</th>
                            <th class="text-center px-3 py-2.5">Status</th>
                            <th class="text-right px-4 py-2.5">Single Remove</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($students as $st)
                            @php
                                $classLabel = $st->section->name === 'None'
                                    ? $st->schoolClass->name
                                    : $st->schoolClass->name.' – '.$st->section->name;
                                $studentName = $st->user?->name ?? 'Unknown';
                            @endphp
                            <tr class="hover:bg-rose-50/30" :class="selectedIds.includes({{ $st->id }}) ? 'bg-rose-50/50' : ''">
                                <td class="px-4 py-2.5 text-center">
                                    <input type="checkbox"
                                           name="student_ids[]"
                                           value="{{ $st->id }}"
                                           x-model.number="selectedIds"
                                           class="rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                                </td>
                                <td class="px-3 py-2.5 text-center font-semibold text-gray-600 tabular-nums">{{ $loop->iteration }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs font-semibold text-gray-800">{{ $st->student_no }}</td>
                                <td class="px-4 py-2.5 font-medium text-gray-900">{{ $studentName }}</td>
                                <td class="px-4 py-2.5 text-gray-600">{{ $classLabel }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $st->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-200 text-gray-600' }}">{{ ucfirst($st->status) }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button type="submit"
                                            form="delete-student-{{ $st->id }}"
                                            class="px-3 py-1 rounded-lg bg-rose-50 text-rose-700 ring-1 ring-rose-200 text-xs font-semibold hover:bg-rose-600 hover:text-white transition">
                                        Remove
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-gray-400">কোনো শিক্ষার্থী পাওয়া যায়নি।</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </form>

        <!-- Standalone per-row DELETE forms (avoids nested forms) -->
        @foreach($students as $st)
            @php
                $confirmName = addslashes(($st->user?->name ?? 'Student')." ({$st->student_no})");
            @endphp
            <form id="delete-student-{{ $st->id }}"
                  action="{{ route($routePrefix.'.students.destroy', $st) }}"
                  method="POST"
                  class="hidden"
                  onsubmit="return confirm('আপনি কি নিশ্চিত {{ $confirmName }} কে রিমুভ করতে চান? (আগে অটো ব্যাকআপ নেওয়া হবে)');">
                @csrf
                @method('DELETE')
            </form>
        @endforeach
    </div>

    <!-- TAB 2: Remove by Student ID Range or Pasted List -->
    <div x-show="tab === 'range'" x-cloak class="p-5">
        <form action="{{ $routeRange }}" method="POST" class="space-y-5 max-w-2xl"
              onsubmit="return confirm('প্রদত্ত ID রেঞ্জ বা তালিকার সব শিক্ষার্থী রিমুভ করা হবে। আগে অটো ব্যাকআপ নেওয়া হবে। এগোতে চান?');">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Class &amp; Section Filter (Optional)</label>
                <select name="section_id" class="erp-input">
                    <option value="">{{ $isTeacher ? 'All Assigned Sections' : 'All Sections (Match ID anywhere)' }}</option>
                    @foreach($sections as $sec)
                        @php
                            $label = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                        @endphp
                        <option value="{{ $sec->id }}" @selected($selectedSectionId === $sec->id)>{{ $label }} ({{ $sec->students_count }})</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1">নির্দিষ্ট ক্লাস সিলেক্ট করলে শুধুমাত্র সেই ক্লাসের ম্যাচিং ID গুলো রিমুভ হবে।</p>
            </div>

            <div class="rounded-xl border border-gray-200 p-4 space-y-3 bg-gray-50/40">
                <div class="text-sm font-semibold text-gray-900">অপশন A: Student ID রেঞ্জ দিয়ে রিমুভ</div>
                <div class="grid sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">From Student ID</label>
                        <input type="text" name="from_id" value="{{ old('from_id') }}" placeholder="যেমন: 2600001" class="erp-input font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">To Student ID</label>
                        <input type="text" name="to_id" value="{{ old('to_id') }}" placeholder="যেমন: 2600034" class="erp-input font-mono">
                    </div>
                </div>
            </div>

            <div class="text-center text-xs font-semibold text-gray-400 uppercase">— অথবা —</div>

            <div class="rounded-xl border border-gray-200 p-4 space-y-3 bg-gray-50/40">
                <div class="text-sm font-semibold text-gray-900">অপশন B: একাধিক Student ID পেস্ট করে রিমুভ</div>
                <textarea name="student_nos" rows="4" placeholder="প্রতি লাইনে বা কমা দিয়ে Student ID লিখুন:&#10;2600001&#10;2600005, 2600012" class="erp-input font-mono text-xs">{{ old('student_nos') }}</textarea>
                <p class="text-xs text-gray-500">তালিকা দেওয়া থাকলে উপরের From/To রেঞ্জের বদলে এই তালিকার ID গুলো রিমুভ হবে।</p>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">
                    Remove Matching Students
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 3: Clear Whole Section -->
    <div x-show="tab === 'section'" x-cloak class="p-5">
        <form action="{{ $routeSection }}" method="POST" class="space-y-4 max-w-xl"
              onsubmit="return confirm('সতর্কতা! নির্বাচিত ক্লাস/সেকশনের সকল শিক্ষার্থী ও তাদের হাজিরা/মার্কস স্থায়ীভাবে রিমুভ হবে (আগে অটো ব্যাকআপ নেওয়া হবে)। নিশ্চিত কি?');">
            @csrf

            <div class="rounded-xl bg-rose-50 ring-1 ring-rose-200 p-4 text-sm text-rose-800">
                <div class="font-semibold">সম্পূর্ণ ক্লাস / সেকশন খালি করুন</div>
                <p class="text-xs mt-1">এতে নির্বাচিত ক্লাসের সব শিক্ষার্থী এবং তাদের হাজিরা, মার্কস, এনরোলমেন্ট, ফি ইনভয়েস, সার্টিফিকেট ও লাইব্রেরি ইস্যু রেকর্ড মুছে যাবে। তবে ক্লাস/সেকশনটি নিজে ডিলিট হবে না।</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Select Class &amp; Section *</label>
                <select name="section_id" required class="erp-input">
                    <option value="">Choose a section...</option>
                    @foreach($sections as $sec)
                        @php
                            $label = $sec->name === 'None' ? $sec->schoolClass->name : $sec->schoolClass->name.' – '.$sec->name;
                        @endphp
                        <option value="{{ $sec->id }}" @selected($selectedSectionId === $sec->id)>{{ $label }} — {{ $sec->students_count }} student(s)</option>
                    @endforeach
                </select>
            </div>

            <label class="flex items-start gap-2.5 rounded-xl border border-gray-200 p-3 cursor-pointer hover:bg-gray-50">
                <input type="checkbox" name="confirm_clear_section" value="1" required class="mt-0.5 rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                <span class="text-xs text-gray-700 font-medium">হ্যাঁ, আমি বুঝেছি যে এই সেকশনের সব শিক্ষার্থী রিমুভ হবে এবং ডিলিটের আগে অটো ব্যাকআপ সেভ থাকবে।</span>
            </label>

            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-lg bg-rose-600 text-white text-sm font-semibold hover:bg-rose-700 transition">
                    Clear All Students in Section
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
