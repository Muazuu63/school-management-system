<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function index(Request $request): View
    {
        $years = AcademicYear::query()->orderByDesc('starts_on')->get();
        $sections = Section::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get();
        $selectedSection = $request->filled('section_id')
            ? Section::query()->with('schoolClass:id,name')->findOrFail($request->integer('section_id'))
            : null;

        $students = $selectedSection
            ? Student::query()
                ->with(['user:id,name', 'academicYear:id,name', 'enrollments.schoolClass:id,name', 'enrollments.section:id,name', 'enrollments.academicYear:id,name'])
                ->where('section_id', $selectedSection->id)
                ->where('status', 'active')
                ->orderBy('roll')
                ->get()
            : collect();

        $history = StudentEnrollment::query()
            ->with(['student.user:id,name', 'academicYear:id,name', 'schoolClass:id,name', 'section:id,name'])
            ->latest('id')
            ->take(25)
            ->get();

        return view('admin.promotions', [
            'years' => $years,
            'sections' => $sections,
            'selectedSection' => $selectedSection,
            'students' => $students,
            'history' => $history,
            'isReadOnly' => $request->user()->hasRole('super_admin'),
        ]);
    }

    public function promote(Request $request): RedirectResponse
    {
        abort_if($request->user()->hasRole('super_admin'), 403, 'Super Admin has read-only access to student promotions.');

        $data = $request->validate([
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => ['integer', 'exists:students,id'],
            'target_year_id' => ['required', 'exists:academic_years,id'],
            'target_section_id' => ['required', 'exists:sections,id'],
            'action' => ['required', 'in:promoted,repeated,transferred'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $targetSection = Section::query()->with('schoolClass:id,name')->findOrFail($data['target_section_id']);
        $targetYear = AcademicYear::query()->findOrFail($data['target_year_id']);

        $count = DB::transaction(function () use ($data, $targetSection, $targetYear) {
            $nextRoll = ((int) Student::query()
                ->where('academic_year_id', $targetYear->id)
                ->where('section_id', $targetSection->id)
                ->max('roll')) + 1;

            $moved = 0;
            $students = Student::query()
                ->whereIn('id', $data['student_ids'])
                ->where('status', 'active')
                ->orderBy('roll')
                ->get();

            foreach ($students as $student) {
                if ((int) $student->section_id === (int) $targetSection->id && (int) $student->academic_year_id === (int) $targetYear->id) {
                    continue;
                }

                // Close active enrollment history row
                StudentEnrollment::query()
                    ->where('student_id', $student->id)
                    ->where('status', 'active')
                    ->update([
                        'status' => $data['action'],
                        'ended_on' => today()->toDateString(),
                        'remarks' => $data['remarks'] ?? ucfirst($data['action'])." to {$targetSection->schoolClass->name} - {$targetSection->name}",
                    ]);

                $roll = $nextRoll++;

                // Open new active enrollment
                StudentEnrollment::query()->create([
                    'student_id' => $student->id,
                    'academic_year_id' => $targetYear->id,
                    'school_class_id' => $targetSection->school_class_id,
                    'section_id' => $targetSection->id,
                    'roll' => $roll,
                    'status' => 'active',
                    'started_on' => today()->toDateString(),
                    'remarks' => $data['remarks'] ?? null,
                ]);

                // Sync current snapshot on student
                $student->update([
                    'academic_year_id' => $targetYear->id,
                    'school_class_id' => $targetSection->school_class_id,
                    'section_id' => $targetSection->id,
                    'roll' => $roll,
                ]);

                $moved++;
            }

            AuditLogService::record(
                'student.'.$data['action'],
                'Section',
                $targetSection->id,
                ucfirst($data['action'])." {$moved} student(s) into {$targetSection->schoolClass->name} - {$targetSection->name} ({$targetYear->name})."
            );

            return $moved;
        });

        DataBackupService::snapshotSafe('promotion_'.$data['action']);

        return back()->with('ok', ucfirst($data['action'])." {$count} student(s) successfully. Enrollment history preserved.");
    }
}
