<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function staffLoginForm(): View
    {
        return view('auth.login', ['portal' => 'staff']);
    }

    public function portalLoginForm(): View
    {
        return view('auth.login', ['portal' => 'portal']);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:200'],
            'portal' => ['required', 'in:staff,portal'],
        ]);

        $throttleKey = 'login:'.Str::lower(trim($data['login'])).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => "Too many failed attempts. Please wait {$seconds} seconds before trying again.",
            ]);
        }

        $allowedRoles = $data['portal'] === 'portal'
            ? UserRole::portalValues()
            : UserRole::staffValues();

        $attempted = Auth::attempt([
            'login' => trim($data['login']),
            'password' => $data['password'],
            'is_active' => true,
            fn ($query) => $query->whereIn('role', $allowedRoles),
        ], $request->boolean('remember'));

        if (! $attempted) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'login' => 'Invalid ID or password for this portal.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        AuditLogService::record('auth.login', 'User', Auth::id(), Auth::user()->name.' signed in ('.$data['portal'].').');

        return redirect()->intended(route(Auth::user()->dashboardRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        $portal = Auth::user()?->roleEnum()->portal() ?? 'staff';
        AuditLogService::record('auth.logout', 'User', Auth::id(), (Auth::user()?->name ?? 'User').' signed out.');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($portal === 'portal' ? 'login.portal' : 'login.staff');
    }

    public function changePasswordForm(): View
    {
        return view('auth.password');
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        AuditLogService::record('auth.password_changed', 'User', $request->user()->id, 'User updated their password.');

        return back()->with('ok', 'Password updated successfully.');
    }
}
