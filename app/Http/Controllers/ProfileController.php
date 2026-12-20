<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load([
            'student.schoolClass:id,name',
            'student.section:id,name',
            'student.academicYear:id,name',
            'employee',
            'children.user:id,name',
            'children.schoolClass:id,name',
            'children.section:id,name',
        ]);

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isParent = $user->hasRole(UserRole::Parent->value);
        $isStudent = $user->hasRole(UserRole::Student->value);

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => [$isParent ? 'required' : 'nullable', 'string', 'max:30'],
        ];

        if ($isStudent) {
            $rules['blood_group'] = ['nullable', 'string', 'max:10'];
            $rules['date_of_birth'] = ['nullable', 'date', 'before:today'];
            $rules['address'] = ['nullable', 'string', 'max:500'];
        }

        $data = $request->validate($rules, [
            'phone.required' => 'Phone number is required because it is used for Parent login.',
        ]);

        $phone = isset($data['phone']) && trim($data['phone']) !== '' ? trim($data['phone']) : null;

        if ($isParent && $phone !== null) {
            $taken = User::query()
                ->where('role', UserRole::Parent->value)
                ->where('phone', $phone)
                ->where('id', '!=', $user->id)
                ->exists();

            if ($taken) {
                throw ValidationException::withMessages([
                    'phone' => 'Another parent account is already using this phone number.',
                ]);
            }
        }

        // Only allow safe self-editable columns (never role, login, is_active, salary, class, roll)
        $user->update([
            'name' => trim($data['name']),
            'phone' => $phone,
        ]);

        if ($isStudent && $user->student) {
            $user->student->update([
                'blood_group' => $data['blood_group'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'address' => $data['address'] ?? null,
            ]);
        }

        if ($user->employee && $phone !== null) {
            $user->employee->update(['phone' => $phone]);
        }

        AuditLogService::record('profile.updated', 'User', $user->id, "{$user->name} updated their profile.");

        return back()->with('ok', 'Your profile has been updated.');
    }
}
