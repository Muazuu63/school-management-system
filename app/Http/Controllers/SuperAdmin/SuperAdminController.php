<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Admission;
use App\Models\Employee;
use App\Models\FeeInvoice;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperAdminController extends Controller
{
    public function dashboard(): View
    {
        $dbStatus = 'Healthy';
        try {
            DB::connection()->getPdo();
        } catch (\Throwable) {
            $dbStatus = 'Error';
        }

        return view('dashboards.superadmin', [
            'stats' => [
                'users' => User::query()->count(),
                'students' => Student::query()->where('status', 'active')->count(),
                'staff' => Employee::query()->where('status', 'active')->count(),
                'pending_admissions' => Admission::query()->where('status', 'pending')->count(),
                'due_amount' => (string) (FeeInvoice::query()->where('status', '!=', 'paid')->selectRaw('coalesce(sum(amount - paid_amount), 0) as due')->value('due') ?? '0.00'),
                'db_status' => $dbStatus,
                'php_version' => PHP_VERSION,
                'laravel_version' => app()->version(),
            ],
            'recentLogs' => ActivityLog::query()->with('user:id,name,role')->latest('id')->take(10)->get(),
        ]);
    }

    public function users(): View
    {
        return view('superadmin.users', [
            'users' => User::query()->orderBy('is_active')->orderByDesc('id')->paginate(25),
            'pendingCount' => User::query()->where('is_active', false)->count(),
            'roles' => UserRole::cases(),
        ]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'login' => ['required', 'string', 'max:60', 'unique:users,login'],
            'email' => ['nullable', 'email', 'max:120', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(array_map(fn ($r) => $r->value, UserRole::cases()))],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::query()->create($data + ['is_active' => true]);
        AuditLogService::record('user.created', 'User', $user->id, "Created user {$user->login} ({$data['role']}).");

        return back()->with('ok', "User {$user->login} created.");
    }

    public function toggleUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);
        $state = $user->is_active ? 'activated' : 'deactivated';
        AuditLogService::record("user.{$state}", 'User', $user->id, "User {$user->login} {$state}.");

        return back()->with('ok', "User {$user->login} {$state}.");
    }

    public function auditLogs(): View
    {
        return view('superadmin.audit-logs', [
            'logs' => ActivityLog::query()->with('user:id,name,login,role')->latest('id')->paginate(30),
        ]);
    }

    public function settingsForm(): View
    {
        return view('superadmin.settings', [
            'settings' => Setting::allMap(),
        ]);
    }

    public function settingsUpdate(Request $request): RedirectResponse
    {
        $keys = ['school_name', 'tagline', 'eiin', 'school_code', 'address', 'phone', 'email', 'established_year', 'notice_ticker'];
        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:150'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'eiin' => ['nullable', 'string', 'max:30'],
            'school_code' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:300'],
            'phone' => ['required', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:120'],
            'established_year' => ['required', 'digits:4'],
            'notice_ticker' => ['nullable', 'string', 'max:400'],
        ]);

        foreach ($keys as $key) {
            Setting::setValue($key, $data[$key] ?? '');
        }

        AuditLogService::record('settings.updated', 'Setting', null, 'School settings updated.');

        return back()->with('ok', 'School settings saved.');
    }
}
