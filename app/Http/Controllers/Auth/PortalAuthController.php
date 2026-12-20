<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\MathChallengeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public const SELF_REGISTER_ROLES = [
        'student' => 'Student',
        'parent' => 'Parent / Guardian',
        'teacher' => 'Teacher',
        'accountant' => 'Accountant',
        'librarian' => 'Librarian',
    ];

    public function loginForm(Request $request, MathChallengeService $math): View
    {
        return view('auth.login', [
            'mathQuestion' => $math->generate($request),
        ]);
    }

    public function registerForm(): View
    {
        return view('auth.register', [
            'roles' => self::SELF_REGISTER_ROLES,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(self::SELF_REGISTER_ROLES))],
            'name' => ['required', 'string', 'max:120'],
            'phone' => [
                $request->input('role') === 'parent' ? 'required' : 'nullable',
                'string',
                'max:30',
            ],
            'email' => ['nullable', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'role.in' => 'Invalid account type selected.',
            'phone.required' => 'Phone number is required for Parent / Guardian accounts.',
        ]);

        if ($data['role'] === 'parent') {
            $phoneTaken = User::query()
                ->where('role', UserRole::Parent->value)
                ->where('phone', trim((string) $data['phone']))
                ->exists();

            if ($phoneTaken) {
                throw ValidationException::withMessages([
                    'phone' => 'A parent account with this phone number already exists.',
                ]);
            }
        }

        $loginId = $this->generateLoginId($data['role']);

        $user = User::query()->create([
            'name' => trim($data['name']),
            'login' => $loginId,
            'phone' => isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null,
            'email' => isset($data['email']) && trim($data['email']) !== '' ? trim($data['email']) : null,
            'role' => $data['role'],
            'is_active' => false, // Requires Super Admin approval before sign-in
            'password' => $data['password'],
        ]);

        AuditLogService::record(
            'auth.register_requested',
            'User',
            $user->id,
            "New {$data['role']} account requested: {$user->name} (ID: {$loginId})."
        );

        $loginHint = $data['role'] === 'parent'
            ? "Phone: {$user->phone} (or ID: {$loginId})"
            : "Login ID: {$loginId}";

        return redirect()
            ->route('login')
            ->with('ok', "Account request submitted! Your {$loginHint}. An administrator will activate your account shortly.");
    }

    public function login(Request $request, MathChallengeService $math): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'max:200'],
            'math_answer' => ['required', 'integer'],
        ], [
            'login.required' => 'Please enter your User ID or Phone Number.',
            'math_answer.required' => 'Please solve the math verification question.',
            'math_answer.integer' => 'Math answer must be a whole number.',
        ]);

        $identifier = trim($data['login']);
        $throttleKey = 'login:'.Str::lower($identifier).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'login' => "Too many failed attempts. Please wait {$seconds} seconds before trying again.",
            ]);
        }

        if (! $math->verify($request, (string) $data['math_answer'])) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'math_answer' => 'Incorrect math answer. Please solve the new question.',
            ]);
        }

        // Match by login ID (all roles) OR by phone number (parent accounts)
        $user = User::query()
            ->where(function ($query) use ($identifier) {
                $query->where('login', $identifier)
                    ->orWhere(function ($q) use ($identifier) {
                        $q->where('role', UserRole::Parent->value)
                            ->where('phone', $identifier);
                    });
            })
            ->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'login' => 'Invalid ID / phone number or password.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'login' => 'Your account is pending admin approval or currently inactive.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        AuditLogService::record('auth.login', 'User', $user->id, "{$user->name} signed in ({$user->roleValue()}).");

        return redirect()->intended(route($user->dashboardRoute()));
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLogService::record('auth.logout', 'User', Auth::id(), (Auth::user()?->name ?? 'User').' signed out.');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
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

    private function generateLoginId(string $role): string
    {
        $prefix = match ($role) {
            'student' => now()->format('y'),
            'parent' => 'P',
            'teacher' => 'T',
            'accountant' => 'ACC',
            'librarian' => 'LIB',
            default => 'U',
        };

        do {
            $candidate = $prefix.str_pad((string) random_int(10000, 99999), 5, '0', STR_PAD_LEFT);
        } while (User::query()->where('login', $candidate)->exists());

        return $candidate;
    }
}
