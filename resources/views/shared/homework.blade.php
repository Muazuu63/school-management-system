@extends('layouts.app')
@section('title', 'Homework & Assignments')
@section('page_title', 'Homework & Assignments')

@section('content')
@if(in_array($role, ['teacher', 'admin'], true))
    <div class="erp-card p-5">
        <div class="font-bold text-sm text-gray-900 mb-3">Create Homework / Assignment</div>
        <form action="{{ $role === 'teacher' ? route('teacher.homework.store') : route('admin.homework.store') }}" method="POST" class="grid sm:grid-cols-4 gap-3 items-end">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Section *</label>
                <select name="section_id" required class="erp-input">
                    <option value="">Select Section</option>
                    @foreach($sections as $s)
                        <option value="{{ $s->id }}">{{ $s->name === 'None' ? $s->schoolClass->name : $s->schoolClass->name.' – '.$s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Subject *</label>
                <select name="subject_id" required class="erp-input">
                    <option value="">Select Subject</option>
                    @foreach($subjects as $sub)
                        <option value="{{ $sub->id }}">{{ $sub->schoolClass->name }}: {{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Due Date *</label>
                <input type="date" name="due_date" value="{{ today()->addDays(2)->toDateString() }}" required class="erp-input">
            </div>
            <div>
                <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Max Marks</label>
                <input type="number" step="0.5" min="0" max="100" name="max_marks" placeholder="Optional" class="erp-input">
            </div>
            <div class="sm:col-span-2">
                <input type="text" name="title" required placeholder="Homework Title (e.g. Chapter 4 Exercise)" class="erp-input">
            </div>
            <div class="sm:col-span-2 flex gap-2">
                <input type="text" name="description" placeholder="Instructions / details..." class="erp-input">
                <button type="submit" class="erp-btn-primary shrink-0">Assign</button>
            </div>
        </form>
    </div>
@endif

<div class="erp-table-wrap">
    <div class="px-5 py-3.5 border-b border-gray-100 flex justify-between items-center">
        <div class="font-bold text-sm text-gray-900">Homework List</div>
        @if($isReadOnly)
            <span class="px-2.5 py-1 rounded-md text-xs font-semibold bg-gray-100 text-gray-600 ring-1 ring-gray-200">Read-Only View</span>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                <tr>
                    <th class="px-4 py-2.5 text-left">Title &amp; Instructions</th>
                    <th class="px-4 py-2.5 text-left">Class / Subject</th>
                    <th class="px-4 py-2.5 text-left">Due Date</th>
                    <th class="px-4 py-2.5 text-center">Submissions / Status</th>
                    <th class="px-4 py-2.5 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($homeworks as $hw)
                    @php
                        $secLabel = $hw->section?->name === 'None' ? $hw->schoolClass?->name : $hw->schoolClass?->name.' – '.$hw->section?->name;
                        $mySub = $role === 'student' ? $studentSubmissions->get($hw->id) : null;
                    @endphp
                    <tr class="hover:bg-gray-50/60 align-top">
                        <td class="px-4 py-3">
                            <div class="font-semibold text-gray-900">{{ $hw->title }}</div>
                            @if($hw->description)
                                <div class="text-xs text-gray-500 mt-0.5">{{ $hw->description }}</div>
                            @endif
                            @if($role === 'student')
                                <form action="{{ route('student.homework.submit', $hw) }}" method="POST" class="mt-2 flex flex-wrap gap-2">
                                    @csrf
                                    <input type="text" name="answer_text" required value="{{ $mySub?->answer_text }}" placeholder="Write answer / notes..." class="erp-input text-xs py-1.5 flex-1 min-w-[200px]">
                                    <input type="url" name="attachment_url" value="{{ $mySub?->attachment_url }}" placeholder="Link (optional)" class="erp-input text-xs py-1.5 w-44">
                                    <button type="submit" class="erp-btn-primary text-xs py-1.5">{{ $mySub ? 'Update' : 'Submit' }}</button>
                                </form>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-700 whitespace-nowrap">
                            <div><strong>{{ $secLabel }}</strong></div>
                            <div class="text-gray-500">{{ $hw->subject?->name }}</div>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-700 whitespace-nowrap">{{ $hw->due_date?->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-center text-xs">
                            @if($role === 'student')
                                @if($mySub)
                                    <span class="px-2 py-0.5 rounded-md font-semibold {{ $mySub->status === 'graded' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-200' }}">
                                        {{ ucfirst($mySub->status) }}@if($mySub->marks_awarded !== null) ({{ $mySub->marks_awarded }})@endif
                                    </span>
                                @else
                                    <span class="text-gray-400">Pending</span>
                                @endif
                            @elseif($role === 'parent')
                                @php
                                    $subs = $studentSubmissions->get($hw->id, collect());
                                @endphp
                                <span class="text-gray-600">{{ $subs->count() }} submitted</span>
                            @else
                                <span class="font-semibold text-gray-800">{{ $hw->submissions_count }}</span> submitted
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                            @if(in_array($role, ['teacher', 'admin', 'super_admin'], true))
                                <a href="{{ $role === 'teacher' ? route('teacher.homework.submissions', $hw) : route('admin.homework.submissions', $hw) }}" class="text-xs font-semibold text-amber-600 hover:underline">Submissions</a>
                            @endif
                            @if(in_array($role, ['teacher', 'admin'], true))
                                <form action="{{ $role === 'teacher' ? route('teacher.homework.destroy', $hw) : route('admin.homework.destroy', $hw) }}" method="POST" class="inline" onsubmit="return confirm('Delete this homework?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-xs font-semibold text-rose-600 hover:underline">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-gray-400">No homework assigned yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="px-5 py-3 border-t border-gray-100">{{ $homeworks->links() }}</div>
</div>
@endsection
