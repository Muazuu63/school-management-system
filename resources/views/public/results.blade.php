@extends('layouts.public')
@section('title', 'Public Result Lookup')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 no-print">
        <h1 class="text-2xl font-bold text-slate-900">Exam Result Lookup</h1>
        <p class="text-sm text-slate-500 mt-1 mb-5">Enter your Student ID and choose a published examination.</p>

        <form action="{{ route('public.results') }}" method="GET" class="grid sm:grid-cols-3 gap-3">
            <select name="exam_id" required class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm bg-white">
                <option value="">Select Exam</option>
                @foreach($exams as $exam)
                    <option value="{{ $exam->id }}" @selected(request('exam_id') == $exam->id)>{{ $exam->name }}</option>
                @endforeach
            </select>
            <input type="text" name="student_no" value="{{ request('student_no') }}" required placeholder="Student ID (e.g. 2600001)" class="rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            <button type="submit" class="py-2.5 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm">View Result</button>
        </form>

        @if($lookupError)
            <div class="mt-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm">{{ $lookupError }}</div>
        @endif
    </div>

    @if($result && $selectedExam)
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-4 mb-5">
                <div>
                    <div class="text-xs font-semibold text-indigo-600 uppercase tracking-wider">{{ $selectedExam->name }}</div>
                    <h2 class="text-xl font-bold text-slate-900 mt-0.5">{{ $result['student']->user->name }}</h2>
                    <div class="text-xs text-slate-500 mt-1">
                        ID: {{ $result['student']->student_no }} · {{ $result['student']->schoolClass->name }} ({{ $result['student']->section->name }}) · Roll {{ $result['student']->roll }}
                    </div>
                </div>
                <div class="text-right">
                    <span class="inline-block px-3 py-1 rounded-full text-sm font-bold {{ $result['passed'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                        {{ $result['passed'] ? 'PASSED' : 'FAILED' }} · GPA {{ $result['gpa'] }} ({{ $result['letter'] }})
                    </span>
                    <div class="text-xs text-slate-500 mt-1">Class Merit Rank: #{{ $result['rank'] }}</div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                        <tr>
                            <th class="text-left px-3 py-2.5">Subject</th>
                            <th class="text-right px-3 py-2.5">Marks</th>
                            <th class="text-right px-3 py-2.5">Full</th>
                            <th class="text-center px-3 py-2.5">Grade</th>
                            <th class="text-right px-3 py-2.5">GPA</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($result['subjects'] as $sub)
                            <tr>
                                <td class="px-3 py-2.5 font-medium text-slate-800">{{ $sub['subject'] }} <span class="text-xs text-slate-400">({{ $sub['code'] }})</span></td>
                                <td class="px-3 py-2.5 text-right">{{ $sub['obtained'] }}</td>
                                <td class="px-3 py-2.5 text-right text-slate-500">{{ $sub['full'] }}</td>
                                <td class="px-3 py-2.5 text-center font-bold {{ $sub['passed'] ? 'text-emerald-700' : 'text-rose-700' }}">{{ $sub['letter'] }}</td>
                                <td class="px-3 py-2.5 text-right">{{ $sub['gpa_point'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="border-t-2 border-slate-200 font-bold bg-slate-50">
                        <tr>
                            <td class="px-3 py-2.5">Total</td>
                            <td class="px-3 py-2.5 text-right">{{ $result['total_obtained'] }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $result['total_full'] }}</td>
                            <td class="px-3 py-2.5 text-center">{{ $result['letter'] }}</td>
                            <td class="px-3 py-2.5 text-right">{{ $result['gpa'] }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="mt-5 text-right no-print">
                <button onclick="window.print()" class="px-4 py-2 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:bg-slate-100">Print Marksheet</button>
            </div>
        </div>
    @endif
</div>
@endsection
