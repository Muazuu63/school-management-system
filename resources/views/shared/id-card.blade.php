@extends('layouts.app')
@section('title', 'Student ID Card')
@section('page_title', 'Printable Student ID Card')

@section('content')
<div class="max-w-sm mx-auto">
    <div class="bg-white rounded-2xl border-2 border-indigo-600 overflow-hidden shadow-md">
        <div class="bg-gradient-to-r from-indigo-700 to-emerald-600 text-white p-5 text-center">
            <div class="font-extrabold text-base tracking-wide">{{ $school['school_name'] ?? 'Sunrise Model School' }}</div>
            <div class="text-[11px] text-indigo-100">EIIN: {{ $school['eiin'] ?? '104521' }} · Session {{ $student->academicYear->name }}</div>
            <div class="mt-2 inline-block px-3 py-0.5 rounded-full bg-white/20 text-[10px] font-bold uppercase tracking-widest">Student Identity Card</div>
        </div>
        <div class="p-6 text-center space-y-2">
            <div class="w-20 h-20 mx-auto rounded-full bg-indigo-100 text-indigo-700 font-extrabold text-3xl flex items-center justify-center border-2 border-indigo-200">
                {{ strtoupper(substr($student->user->name, 0, 1)) }}
            </div>
            <h2 class="text-lg font-extrabold text-slate-900 pt-1">{{ $student->user->name }}</h2>
            <div class="font-mono text-sm font-bold text-indigo-700">ID: {{ $student->student_no }}</div>
            <div class="text-xs text-slate-600 space-y-1 pt-2 border-t border-slate-100">
                <div><strong>Class:</strong> {{ $student->schoolClass->name }} ({{ $student->section->name }}) · <strong>Roll:</strong> {{ $student->roll }}</div>
                <div><strong>Guardian:</strong> {{ $student->guardian_name }}</div>
                <div><strong>Phone:</strong> {{ $student->guardian_phone }}</div>
                @if($student->blood_group)<div><strong>Blood Group:</strong> {{ $student->blood_group }}</div>@endif
            </div>
        </div>
        <div class="bg-slate-50 px-5 py-3 text-center text-[10px] text-slate-500 border-t border-slate-100">
            {{ $school['address'] ?? 'Dhaka, Bangladesh' }}
        </div>
    </div>

    <div class="mt-4 text-center no-print">
        <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">Print ID Card</button>
    </div>
</div>
@endsection
