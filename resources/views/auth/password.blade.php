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
            <x-password-input name="current_password" autocomplete="current-password" />
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">New Password (min 8 chars)</label>
            <x-password-input name="password" minlength="8" autocomplete="new-password" />
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-600 uppercase mb-1">Confirm New Password</label>
            <x-password-input name="password_confirmation" minlength="8" autocomplete="new-password" />
        </div>
        <button class="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700">Update Password</button>
    </form>
</div>
@endsection
