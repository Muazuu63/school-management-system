<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BulkClassImportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('teacher'), 403, 'Only teachers can import classes and student rosters.');

        $teacher = $user->employee;
        abort_unless($teacher !== null, 403, 'Teacher profile not linked to this account.');

        $data = $request->validate([
            'class_name' => ['required', 'string', 'max:60'],
            'section_name' => ['required', 'string', 'max:40'],
            'allow_transfer' => ['nullable', 'boolean'],
            'students' => ['required', 'array', 'min:1'],
            'students.*.name' => ['required', 'string', 'max:120'],
            'students.*.student_no' => ['required', 'string', 'max:30'],
        ], [
            'students.required' => 'Add at least one valid student row before saving.',
            'students.*.name.required' => 'Every student row must have a name.',
            'students.*.student_no.required' => 'Every student row must have a Student ID.',
        ]);

        $allowTransfer = (bool) ($data['allow_transfer'] ?? false);

        $rawClassName = trim($data['class_name']);
        $className = preg_match('/^\d{1,2}$/', $rawClassName)
            ? 'Class '.(int) $rawClassName
            : $rawClassName;

        $rawSectionName = trim($data['section_name']);
        $sectionName = ($rawSectionName === '' || strcasecmp($rawSectionName, 'none') === 0)
            ? 'None'
            : $rawSectionName;

        // Normalize and check for duplicate student IDs inside this submission
        $normalizedRows = [];
        $seenIds = [];
        foreach ($data['students'] as $row) {
            $name = trim($row['name']);
            $studentNo = trim($row['student_no']);

            if ($name === '' || $studentNo === '') {
                continue;
            }

            $key = Str::lower($studentNo);
            if (isset($seenIds[$key])) {
                throw ValidationException::withMessages([
                    'students' => "Duplicate Student ID found in list: {$studentNo}.",
                ]);
            }
            $seenIds[$key] = true;

            $normalizedRows[] = [
                'name' => $name,
                'student_no' => $studentNo,
            ];
        }

        if (empty($normalizedRows)) {
            throw ValidationException::withMessages([
                'students' => 'Please provide at least one student with Name and ID.',
            ]);
        }

        $year = AcademicYear::current();
        if (! $year) {
            return back()->with('error', 'No active academic year found. Please ask Admin to create one first.');
        }

        [$section, $createdCount, $updatedCount] = DB::transaction(function () use ($className, $sectionName, $normalizedRows, $year, $teacher, $allowTransfer) {
            $numericLevel = 1;
            if (preg_match('/(\d+)/', $className, $m)) {
                $numericLevel = max(1, min(12, (int) $m[1]));
            } else {
                $numericLevel = min(12, ((int) SchoolClass::query()->max('numeric_level')) + 1);
            }

            $schoolClass = SchoolClass::query()->firstOrCreate(
                ['name' => $className],
                ['numeric_level' => $numericLevel, 'sort_order' => $numericLevel]
            );

            $section = Section::query()->firstOrCreate(
                ['school_class_id' => $schoolClass->id, 'name' => $sectionName],
                ['capacity' => max(40, count($normalizedRows))]
            );

            // Auto-assign current teacher to this class section as class teacher
            TeacherAssignment::query()->firstOrCreate(
                [
                    'academic_year_id' => $year->id,
                    'employee_id' => $teacher->id,
                    'school_class_id' => $schoolClass->id,
                    'section_id' => $section->id,
                ],
                [
                    'subject_id' => null,
                    'is_class_teacher' => true,
                ]
            );

            $created = 0;
            $updated = 0;

            // Compute next available roll in this section for newly added students
            $usedRolls = Student::query()
                ->where('academic_year_id', $year->id)
                ->where('school_class_id', $schoolClass->id)
                ->where('section_id', $section->id)
                ->pluck('roll', 'student_no')
                ->all();

            $nextRoll = empty($usedRolls) ? 1 : (max($usedRolls) + 1);

            foreach ($normalizedRows as $row) {
                $studentNo = $row['student_no'];
                $name = $row['name'];

                $existingStudent = Student::query()->with(['user', 'schoolClass:id,name', 'section:id,name'])->where('student_no', $studentNo)->first();

                if ($existingStudent) {
                    $sameSection = (int) $existingStudent->academic_year_id === (int) $year->id
                        && (int) $existingStudent->section_id === (int) $section->id;

                    if (! $sameSection && ! $allowTransfer) {
                        $oldClass = $existingStudent->schoolClass?->name ?? 'another class';
                        $oldSec = $existingStudent->section?->name ?? '';
                        $oldLabel = ($oldSec && $oldSec !== 'None') ? "{$oldClass} – {$oldSec}" : $oldClass;
                        throw ValidationException::withMessages([
                            'students' => "Student ID {$studentNo} ({$existingStudent->user?->name}) is already enrolled in {$oldLabel}. Use a different Student ID, or tick 'Transfer existing students from another class' to move them.",
                        ]);
                    }

                    if ($existingStudent->user) {
                        $existingStudent->user->update(['name' => $name]);
                    }

                    if (! $sameSection) {
                        $existingStudent->update([
                            'academic_year_id' => $year->id,
                            'school_class_id' => $schoolClass->id,
                            'section_id' => $section->id,
                            'roll' => $nextRoll++,
                            'status' => 'active',
                        ]);
                    }
                    $updated++;
                    continue;
                }

                // Ensure login ID does not collide with a non-student account
                $existingUser = User::query()->where('login', $studentNo)->first();
                if ($existingUser) {
                    throw ValidationException::withMessages([
                        'students' => "ID {$studentNo} is already used by another account.",
                    ]);
                }

                $studentUser = User::query()->create([
                    'name' => $name,
                    'login' => $studentNo,
                    'role' => 'student',
                    'is_active' => true,
                    'password' => Str::password(10),
                ]);

                Student::query()->create([
                    'user_id' => $studentUser->id,
                    'student_no' => $studentNo,
                    'academic_year_id' => $year->id,
                    'school_class_id' => $schoolClass->id,
                    'section_id' => $section->id,
                    'roll' => $nextRoll++,
                    'guardian_name' => 'Not Set',
                    'guardian_phone' => 'Not Set',
                    'admitted_on' => today()->toDateString(),
                    'status' => 'active',
                ]);
                $created++;
            }

            AuditLogService::record(
                'class.bulk_imported',
                'Section',
                $section->id,
                "Teacher imported roster into {$schoolClass->name} - {$section->name}: {$created} new, {$updated} updated."
            );

            return [$section, $created, $updated];
        });

        $displayLabel = $sectionName === 'None' ? $className : "{$className} – {$sectionName}";
        DataBackupService::snapshotSafe('bulk_class_import');

        return redirect()
            ->route('teacher.attendance', ['section_id' => $section->id, 'date' => today()->toDateString()])
            ->with('ok', "Saved {$displayLabel}! ({$createdCount} new student(s) added, {$updatedCount} existing updated.)");
    }
}
