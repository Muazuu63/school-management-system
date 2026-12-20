@extends('layouts.public')
@section('title', 'Login')

@section('content')
<div class="max-w-md mx-auto px-4 py-12 sm:py-16">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-7 sm:p-8">
        <div class="text-center mb-6">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-gradient-to-br from-indigo-600 to-emerald-500 text-white font-extrabold text-xl flex items-center justify-center shadow-sm">E</div>
            <h1 class="text-2xl font-bold text-slate-900 mt-4">Login</h1>
            <p class="text-sm text-slate-500 mt-1">
                Enter your ID (or Parent phone number), password, and math answer.
            </p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-4 py-2.5 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" autocomplete="off" class="space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">1. User ID / Phone Number</label>
                <input type="text" name="login" value="{{ old('login') }}" required autofocus autocomplete="off" placeholder="ID (e.g. 2600001, T1001, admin) or Parent Phone"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">2. Password</label>
                <x-password-input name="password" placeholder="Enter your password" autocomplete="new-password" />
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">3. Math Verification</label>
                <div class="flex items-center gap-2.5">
                    <div class="shrink-0 min-w-[125px] text-center px-3.5 py-2.5 rounded-xl bg-slate-900 text-emerald-300 font-mono font-bold text-sm tracking-wider select-none">
                        {{ $mathQuestion }}
                    </div>
                    <input type="number" name="math_answer" required inputmode="numeric" autocomplete="off" placeholder="Answer"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600">
                Keep me signed in on this device
            </label>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm transition shadow-sm">
                Login
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-sm text-slate-600">
            Don't have an account?
            <a href="{{ route('register') }}" class="text-indigo-600 font-semibold hover:underline">Create Account</a>
        </div>
    </div>

    @if(app()->isLocal())
        <div class="mt-5 rounded-2xl bg-slate-900 text-slate-200 p-4 text-xs space-y-1">
            <div class="font-semibold text-emerald-400 mb-1">Local Demo Accounts (Password: <code>password</code>)</div>
            <div>Super Admin: <code>superadmin</code> · Admin: <code>admin</code></div>
            <div>Teacher: <code>T1001</code> · Accountant: <code>ACC1001</code> · Librarian: <code>LIB1001</code></div>
            <div>Student: <code>2600001</code> · Parent Phone: <code>01711000001</code></div>
        </div>
    @endif
</div>
@endsection
