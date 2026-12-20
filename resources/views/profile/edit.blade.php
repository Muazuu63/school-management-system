@extends('layouts.app')
@section('title', 'My Profile')
@section('page_title', 'My Profile')

@section('content')
<div class="grid lg:grid-cols-12 gap-6">
    <!-- Left Summary Card -->
    <div class="lg:col-span-4 space-y-5">
        <div class="erp-card p-6 text-center space-y-3">
            <div class="w-20 h-20 mx-auto rounded-full bg-gray-900 text-amber-400 font-extrabold text-3xl flex items-center justify-center ring-4 ring-amber-100">
                {{ strtoupper(substr($user->name, 0, 1)) }}
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900">{{ $user->name }}</h2>
                <div class="text-xs font-mono text-gray-500 mt-0.5">ID: {{ $user->login }}</div>
            </div>
            <div class="flex justify-center gap-2">
                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold bg-amber-50 text-amber-700 ring-1 ring-amber-200">{{ $user->roleEnum()->label() }}</span>
                <span class="px-2.5 py-0.5 rounded-md text-xs font-semibold {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' }}">
                    {{ $user->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
        </div>

        @if($user->student)
            <div class="erp-card p-5 space-y-2.5 text-sm">
                <div class="flex items-center justify-between border-b border-gray-100 pb-2">
                    <h3 class="font-semibold text-gray-900">Academic Info</h3>
                    <a href="{{ route('students.id-card', $user->student) }}" class="text-xs font-semibold text-amber-600 hover:underline">ID Card →</a>
                </div>
                <div class="flex justify-between"><span class="text-gray-500">Student ID</span><span class="font-mono font-semibold">{{ $user->student->student_no }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Class</span><span class="font-medium">{{ $user->student->schoolClass->name }} ({{ $user->student->section->name }})</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Roll</span><span class="font-semibold">{{ $user->student->roll }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Session</span><span>{{ $user->student->academicYear->name }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Guardian</span><span>{{ $user->student->guardian_name }}</span></div>
            </div>
        @endif

        @if($user->employee)
            <div class="erp-card p-5 space-y-2.5 text-sm">
                <h3 class="font-semibold text-gray-900 border-b border-gray-100 pb-2">Employment Info</h3>
                <div class="flex justify-between"><span class="text-gray-500">Employee ID</span><span class="font-mono font-semibold">{{ $user->employee->employee_no }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Designation</span><span class="font-medium">{{ $user->employee->designation }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Department</span><span>{{ $user->employee->department ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-gray-500">Joined</span><span>{{ optional($user->employee->joining_date)->format('d M Y') ?? '—' }}</span></div>
            </div>
        @endif

        @if($user->hasRole('parent') && $user->children->isNotEmpty())
            <div class="erp-card p-5 space-y-2.5 text-sm">
                <h3 class="font-semibold text-gray-900 border-b border-gray-100 pb-2">Linked Children</h3>
                @foreach($user->children as $child)
                    <div class="bg-gray-50 rounded-lg px-3 py-2">
                        <div class="font-semibold text-gray-900">{{ $child->user->name }}</div>
                        <div class="text-xs text-gray-500">{{ $child->student_no }} · {{ $child->schoolClass->name }} ({{ $child->section->name }}) · Roll {{ $child->roll }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Right Edit Cards -->
    <div class="lg:col-span-8 space-y-5">
        <div class="erp-card p-6">
            <h3 class="font-semibold text-gray-900 mb-4">Edit Profile Information</h3>
            <form action="{{ route('profile.update') }}" method="POST" class="grid sm:grid-cols-2 gap-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Full Name *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="erp-input">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">
                        Phone Number {{ $user->hasRole('parent') ? '* (Login Phone)' : '(optional)' }}
                    </label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" @if($user->hasRole('parent')) required @endif placeholder="017XXXXXXXX" class="erp-input">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Login ID (Read-Only)</label>
                    <input type="text" value="{{ $user->login }}" disabled class="erp-input bg-gray-100 text-gray-500 cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Role (Read-Only)</label>
                    <input type="text" value="{{ $user->roleEnum()->label() }}" disabled class="erp-input bg-gray-100 text-gray-500 cursor-not-allowed">
                </div>

                @if($user->student)
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Blood Group</label>
                        <input type="text" name="blood_group" value="{{ old('blood_group', $user->student->blood_group) }}" placeholder="e.g. O+" class="erp-input">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Date of Birth</label>
                        <input type="date" name="date_of_birth" value="{{ old('date_of_birth', optional($user->student->date_of_birth)->toDateString()) }}" class="erp-input">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Address</label>
                        <textarea name="address" rows="2" class="erp-input">{{ old('address', $user->student->address) }}</textarea>
                    </div>
                @endif

                <div class="sm:col-span-2 pt-2">
                    <button type="submit" class="erp-btn-primary">Save Profile Changes</button>
                </div>
            </form>
        </div>

        <div class="erp-card p-6">
            <h3 class="font-semibold text-gray-900 mb-4">Change Password</h3>
            <form action="{{ route('password.update') }}" method="POST" class="grid sm:grid-cols-3 gap-4 items-end">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Current Password</label>
                    <x-password-input name="current_password" autocomplete="current-password" class="rounded-lg border-gray-300 py-2" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">New Password (8+)</label>
                    <x-password-input name="password" minlength="8" autocomplete="new-password" class="rounded-lg border-gray-300 py-2" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-600 uppercase mb-1">Confirm Password</label>
                    <x-password-input name="password_confirmation" minlength="8" autocomplete="new-password" class="rounded-lg border-gray-300 py-2" />
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" class="erp-btn-secondary">Update Password</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
