@extends('layouts.public')
@section('title', $portal === 'portal' ? 'Student & Parent Login' : 'Staff Login')

@section('content')
<div class="max-w-md mx-auto px-4 py-12 sm:py-16">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-7 sm:p-8">
        <div class="text-center mb-6">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold {{ $portal === 'portal' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                {{ $portal === 'portal' ? 'Student & Parent Portal' : 'Staff & Admin Portal' }}
            </span>
            <h1 class="text-2xl font-bold text-slate-900 mt-3">Sign in to your account</h1>
            <p class="text-sm text-slate-500 mt-1">
                {{ $portal === 'portal' ? 'Use your Student ID or Parent ID to continue.' : 'Use your Employee / Admin ID to continue.' }}
            </p>
        </div>

        @if($errors->any())
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 px-4 py-2.5 text-sm">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login.submit') }}" method="POST" class="space-y-4"
              x-data="{
                  question: @js($mathQuestion),
                  loading: false,
                  async refreshMath() {
                      this.loading = true;
                      try {
                          const res = await fetch(@js(route('login.math')), { headers: { 'Accept': 'application/json' } });
                          if (res.ok) {
                              const data = await res.json();
                              this.question = data.question;
                          }
                      } finally {
                          this.loading = false;
                      }
                  }
              }">
            @csrf
            <input type="hidden" name="portal" value="{{ $portal }}">

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">1. User ID</label>
                <input type="text" name="login" value="{{ old('login') }}" required autofocus placeholder="{{ $portal === 'portal' ? 'e.g. 2600001 or P1001' : 'e.g. admin or T1001' }}"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1.5">2. Password</label>
                <input type="password" name="password" required placeholder="••••••••"
                       class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">3. Math Verification</label>
                    <button type="button" @click="refreshMath()" :disabled="loading"
                            class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 disabled:opacity-50">
                        <span x-show="!loading">↻ New Question</span>
                        <span x-show="loading" x-cloak>Loading...</span>
                    </button>
                </div>
                <div class="flex items-center gap-2.5">
                    <div class="shrink-0 min-w-[125px] text-center px-3.5 py-2.5 rounded-xl bg-slate-900 text-emerald-300 font-mono font-bold text-sm tracking-wider select-none"
                         x-text="question">
                        {{ $mathQuestion }}
                    </div>
                    <input type="number" name="math_answer" required inputmode="numeric" placeholder="Answer"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 outline-none">
                </div>
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600">
                Keep me signed in on this device
            </label>

            <button type="submit" class="w-full py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm transition shadow-sm">
                Sign In
            </button>
        </form>

        <div class="mt-6 pt-5 border-t border-slate-100 text-center text-xs text-slate-500">
            @if($portal === 'portal')
                Are you a teacher or administrator? <a href="{{ route('login.staff') }}" class="text-indigo-600 font-semibold hover:underline">Go to Staff Login</a>
            @else
                Student or parent? <a href="{{ route('login.portal') }}" class="text-emerald-600 font-semibold hover:underline">Go to Student/Parent Login</a>
            @endif
        </div>
    </div>

    @if(app()->isLocal())
        <div class="mt-5 rounded-2xl bg-slate-900 text-slate-200 p-4 text-xs space-y-1.5">
            <div class="font-semibold text-emerald-400">Local Demo Accounts (Dev Only):</div>
            @if($portal === 'portal')
                <div>Student: <code>2600001</code> / <code>password</code></div>
                <div>Parent: <code>P1001</code> / <code>password</code></div>
            @else
                <div>Super Admin: <code>superadmin</code> / <code>password</code></div>
                <div>Admin: <code>admin</code> / <code>password</code></div>
                <div>Teacher: <code>T1001</code> / <code>password</code></div>
                <div>Accountant: <code>ACC1001</code> / <code>password</code></div>
                <div>Librarian: <code>LIB1001</code> / <code>password</code></div>
            @endif
        </div>
    @endif
</div>
@endsection
