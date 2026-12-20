@extends('layouts.app')
@section('title', 'School Settings')
@section('page_title', 'School Configuration')

@section('content')
<div class="max-w-3xl bg-white rounded-2xl border border-slate-200 p-6">
    <form action="{{ route('superadmin.settings.update') }}" method="POST" class="grid sm:grid-cols-2 gap-4">
        @csrf
        @method('PUT')
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">School Name *</label>
            <input type="text" name="school_name" value="{{ old('school_name', $settings['school_name'] ?? '') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Tagline</label>
            <input type="text" name="tagline" value="{{ old('tagline', $settings['tagline'] ?? '') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">EIIN</label>
            <input type="text" name="eiin" value="{{ old('eiin', $settings['eiin'] ?? '') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">School Code</label>
            <input type="text" name="school_code" value="{{ old('school_code', $settings['school_code'] ?? '') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Phone *</label>
            <input type="text" name="phone" value="{{ old('phone', $settings['phone'] ?? '') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Email *</label>
            <input type="email" name="email" value="{{ old('email', $settings['email'] ?? '') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Established Year *</label>
            <input type="text" name="established_year" value="{{ old('established_year', $settings['established_year'] ?? '1998') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Address *</label>
            <input type="text" name="address" value="{{ old('address', $settings['address'] ?? '') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div class="sm:col-span-2">
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Home Notice Ticker</label>
            <input type="text" name="notice_ticker" value="{{ old('notice_ticker', $settings['notice_ticker'] ?? '') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        </div>
        <div class="sm:col-span-2 pt-2">
            <button class="px-6 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">Save Settings</button>
        </div>
    </form>
</div>
@endsection
