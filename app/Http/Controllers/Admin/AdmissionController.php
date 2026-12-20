<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Admission;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\SequenceNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdmissionController extends Controller
{
    public function index(Request $request): View
    {
        $admissions = Admission::query()
            ->with(['appliedClass.sections', 'createdStudent:id,student_no'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.admissions', [
            'admissions' => $admissions,
            'sections' => Section::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get(),
        ]);
    }

    public function approve(Request $request, Admission $admission): RedirectResponse
    {
        if ($admission->status !== 'pending') {
            return back()->with('error', 'This application has already been reviewed.');
        }

        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'notes' => ['nullable', 'string', 'max:400'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        $year = AcademicYear::current();
        if (! $year) {
            return back()->with('error', 'No active academic year configured.');
        }

        $tempPassword = Str::random(10);

        $student = DB::transaction(function () use ($admission, $section, $year, $data, $tempPassword, $request) {
            $studentNo = SequenceNumberService::nextStudentNo($year->name);
            $nextRoll = (int) Student::query()
                ->where('academic_year_id', $year->id)
                ->where('school_class_id', $section->school_class_id)
                ->where('section_id', $section->id)
                ->max('roll') + 1;

            $user = User::query()->create([
                'name' => $admission->student_name,
                'login' => $studentNo,
                'email' => $admission->email,
                'phone' => $admission->guardian_phone,
                'role' => 'student',
                'is_active' => true,
                'password' => $tempPassword,
            ]);

            $student = Student::query()->create([
                'user_id' => $user->id,
                'student_no' => $studentNo,
                'academic_year_id' => $year->id,
                'school_class_id' => $section->school_class_id,
                'section_id' => $section->id,
                'roll' => $nextRoll,
                'guardian_name' => $admission->guardian_name,
                'guardian_phone' => $admission->guardian_phone,
                'date_of_birth' => $admission->date_of_birth,
                'gender' => $admission->gender,
                'address' => $admission->address,
                'admitted_on' => today()->toDateString(),
                'status' => 'active',
            ]);

            $admission->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'notes' => $data['notes'] ?? null,
                'created_student_id' => $student->id,
            ]);

            AuditLogService::record('admission.approved', 'Admission', $admission->id, "Approved {$admission->application_no} -> Student ID {$studentNo}.");

            return $student;
        });

        return back()->with('ok', "Approved! Student ID: {$student->student_no} (Roll {$student->roll}). Temporary password: {$tempPassword}");
    }

    public function reject(Request $request, Admission $admission): RedirectResponse
    {
        if ($admission->status !== 'pending') {
            return back()->with('error', 'This application has already been reviewed.');
        }

        $admission->update([
            'status' => 'rejected',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'notes' => $request->input('notes'),
        ]);

        AuditLogService::record('admission.rejected', 'Admission', $admission->id, "Rejected {$admission->application_no}.");

        return back()->with('ok', 'Application rejected.');
    }
}
