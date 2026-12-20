@extends('layouts.app')
@section('title', 'Change Password')
@section('page_title', 'Change Password')

@section('content')
<div class="max-w-lg bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Current Password</label>
            <input type="password" name="current_password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">New Password (min 8 chars)</label>
            <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Confirm New Password</label>
            <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
        </div>
        <button class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">Update Password</button>
    </form>
</div>
@endsection
