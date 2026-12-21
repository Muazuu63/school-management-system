<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubjectManageController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasRole('super_admin'), 403, 'Super Admin has read-only access.');
        abort_unless($user->hasRole('admin', 'teacher'), 403);

        $data = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'name' => ['required', 'string', 'max:80'],
            'code' => ['nullable', 'string', 'max:30'],
            'full_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
            'pass_marks' => ['required', 'numeric', 'min:0', 'lte:full_marks'],
        ]);

        $schoolClass = SchoolClass::query()->findOrFail($data['school_class_id']);
        $teacher = $user->hasRole('teacher') ? $user->employee : null;

        if ($user->hasRole('teacher')) {
            abort_unless($teacher, 403, 'Teacher profile not found.');
            $isAssignedClass = $teacher->assignments()
                ->where('school_class_id', $schoolClass->id)
                ->exists();
            abort_unless($isAssignedClass, 403, 'You are not assigned to this class.');
        }

        $name = trim($data['name']);
        $rawCode = trim((string) ($data['code'] ?? ''));

        if ($rawCode === '') {
            $base = strtoupper(Str::slug(Str::limit($name, 6, ''), ''));
            $base = $base !== '' ? $base : 'SUB';
            $suffix = $schoolClass->numeric_level ?: $schoolClass->id;
            $code = "{$base}-{$suffix}";
            $counter = 2;
            while (Subject::query()->where('school_class_id', $schoolClass->id)->whereRaw('UPPER(code) = ?', [strtoupper($code)])->exists()) {
                $code = "{$base}-{$suffix}-{$counter}";
                $counter++;
            }
        } else {
            $code = strtoupper($rawCode);
            $exists = Subject::query()
                ->where('school_class_id', $schoolClass->id)
                ->whereRaw('UPPER(code) = ?', [$code])
                ->exists();
            if ($exists) {
                return back()->with('error', "Subject code {$code} already exists in {$schoolClass->name}.");
            }
        }

        $subject = DB::transaction(function () use ($schoolClass, $name, $code, $data, $teacher) {
            $subject = Subject::query()->create([
                'school_class_id' => $schoolClass->id,
                'name' => $name,
                'code' => $code,
                'full_marks' => $data['full_marks'],
                'pass_marks' => $data['pass_marks'],
            ]);

            // Auto-assign the newly added subject to the teacher for their sections in this class
            if ($teacher) {
                $year = AcademicYear::current();
                $sectionIds = $teacher->assignments()
                    ->where('school_class_id', $schoolClass->id)
                    ->pluck('section_id')
                    ->unique();

                if ($year) {
                    foreach ($sectionIds as $sectionId) {
                        TeacherAssignment::query()->create([
                            'academic_year_id' => $year->id,
                            'employee_id' => $teacher->id,
                            'school_class_id' => $schoolClass->id,
                            'section_id' => $sectionId,
                            'subject_id' => $subject->id,
                            'is_class_teacher' => false,
                        ]);
                    }
                }
            }

            AuditLogService::record(
                'subject.created',
                'Subject',
                $subject->id,
                "Added subject {$subject->name} ({$subject->code}) to {$schoolClass->name}."
            );

            return $subject;
        });

        return back()->with('ok', "Subject added to {$schoolClass->name}: {$subject->name} ({$subject->code}).");
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasRole('super_admin'), 403, 'Super Admin has read-only access.');
        abort_unless($user->hasRole('admin', 'teacher'), 403);

        $data = $request->validate([
            'school_class_id' => ['required', 'integer', 'exists:school_classes,id'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*.name' => ['required', 'string', 'max:80'],
            'subjects.*.code' => ['nullable', 'string', 'max:30'],
            'subjects.*.full_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
            'subjects.*.pass_marks' => ['required', 'numeric', 'min:0', 'max:1000'],
        ]);

        $schoolClass = SchoolClass::query()->findOrFail($data['school_class_id']);
        $teacher = $user->hasRole('teacher') ? $user->employee : null;

        if ($user->hasRole('teacher')) {
            abort_unless($teacher, 403, 'Teacher profile not found.');
            $isAssignedClass = $teacher->assignments()
                ->where('school_class_id', $schoolClass->id)
                ->exists();
            abort_unless($isAssignedClass, 403, 'You are not assigned to this class.');
        }

        // Guard pass_marks <= full_marks
        foreach ($data['subjects'] as $row) {
            if ((float) $row['pass_marks'] > (float) $row['full_marks']) {
                return back()->with('error', "Pass marks cannot exceed full marks for \"{$row['name']}\".");
            }
        }

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($schoolClass, $data, $teacher, &$created, &$updated) {
            $year = AcademicYear::current();
            $sectionIds = $teacher
                ? $teacher->assignments()->where('school_class_id', $schoolClass->id)->pluck('section_id')->unique()
                : collect();

            foreach ($data['subjects'] as $row) {
                $name = trim($row['name']);
                if ($name === '') {
                    continue;
                }

                $rawCode = strtoupper(trim((string) ($row['code'] ?? '')));
                $fullMarks = (float) $row['full_marks'];
                $passMarks = (float) $row['pass_marks'];

                // Check existing by exact code (if given) or case-insensitive name in same class
                $existing = null;
                if ($rawCode !== '') {
                    $existing = Subject::query()
                        ->where('school_class_id', $schoolClass->id)
                        ->whereRaw('UPPER(code) = ?', [$rawCode])
                        ->first();
                }
                if (! $existing) {
                    $existing = Subject::query()
                        ->where('school_class_id', $schoolClass->id)
                        ->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                        ->first();
                }

                if ($existing) {
                    $existing->update([
                        'name' => $name,
                        'code' => $rawCode !== '' ? $rawCode : $existing->code,
                        'full_marks' => $fullMarks,
                        'pass_marks' => $passMarks,
                    ]);
                    $subject = $existing;
                    $updated++;
                } else {
                    if ($rawCode !== '') {
                        $code = $rawCode;
                    } else {
                        $base = strtoupper(Str::slug(Str::limit($name, 6, ''), ''));
                        $base = $base !== '' ? $base : 'SUB';
                        $suffix = $schoolClass->numeric_level ?: $schoolClass->id;
                        $code = "{$base}-{$suffix}";
                        $counter = 2;
                        while (Subject::query()->where('school_class_id', $schoolClass->id)->whereRaw('UPPER(code) = ?', [strtoupper($code)])->exists()) {
                            $code = "{$base}-{$suffix}-{$counter}";
                            $counter++;
                        }
                    }

                    $subject = Subject::query()->create([
                        'school_class_id' => $schoolClass->id,
                        'name' => $name,
                        'code' => $code,
                        'full_marks' => $fullMarks,
                        'pass_marks' => $passMarks,
                    ]);
                    $created++;
                }

                // Ensure teacher is assigned to this subject in their sections for this class
                if ($teacher && $year) {
                    foreach ($sectionIds as $sectionId) {
                        $alreadyAssigned = TeacherAssignment::query()
                            ->where('employee_id', $teacher->id)
                            ->where('school_class_id', $schoolClass->id)
                            ->where('section_id', $sectionId)
                            ->where('subject_id', $subject->id)
                            ->exists();

                        if (! $alreadyAssigned) {
                            TeacherAssignment::query()->create([
                                'academic_year_id' => $year->id,
                                'employee_id' => $teacher->id,
                                'school_class_id' => $schoolClass->id,
                                'section_id' => $sectionId,
                                'subject_id' => $subject->id,
                                'is_class_teacher' => false,
                            ]);
                        }
                    }
                }
            }

            AuditLogService::record(
                'subjects.bulk_imported',
                'SchoolClass',
                $schoolClass->id,
                "Bulk imported subjects into {$schoolClass->name}: {$created} new, {$updated} updated."
            );
        });

        DataBackupService::snapshotSafe('subjects_bulk_imported');

        $targetRoute = $user->hasRole('teacher') ? 'teacher.subjects' : 'admin.academics';

        return redirect()
            ->route($targetRoute, $user->hasRole('teacher') ? ['class_id' => $schoolClass->id] : [])
            ->with('ok', "{$schoolClass->name}: {$created} new subject(s) added, {$updated} updated.");
    }

    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $this->authorizeAccess($request, $subject);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('subjects', 'code')
                    ->where(fn ($q) => $q->where('school_class_id', $subject->school_class_id))
                    ->ignore($subject->id),
            ],
            'full_marks' => ['required', 'numeric', 'min:1', 'max:1000'],
            'pass_marks' => ['required', 'numeric', 'min:0', 'lte:full_marks'],
        ]);

        $oldName = $subject->name;
        $oldCode = $subject->code;

        $subject->update([
            'name' => trim($data['name']),
            'code' => strtoupper(trim($data['code'])),
            'full_marks' => $data['full_marks'],
            'pass_marks' => $data['pass_marks'],
        ]);

        AuditLogService::record(
            'subject.updated',
            'Subject',
            $subject->id,
            "Updated subject {$oldName} ({$oldCode}) → {$subject->name} ({$subject->code})."
        );

        return back()->with('ok', "Subject updated: {$subject->name} ({$subject->code}).");
    }

    public function destroy(Request $request, Subject $subject): RedirectResponse
    {
        $this->authorizeAccess($request, $subject);

        $marksCount = DB::table('marks')->where('subject_id', $subject->id)->count();
        if ($marksCount > 0) {
            return back()->with('error', "Cannot delete {$subject->name} because {$marksCount} exam mark record(s) exist for it.");
        }

        $timetableCount = DB::table('timetables')->where('subject_id', $subject->id)->count();
        $homeworkCount = DB::table('homeworks')->where('subject_id', $subject->id)->count();
        if ($timetableCount > 0 || $homeworkCount > 0) {
            return back()->with('error', "Cannot delete {$subject->name} because it is used in class routine or homework.");
        }

        $label = "{$subject->name} ({$subject->code})";

        DB::transaction(function () use ($subject, $label) {
            DB::table('teacher_assignments')->where('subject_id', $subject->id)->update(['subject_id' => null]);
            $subject->delete();

            AuditLogService::record('subject.deleted', 'Subject', $subject->id, "Deleted unused subject {$label}.");
        });

        return back()->with('ok', "Deleted subject {$label}.");
    }

    private function authorizeAccess(Request $request, Subject $subject): void
    {
        $user = $request->user();
        abort_if($user->hasRole('super_admin'), 403, 'Super Admin has read-only access.');
        abort_unless($user->hasRole('admin', 'teacher'), 403);

        if ($user->hasRole('teacher')) {
            $teacher = $user->employee;
            abort_unless($teacher, 403, 'Teacher profile not found.');

            $assigned = $teacher->assignments()
                ->where(function ($q) use ($subject) {
                    $q->where('subject_id', $subject->id)
                        ->orWhere(function ($sub) use ($subject) {
                            $sub->where('is_class_teacher', true)
                                ->where('school_class_id', $subject->school_class_id);
                        });
                })
                ->exists();

            abort_unless($assigned, 403, 'You are not assigned to this subject.');
        }
    }
}
