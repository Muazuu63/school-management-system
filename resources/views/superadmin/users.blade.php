@extends('layouts.app')
@section('title', 'Users & Roles')
@section('page_title', 'Users & Role Management')

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 p-5">
    <h2 class="font-bold text-slate-900 mb-3">Create User Account</h2>
    <form action="{{ route('superadmin.users.store') }}" method="POST" class="grid sm:grid-cols-3 lg:grid-cols-6 gap-3">
        @csrf
        <input type="text" name="name" required placeholder="Full Name" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="text" name="login" required placeholder="Login ID" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <input type="email" name="email" placeholder="Email (opt)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <select name="role" required class="rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
            @foreach($roles as $role)
                <option value="{{ $role->value }}">{{ $role->label() }}</option>
            @endforeach
        </select>
        <input type="password" name="password" required minlength="8" placeholder="Password (8+)" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
        <button class="rounded-xl bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 px-4 py-2">Create User</button>
    </form>
</div>

<div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
    @if(($pendingCount ?? 0) > 0)
        <div class="px-4 py-3 bg-amber-50 border-b border-amber-200 text-xs font-semibold text-amber-800">
            {{ $pendingCount }} account(s) are currently inactive / pending approval — listed first below.
        </div>
    @endif
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr><th class="text-left px-4 py-3">Name</th><th class="text-left px-4 py-3">Login ID</th><th class="text-left px-4 py-3">Role</th><th class="text-center px-4 py-3">Status</th><th class="text-right px-4 py-3">Action</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($users as $u)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-900">{{ $u->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $u->login }}</td>
                        <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700">{{ $u->roleEnum()->label() }}</span></td>
                        <td class="px-4 py-3 text-center">
                            <span class="px-2 py-0.5 rounded-full text-xs font-semibold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                {{ $u->is_active ? 'Active' : 'Disabled' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if($u->id !== auth()->id())
                                <form action="{{ route('superadmin.users.toggle', $u) }}" method="POST">@csrf
                                    <button class="text-xs font-semibold {{ $u->is_active ? 'text-rose-600 hover:underline' : 'text-emerald-600 hover:underline' }}">
                                        {{ $u->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-slate-400">Current</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-4">{{ $users->links() }}</div>
</div>
@endsection
