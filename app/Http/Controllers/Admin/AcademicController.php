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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        TeacherAssignment::query()->create([
            'academic_year_id' => $year->id,
            'employee_id' => $data['employee_id'],
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
            'subject_id' => $data['subject_id'] ?? null,
            'is_class_teacher' => $request->boolean('is_class_teacher'),
        ]);

        return back()->with('ok', 'Teacher assignment saved.');
    }
}
