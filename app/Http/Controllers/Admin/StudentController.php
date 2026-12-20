<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SequenceNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $students = Student::query()
            ->with(['user:id,name,login,is_active', 'schoolClass:id,name', 'section:id,name', 'parentUser:id,name,login'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.trim($request->string('q')->toString()).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('student_no', 'like', $term)
                        ->orWhere('guardian_phone', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->when($request->filled('class_id'), fn ($q) => $q->where('school_class_id', $request->integer('class_id')))
            ->orderBy('school_class_id')
            ->orderBy('section_id')
            ->orderBy('roll')
            ->paginate(20)
            ->withQueryString();

        return view('admin.students', [
            'students' => $students,
            'classes' => SchoolClass::query()->with('sections')->orderBy('sort_order')->get(),
            'parents' => User::query()->where('role', 'parent')->orderBy('name')->get(['id', 'name', 'login']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'section_id' => ['required', 'exists:sections,id'],
            'roll' => ['required', 'integer', 'min:1'],
            'guardian_name' => ['required', 'string', 'max:120'],
            'guardian_phone' => ['required', 'string', 'max:30'],
            'parent_user_id' => ['nullable', 'exists:users,id'],
            'gender' => ['nullable', 'in:male,female,other'],
            'blood_group' => ['nullable', 'string', 'max:10'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:400'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        $year = AcademicYear::current();
        if (! $year) {
            return back()->with('error', 'Create an active academic year first.');
        }

        $existsRoll = Student::query()
            ->where('academic_year_id', $year->id)
            ->where('school_class_id', $section->school_class_id)
            ->where('section_id', $section->id)
            ->where('roll', $data['roll'])
            ->exists();

        if ($existsRoll) {
            return back()->with('error', "Roll {$data['roll']} is already assigned in that section.");
        }

        $student = DB::transaction(function () use ($data, $section, $year) {
            $studentNo = SequenceNumberService::nextStudentNo($year->name);

            $user = User::query()->create([
                'name' => $data['name'],
                'login' => $studentNo,
                'phone' => $data['guardian_phone'],
                'role' => 'student',
                'is_active' => true,
                'password' => $data['password'],
            ]);

            $student = Student::query()->create([
                'user_id' => $user->id,
                'parent_user_id' => $data['parent_user_id'] ?? null,
                'student_no' => $studentNo,
                'academic_year_id' => $year->id,
                'school_class_id' => $section->school_class_id,
                'section_id' => $section->id,
                'roll' => $data['roll'],
                'guardian_name' => $data['guardian_name'],
                'guardian_phone' => $data['guardian_phone'],
                'gender' => $data['gender'] ?? null,
                'blood_group' => $data['blood_group'] ?? null,
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'address' => $data['address'] ?? null,
                'admitted_on' => today()->toDateString(),
                'status' => 'active',
            ]);

            AuditLogService::record('student.created', 'Student', $student->id, "Enrolled {$user->name} ({$studentNo}).");

            return $student;
        });

        return back()->with('ok', "Student created! Login ID: {$student->student_no}");
    }

    public function idCard(Student $student): View
    {
        $student->load(['user', 'schoolClass', 'section', 'academicYear']);

        return view('shared.id-card', [
            'student' => $student,
            'school' => Setting::allMap(),
        ]);
    }

    public function toggleStatus(Student $student): RedirectResponse
    {
        $next = $student->status === 'active' ? 'inactive' : 'active';
        $student->update(['status' => $next]);
        $student->user()->update(['is_active' => $next === 'active']);

        AuditLogService::record('student.status_changed', 'Student', $student->id, "Student {$student->student_no} set to {$next}.");

        return back()->with('ok', "Student status updated to {$next}.");
    }
}
