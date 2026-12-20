@extends('layouts.public')
@section('title', 'Create Account')

@section('content')
<div class="max-w-md mx-auto px-4 py-10 sm:py-14">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-7 sm:p-8" x-data="{ role: @js(old('role', 'student')) }">
        <div class="text-center mb-6">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-gradient-to-br from-emerald-500 to-indigo-600 text-white font-extrabold text-xl flex items-center justify-center shadow-sm">E</div>
            <h1 class="text-2xl font-bold text-slate-900 mt-4">Create Account</h1>
            <p class="text-sm text-slate-500 mt-1">
                Select your role below. Accounts require admin approval before first login.
            </p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-4 py-2.5 text-sm">
                <ul class="list-disc list-inside space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Account Type *</label>
                <select name="role" x-model="role" required
                        class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
                    @foreach($roles as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Full Name *</label>
                <input type="text" name="name" value="{{ old('name') }}" required placeholder="Enter your full name"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
            </div>

            <!-- User ID for Student, Teacher, Accountant, Librarian -->
            <div x-show="role !== 'parent'">
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">
                    <span x-text="role === 'student' ? 'Student ID *' : (role === 'teacher' ? 'Teacher ID *' : (role === 'accountant' ? 'Accountant ID *' : 'Librarian ID *'))">User ID *</span>
                </label>
                <input type="text" name="login" value="{{ old('login') }}" :required="role !== 'parent'" :disabled="role === 'parent'"
                       :placeholder="role === 'student' ? 'e.g. 2600010' : (role === 'teacher' ? 'e.g. T1010' : (role === 'accountant' ? 'e.g. ACC1010' : 'e.g. LIB1010'))"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none disabled:bg-slate-100">
            </div>

            <!-- Phone Number only for Parent / Guardian -->
            <div x-show="role === 'parent'" x-cloak>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Phone Number *</label>
                <input type="text" name="phone" value="{{ old('phone') }}" :required="role === 'parent'" :disabled="role !== 'parent'"
                       placeholder="e.g. 017XXXXXXXX"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none disabled:bg-slate-100">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Password * (min 8 chars)</label>
                <x-password-input name="password" minlength="8" placeholder="Create a strong password" autocomplete="new-password" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Confirm Password *</label>
                <x-password-input name="password_confirmation" minlength="8" placeholder="Re-enter password" autocomplete="new-password" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">Math Verification *</label>
                <div class="flex items-center gap-2.5">
                    <div class="shrink-0 min-w-[125px] text-center px-3.5 py-2.5 rounded-xl bg-slate-900 text-emerald-300 font-mono font-bold text-sm tracking-wider select-none">
                        {{ $mathQuestion }}
                    </div>
                    <input type="number" name="math_answer" required inputmode="numeric" placeholder="Answer"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
                </div>
            </div>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-sm transition shadow-sm">
                Create Account
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
            Already have an account?
            <a href="{{ route('login') }}" class="text-indigo-600 font-semibold hover:underline">Back to Login</a>
        </div>
    </div>
</div>
@endsection
