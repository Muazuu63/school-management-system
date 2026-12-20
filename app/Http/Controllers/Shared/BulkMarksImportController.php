<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\MarkRevision;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BulkMarksImportController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasRole('teacher', 'admin'), 403, 'Only teachers and administrators can quick-add exam marks.');

        $teacher = $user->hasRole('teacher') ? $user->employee : null;
        if ($user->hasRole('teacher')) {
            abort_unless($teacher !== null, 403, 'Teacher profile not linked to this account.');
        }

        $data = $request->validate([
            'exam_id' => ['required', 'exists:exams,id'],
            'class_name' => ['required', 'string', 'max:60'],
            'section_name' => ['required', 'string', 'max:40'],
            'subject_name' => ['required', 'string', 'max:80'],
            'full_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
            'pass_marks' => ['required', 'numeric', 'min:0', 'lte:full_marks'],
            'submit_action' => ['required', 'in:draft,submitted,approved'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.name' => ['nullable', 'string', 'max:120'],
            'rows.*.student_no' => ['required', 'string', 'max:30'],
            'rows.*.marks' => ['nullable', 'numeric', 'min:0'],
        ], [
            'rows.required' => 'Add at least one valid student row before saving.',
            'rows.*.student_no.required' => 'Every row must have a Student ID.',
        ]);

        $exam = Exam::query()->findOrFail($data['exam_id']);
        $fullMarks = (float) $data['full_marks'];
        $passMarks = (float) $data['pass_marks'];

        $rawClassName = trim($data['class_name']);
        $className = preg_match('/^\d{1,2}$/', $rawClassName)
            ? 'Class '.(int) $rawClassName
            : $rawClassName;

        $rawSectionName = trim($data['section_name']);
        $sectionName = ($rawSectionName === '' || strcasecmp($rawSectionName, 'none') === 0)
            ? 'None'
            : $rawSectionName;

        $subjectName = trim($data['subject_name']);

        // Teachers cannot self-approve marks
        $targetStatus = ($teacher && $data['submit_action'] === 'approved')
            ? 'submitted'
            : $data['submit_action'];

        $normalizedRows = [];
        $seenIds = [];
        foreach ($data['rows'] as $row) {
            $studentNo = trim($row['student_no']);
            $name = trim((string) ($row['name'] ?? ''));
            $rawMarks = $row['marks'] ?? null;
            $marks = ($rawMarks === null || $rawMarks === '') ? null : (float) $rawMarks;

            if ($studentNo === '') {
                continue;
            }

            $key = Str::lower($studentNo);
            if (isset($seenIds[$key])) {
                throw ValidationException::withMessages([
                    'rows' => "Duplicate Student ID found in list: {$studentNo}.",
                ]);
            }
            $seenIds[$key] = true;

            if ($marks !== null && $marks > $fullMarks) {
                throw ValidationException::withMessages([
                    'rows' => "Marks for ID {$studentNo} cannot exceed full marks ({$fullMarks}).",
                ]);
            }

            $normalizedRows[] = [
                'student_no' => $studentNo,
                'name' => $name,
                'marks' => $marks,
            ];
        }

        if (empty($normalizedRows)) {
            throw ValidationException::withMessages([
                'rows' => 'Please provide at least one valid row.',
            ]);
        }

        $year = AcademicYear::current();
        if (! $year) {
            return back()->with('error', 'No active academic year found. Please ask Admin to create one first.');
        }

        [$section, $subject, $newStudents, $savedMarks, $skippedLocked] = DB::transaction(function () use (
            $className,
            $sectionName,
            $subjectName,
            $fullMarks,
            $passMarks,
            $normalizedRows,
            $exam,
            $year,
            $teacher,
            $user,
            $targetStatus
        ) {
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

            $subject = Subject::query()
                ->where('school_class_id', $schoolClass->id)
                ->whereRaw('LOWER(name) = ?', [Str::lower($subjectName)])
                ->first();

            if (! $subject) {
                $prefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $subjectName) ?: 'SUBJ', 0, 6));
                $baseCode = "{$prefix}-{$numericLevel}";
                $code = $baseCode;
                $suffix = 2;
                while (Subject::query()->where('school_class_id', $schoolClass->id)->where('code', $code)->exists()) {
                    $code = "{$baseCode}-{$suffix}";
                    $suffix++;
                }

                $subject = Subject::query()->create([
                    'school_class_id' => $schoolClass->id,
                    'name' => $subjectName,
                    'code' => $code,
                    'full_marks' => $fullMarks,
                    'pass_marks' => $passMarks,
                ]);
            }

            // Auto-assign teacher to this section + subject so they can view/manage it afterward
            if ($teacher) {
                TeacherAssignment::query()->firstOrCreate(
                    [
                        'academic_year_id' => $year->id,
                        'employee_id' => $teacher->id,
                        'school_class_id' => $schoolClass->id,
                        'section_id' => $section->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'is_class_teacher' => false,
                    ]
                );
            }

            $maxMarks = max($fullMarks, (float) $subject->full_marks);

            $usedRolls = Student::query()
                ->where('academic_year_id', $year->id)
                ->where('school_class_id', $schoolClass->id)
                ->where('section_id', $section->id)
                ->pluck('roll')
                ->all();
            $nextRoll = empty($usedRolls) ? 1 : (max($usedRolls) + 1);

            $createdStudents = 0;
            $savedMarksCount = 0;
            $lockedSkipped = 0;

            foreach ($normalizedRows as $row) {
                $studentNo = $row['student_no'];
                $name = $row['name'];
                $marks = $row['marks'];

                $student = Student::query()->with('user')->where('student_no', $studentNo)->first();

                if ($student) {
                    if ($name !== '' && $student->user) {
                        $student->user->update(['name' => $name]);
                    }
                } else {
                    if ($name === '') {
                        throw ValidationException::withMessages([
                            'rows' => "Student ID {$studentNo} is new — please include the student's Name in that row.",
                        ]);
                    }

                    $existingUser = User::query()->where('login', $studentNo)->first();
                    if ($existingUser) {
                        throw ValidationException::withMessages([
                            'rows' => "ID {$studentNo} is already used by another account.",
                        ]);
                    }

                    $studentUser = User::query()->create([
                        'name' => $name,
                        'login' => $studentNo,
                        'role' => 'student',
                        'is_active' => true,
                        'password' => Str::password(10),
                    ]);

                    $student = Student::query()->create([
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
                    $createdStudents++;
                }

                if ($marks === null) {
                    continue;
                }

                if ($marks > $maxMarks) {
                    throw ValidationException::withMessages([
                        'rows' => "Marks for ID {$studentNo} cannot exceed {$subject->name} full marks ({$maxMarks}).",
                    ]);
                }

                $existingMark = Mark::query()
                    ->where('exam_id', $exam->id)
                    ->where('student_id', $student->id)
                    ->where('subject_id', $subject->id)
                    ->first();

                if ($teacher && $existingMark && $existingMark->status === 'approved') {
                    $lockedSkipped++;
                    continue;
                }

                $oldValue = $existingMark?->marks_obtained;
                $oldStatus = $existingMark?->status;

                $savedMark = Mark::query()->updateOrCreate(
                    [
                        'exam_id' => $exam->id,
                        'student_id' => $student->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'marks_obtained' => bcadd((string) $marks, '0', 2),
                        'full_marks' => $subject->full_marks,
                        'status' => $targetStatus,
                        'entered_by' => $user->id,
                        'reviewed_by' => $targetStatus === 'approved' ? $user->id : null,
                    ]
                );

                MarkRevision::query()->create([
                    'mark_id' => $savedMark->id,
                    'exam_id' => $exam->id,
                    'student_id' => $student->id,
                    'subject_id' => $subject->id,
                    'old_value' => $oldValue,
                    'new_value' => bcadd((string) $marks, '0', 2),
                    'old_status' => $oldStatus,
                    'new_status' => $targetStatus,
                    'source' => 'quick_import',
                    'changed_by' => $user->id,
                    'created_at' => now(),
                ]);
                $savedMarksCount++;
            }

            AuditLogService::record(
                'marks.quick_imported',
                'Subject',
                $subject->id,
                "Quick-added marks for {$schoolClass->name} - {$section->name} ({$subject->name}): {$savedMarksCount} marks saved as {$targetStatus}, {$createdStudents} new student(s)."
            );

            return [$section, $subject, $createdStudents, $savedMarksCount, $lockedSkipped];
        });

        $displayLabel = $sectionName === 'None' ? $className : "{$className} – {$sectionName}";
        DataBackupService::snapshotSafe('quick_marks_import');
        $targetRoute = $user->hasRole('teacher') ? 'teacher.marks' : 'admin.marks';
        $msg = "Quick-added {$displayLabel} · {$subject->name}: {$savedMarks} mark(s) saved as {$targetStatus}";
        if ($newStudents > 0) {
            $msg .= ", {$newStudents} new student(s) added";
        }
        if ($skippedLocked > 0) {
            $msg .= ", {$skippedLocked} locked approved mark(s) skipped";
        }

        return redirect()
            ->route($targetRoute, [
                'exam_id' => $exam->id,
                'section_id' => $section->id,
                'subject_id' => $subject->id,
            ])
            ->with('ok', $msg.'.');
    }
}
