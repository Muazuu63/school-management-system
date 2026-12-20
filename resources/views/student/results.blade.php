@extends('layouts.app')
@section('title', 'My Results')
@section('page_title', 'My Exam Results')

@section('content')
@forelse($results as $entry)
    @php
        $exam = $entry['exam'];
        $res = $entry['result'];
    @endphp
    <div class="erp-table-wrap">
        <div class="px-5 py-4 border-b border-gray-100 flex flex-wrap justify-between items-center gap-3 bg-gray-50/70">
            <div>
                <div class="font-bold text-gray-900 text-sm">{{ $exam->name }}</div>
                <div class="text-xs text-gray-500 mt-0.5">
                    GPA: <strong class="text-gray-900">{{ $res['gpa'] }}</strong> ·
                    Grade: <strong class="text-amber-700">{{ $res['letter'] }}</strong> ·
                    Total Marks: <strong class="text-gray-900">{{ $res['total_obtained'] }} / {{ $res['total_full'] }}</strong>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold {{ $res['passed'] ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' }}">
                    {{ $res['passed'] ? 'Passed' : 'Failed' }}
                </span>
                <a href="{{ route('results.card', [$exam, $student]) }}" target="_blank" class="erp-btn-primary text-xs">View Result Card</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50/80 text-xs uppercase text-gray-500 border-b border-gray-100">
                    <tr>
                        <th class="px-4 py-2.5 text-left">Subject</th>
                        <th class="px-4 py-2.5 text-right">Obtained</th>
                        <th class="px-4 py-2.5 text-right">Full Marks</th>
                        <th class="px-4 py-2.5 text-center">Grade</th>
                        <th class="px-4 py-2.5 text-center">Point</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($res['subjects'] ?? [] as $subRow)
                        <tr class="hover:bg-gray-50/60">
                            <td class="px-4 py-2.5 font-medium text-gray-900">{{ $subRow['subject'] }} <span class="text-xs font-mono text-gray-400">({{ $subRow['code'] }})</span></td>
                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums">{{ $subRow['obtained'] }}</td>
                            <td class="px-4 py-2.5 text-right text-gray-500 tabular-nums">{{ $subRow['full'] }}</td>
                            <td class="px-4 py-2.5 text-center font-bold {{ $subRow['passed'] ? 'text-emerald-700' : 'text-rose-600' }}">{{ $subRow['letter'] }}</td>
                            <td class="px-4 py-2.5 text-center tabular-nums">{{ $subRow['gpa_point'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="erp-card p-10 text-center text-sm text-gray-400">
        No published exam results available yet.
    </div>
@endforelse
@endsection
