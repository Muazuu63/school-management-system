@extends('layouts.app')
@section('title', 'Users & Roles')
@section('page_title', 'Users & Role Management')

@section('content')
<div class="erp-card p-5">
    <h2 class="font-semibold text-gray-900 text-sm mb-3">Create User Account</h2>
    <form action="{{ route('superadmin.users.store') }}" method="POST" autocomplete="off" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3">
        @csrf
        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Full Name" autocomplete="off" class="erp-input">
        <input type="text" name="login" value="{{ old('login') }}" required placeholder="Login ID" autocomplete="off" readonly onfocus="this.removeAttribute('readonly')" class="erp-input">
        <select name="role" required class="erp-input">
            @foreach($roles as $role)
                <option value="{{ $role->value }}" @selected(old('role') === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        <x-password-input name="password" minlength="8" placeholder="Password (8+)" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="rounded-lg border-gray-300 py-2" />
        <x-password-input name="password_confirmation" minlength="8" placeholder="Confirm Password" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" class="rounded-lg border-gray-300 py-2" />
        <button class="erp-btn-primary">Create User</button>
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
