<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AcademicController extends Controller
{
    public function index(): View
    {
        return view('admin.academics', [
            'years' => AcademicYear::query()->orderByDesc('starts_on')->get(),
            'classes' => SchoolClass::query()->with(['sections', 'subjects'])->orderBy('sort_order')->get(),
        ]);
    }

    public function staff(): View
    {
        return view('admin.staff', [
            'classes' => SchoolClass::query()->with(['sections', 'subjects'])->orderBy('sort_order')->get(),
            'employees' => Employee::query()->with('user:id,name,login,role,is_active')->orderBy('employee_no')->get(),
            'assignments' => TeacherAssignment::query()
                ->with(['employee.user:id,name', 'schoolClass:id,name', 'section:id,name', 'subject:id,name'])
                ->latest()
                ->get(),
        ]);
    }

    public function storeClass(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', 'unique:school_classes,name'],
            'numeric_level' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        SchoolClass::query()->create($data + ['sort_order' => $data['numeric_level']]);

        return back()->with('ok', 'Class created.');
    }

    public function storeSection(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'name' => ['required', 'string', 'max:40'],
            'room' => ['nullable', 'string', 'max:40'],
            'capacity' => ['required', 'integer', 'min:1', 'max:200'],
        ]);

        Section::query()->firstOrCreate(
            ['school_class_id' => $data['school_class_id'], 'name' => $data['name']],
            ['room' => $data['room'] ?? null, 'capacity' => $data['capacity']]
        );

        return back()->with('ok', 'Section saved.');
    }

    public function storeSubject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'name' => ['required', 'string', 'max:80'],
            'code' => ['required', 'string', 'max:30'],
            'full_marks' => ['required', 'numeric', 'min:10', 'max:500'],
            'pass_marks' => ['required', 'numeric', 'min:1', 'lte:full_marks'],
        ]);

        Subject::query()->create($data);

        return back()->with('ok', 'Subject added.');
    }

    public function storeTeacher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'employee_no' => ['required', 'string', 'max:30', 'unique:employees,employee_no'],
            'designation' => ['required', 'string', 'max:80'],
            'department' => ['nullable', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:30'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'role' => ['required', 'in:teacher,accountant,librarian,admin'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        DB::transaction(function () use ($data) {
            $user = User::query()->create([
                'name' => $data['name'],
                'login' => $data['employee_no'],
                'phone' => $data['phone'],
                'role' => $data['role'],
                'is_active' => true,
                'password' => $data['password'],
            ]);

            $employee = Employee::query()->create([
                'user_id' => $user->id,
                'employee_no' => $data['employee_no'],
                'designation' => $data['designation'],
                'department' => $data['department'] ?? null,
                'phone' => $data['phone'],
                'joining_date' => today()->toDateString(),
                'basic_salary' => bcadd((string) $data['basic_salary'], '0', 2),
                'status' => 'active',
            ]);

            AuditLogService::record('staff.created', 'Employee', $employee->id, "Added staff {$user->name} ({$data['employee_no']}).");
        });

        return back()->with('ok', "Staff added! Login ID: {$data['employee_no']}");
    }

    public function assignTeacher(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['nullable', 'exists:subjects,id'],
            'is_class_teacher' => ['nullable', 'boolean'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        $year = AcademicYear::current();

        $subjectId = $data['subject_id'] ?? null;
        if ($subjectId) {
            $belongs = Subject::query()
                ->where('id', $subjectId)
                ->where('school_class_id', $section->school_class_id)
                ->exists();
            if (! $belongs) {
                return back()->with('error', 'Selected subject does not belong to the chosen class.');
            }
        }

        TeacherAssignment::query()->create([
            'academic_year_id' => $year->id,
            'employee_id' => $data['employee_id'],
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
            'subject_id' => $subjectId,
            'is_class_teacher' => $request->boolean('is_class_teacher'),
        ]);

        return back()->with('ok', 'Teacher assignment saved.');
    }

    public function updateStaff(Request $request, Employee $employee): RedirectResponse
    {
        $employee->loadMissing('user');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'employee_no' => ['required', 'string', 'max:30', Rule::unique('employees', 'employee_no')->ignore($employee->id)],
            'designation' => ['required', 'string', 'max:80'],
            'department' => ['nullable', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:30'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'role' => ['required', 'in:teacher,accountant,librarian,admin'],
            'status' => ['required', 'in:active,inactive'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $loginConflict = User::query()
            ->where('login', $data['employee_no'])
            ->where('id', '!=', $employee->user_id)
            ->exists();
        if ($loginConflict) {
            return back()->with('error', "Login ID {$data['employee_no']} is already used by another account.");
        }

        DB::transaction(function () use ($employee, $data) {
            $userPayload = [
                'name' => trim($data['name']),
                'login' => trim($data['employee_no']),
                'phone' => trim($data['phone']),
                'role' => $data['role'],
                'is_active' => $data['status'] === 'active',
            ];
            if (! empty($data['password'])) {
                $userPayload['password'] = $data['password'];
            }
            $employee->user()->update($userPayload);

            $employee->update([
                'employee_no' => trim($data['employee_no']),
                'designation' => trim($data['designation']),
                'department' => isset($data['department']) && trim((string) $data['department']) !== '' ? trim((string) $data['department']) : null,
                'phone' => trim($data['phone']),
                'basic_salary' => bcadd((string) $data['basic_salary'], '0', 2),
                'status' => $data['status'],
            ]);

            AuditLogService::record('staff.updated', 'Employee', $employee->id, "Updated staff {$data['name']} ({$data['employee_no']}).");
        });

        DataBackupService::snapshotSafe('staff_updated');

        return back()->with('ok', "Staff updated: {$data['name']} ({$data['employee_no']}).");
    }

    public function destroyStaff(Request $request, Employee $employee): RedirectResponse
    {
        if ($employee->user_id === $request->user()->id) {
            return back()->with('error', 'You cannot remove your own currently logged-in account.');
        }

        $payrollCount = DB::table('payrolls')->where('employee_id', $employee->id)->count();
        if ($payrollCount > 0) {
            return back()->with('error', "Cannot delete {$employee->employee_no} because {$payrollCount} payroll record(s) exist. Set status to Inactive instead.");
        }

        $employee->loadMissing('user');
        $label = ($employee->user?->name ?? 'Staff')." ({$employee->employee_no})";
        $userId = $employee->user_id;
        $adminId = $request->user()->id;

        DataBackupService::snapshotSafe('before_remove_staff');

        $preservedCount = 0;

        DB::transaction(function () use ($employee, $userId, $adminId, $label, &$preservedCount) {
            DB::table('teacher_assignments')->where('employee_id', $employee->id)->delete();
            DB::table('timetables')->where('employee_id', $employee->id)->delete();
            DB::table('homeworks')->where('teacher_id', $employee->id)->update(['teacher_id' => null]);

            if ($userId) {
                // Reassign restrictOnDelete historical attribution to the deleting admin so student records are never lost
                $restrictTables = [
                    'attendances' => 'marked_by',
                    'marks' => 'entered_by',
                    'fee_payments' => 'received_by',
                    'book_issues' => 'issued_by',
                    'notices' => 'created_by',
                ];
                foreach ($restrictTables as $table => $column) {
                    $preservedCount += DB::table($table)->where($column, $userId)->update([$column => $adminId]);
                }

                // Nullify optional references
                $nullTables = [
                    'marks' => 'reviewed_by',
                    'admissions' => 'reviewed_by',
                    'activity_logs' => 'user_id',
                    'certificates' => 'issued_by',
                    'homework_submissions' => 'graded_by',
                    'leave_requests' => 'reviewed_by',
                    'payrolls' => 'processed_by',
                    'mark_revisions' => 'changed_by',
                ];
                foreach ($nullTables as $table => $column) {
                    DB::table($table)->where($column, $userId)->update([$column => null]);
                }

                // Cascade-like cleanup for user's own leave requests
                DB::table('leave_requests')->where('user_id', $userId)->delete();
            }

            $employee->delete();

            if ($userId) {
                User::query()
                    ->where('id', $userId)
                    ->whereNotIn('role', ['super_admin', 'student', 'parent'])
                    ->delete();
            }

            AuditLogService::record(
                'staff.deleted',
                'Employee',
                $employee->id,
                "Removed staff {$label}." . ($preservedCount > 0 ? " Preserved {$preservedCount} historical record(s) under Admin." : '')
            );
        });

        DataBackupService::snapshotSafe('after_remove_staff');

        $note = $preservedCount > 0 ? " ({$preservedCount} historical record(s) safely preserved.)" : '';

        return back()->with('ok', "Removed staff {$label}.{$note} Auto-backup saved in school_data/backups/.");
    }

    public function destroyAssignment(TeacherAssignment $assignment): RedirectResponse
    {
        $assignment->delete();
        AuditLogService::record('assignment.deleted', 'TeacherAssignment', $assignment->id, 'Removed teacher class/subject assignment.');

        return back()->with('ok', 'Assignment removed.');
    }
}
