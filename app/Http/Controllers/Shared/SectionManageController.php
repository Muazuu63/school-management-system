<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Models\Timetable;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SectionManageController extends Controller
{
    public function update(Request $request, Section $section): RedirectResponse
    {
        $this->authorizeAccess($request, $section);

        $data = $request->validate([
            'class_name' => ['required', 'string', 'max:60'],
            'section_name' => ['required', 'string', 'max:40'],
            'room' => ['nullable', 'string', 'max:40'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'date' => ['nullable', 'date'],
            'redirect_to' => ['nullable', 'string', 'max:30'],
        ]);

        $rawClass = trim($data['class_name']);
        $newClassName = preg_match('/^\d{1,2}$/', $rawClass)
            ? 'Class '.(int) $rawClass
            : $rawClass;

        $rawSection = trim($data['section_name']);
        $newSectionName = ($rawSection === '' || strcasecmp($rawSection, 'none') === 0)
            ? 'None'
            : (strlen($rawSection) === 1 ? strtoupper($rawSection) : $rawSection);

        $oldClass = $section->schoolClass;
        $oldLabel = $section->name === 'None' ? $oldClass->name : "{$oldClass->name} – {$section->name}";
        $newLabel = $newSectionName === 'None' ? $newClassName : "{$newClassName} – {$newSectionName}";

        $extraFields = [];
        if (array_key_exists('room', $data)) {
            $extraFields['room'] = $data['room'] !== null && trim($data['room']) !== '' ? trim($data['room']) : null;
        }
        if (isset($data['capacity']) && $data['capacity'] !== null) {
            $extraFields['capacity'] = (int) $data['capacity'];
        }

        if ($oldClass->name === $newClassName && $section->name === $newSectionName && empty($extraFields)) {
            return back()->with('ok', "No changes made to {$oldLabel}.");
        }

        // Block colliding with a different existing section
        $targetClassExisting = SchoolClass::query()->where('name', $newClassName)->first();
        if ($targetClassExisting) {
            $duplicate = Section::query()
                ->where('school_class_id', $targetClassExisting->id)
                ->where('name', $newSectionName)
                ->where('id', '!=', $section->id)
                ->exists();

            if ($duplicate) {
                return back()->with('error', "{$newLabel} already exists. Choose a different class or section name.");
            }
        }

        DB::transaction(function () use ($section, $oldClass, $newClassName, $newSectionName, $targetClassExisting, $oldLabel, $newLabel, $extraFields) {
            if ($oldClass->name === $newClassName) {
                // Simple section rename inside same class
                $section->update(array_merge(['name' => $newSectionName], $extraFields));
            } elseif (! $targetClassExisting && $oldClass->sections()->count() === 1) {
                // Rename the class itself if this is its only section
                $numericLevel = $this->extractNumericLevel($newClassName, $oldClass->numeric_level);
                $oldClass->update([
                    'name' => $newClassName,
                    'numeric_level' => $numericLevel,
                    'sort_order' => $numericLevel,
                ]);
                $section->update(array_merge(['name' => $newSectionName], $extraFields));
            } else {
                // Move this section & all related records cleanly to the target class
                $numericLevel = $this->extractNumericLevel($newClassName, $oldClass->numeric_level);
                $targetClass = $targetClassExisting ?: SchoolClass::query()->create([
                    'name' => $newClassName,
                    'numeric_level' => $numericLevel,
                    'sort_order' => $numericLevel,
                ]);

                $section->update(array_merge([
                    'school_class_id' => $targetClass->id,
                    'name' => $newSectionName,
                ], $extraFields));

                Student::query()->where('section_id', $section->id)->update(['school_class_id' => $targetClass->id]);
                StudentEnrollment::query()->where('section_id', $section->id)->update(['school_class_id' => $targetClass->id]);
                Homework::query()->where('section_id', $section->id)->update(['school_class_id' => $targetClass->id]);
                Attendance::query()->where('section_id', $section->id)->update(['school_class_id' => $targetClass->id]);
                Timetable::query()->where('section_id', $section->id)->update(['school_class_id' => $targetClass->id]);
                TeacherAssignment::query()->where('section_id', $section->id)->update(['school_class_id' => $targetClass->id]);

                // Sync subjects referenced by this section's assignments/timetables so Subject List stays aligned
                $oldClassHasStudents = $oldClass->students()->exists();
                $oldClassNoSections = $oldClass->sections()->count() === 0;

                if ($oldClassNoSections || ! $oldClassHasStudents) {
                    $existingByCode = Subject::query()
                        ->where('school_class_id', $targetClass->id)
                        ->get()
                        ->keyBy(fn (Subject $s) => strtoupper($s->code));

                    $oldSubjects = Subject::query()->where('school_class_id', $oldClass->id)->get();
                    foreach ($oldSubjects as $subject) {
                        $codeKey = strtoupper($subject->code);
                        if ($existingByCode->has($codeKey)) {
                            $targetSub = $existingByCode->get($codeKey);
                            TeacherAssignment::query()->where('section_id', $section->id)->where('subject_id', $subject->id)->update(['subject_id' => $targetSub->id]);
                            Timetable::query()->where('section_id', $section->id)->where('subject_id', $subject->id)->update(['subject_id' => $targetSub->id]);
                        } else {
                            $subject->update(['school_class_id' => $targetClass->id]);
                            $existingByCode->put($codeKey, $subject);
                        }
                    }
                } else {
                    $referencedSubIds = TeacherAssignment::query()
                        ->where('section_id', $section->id)
                        ->whereNotNull('subject_id')
                        ->pluck('subject_id')
                        ->unique();

                    foreach ($referencedSubIds as $subId) {
                        $oldSub = Subject::query()->where('id', $subId)->where('school_class_id', $oldClass->id)->first();
                        if (! $oldSub) {
                            continue;
                        }
                        $targetSub = Subject::query()
                            ->where('school_class_id', $targetClass->id)
                            ->whereRaw('UPPER(code) = ?', [strtoupper($oldSub->code)])
                            ->first();
                        if (! $targetSub) {
                            $targetSub = Subject::query()->create([
                                'school_class_id' => $targetClass->id,
                                'name' => $oldSub->name,
                                'code' => $oldSub->code,
                                'full_marks' => $oldSub->full_marks,
                                'pass_marks' => $oldSub->pass_marks,
                                'is_optional' => $oldSub->is_optional,
                            ]);
                        }
                        TeacherAssignment::query()->where('section_id', $section->id)->where('subject_id', $oldSub->id)->update(['subject_id' => $targetSub->id]);
                        Timetable::query()->where('section_id', $section->id)->where('subject_id', $oldSub->id)->update(['subject_id' => $targetSub->id]);
                    }
                }

                // Remove old class only if it is now completely empty
                if ($oldClass->sections()->count() === 0 && $oldClass->subjects()->count() === 0 && $oldClass->students()->count() === 0) {
                    $oldClass->delete();
                }
            }

            AuditLogService::record('section.updated', 'Section', $section->id, "Renamed {$oldLabel} → {$newLabel}.");
        });

        if (($data['redirect_to'] ?? null) === 'classes') {
            $classesRoute = $request->user()->hasRole('teacher') ? 'teacher.classes' : 'admin.academics';

            return redirect()
                ->route($classesRoute)
                ->with('ok', "Updated {$oldLabel} → {$newLabel}.");
        }

        $redirectRoute = $request->user()->hasRole('teacher') ? 'teacher.attendance' : 'admin.attendance';

        return redirect()
            ->route($redirectRoute, [
                'section_id' => $section->id,
                'date' => $data['date'] ?? today()->toDateString(),
            ])
            ->with('ok', "Updated {$oldLabel} → {$newLabel}.");
    }

    public function destroy(Request $request, Section $section): RedirectResponse
    {
        $this->authorizeAccess($request, $section);

        $studentCount = Student::query()->where('section_id', $section->id)->count();
        if ($studentCount > 0) {
            return back()->with('error', "Cannot delete this section because it still has {$studentCount} student(s).");
        }

        $oldClass = $section->schoolClass;
        $label = $section->name === 'None' ? $oldClass->name : "{$oldClass->name} – {$section->name}";

        DB::transaction(function () use ($section, $oldClass, $label) {
            Attendance::query()->where('section_id', $section->id)->delete();
            Timetable::query()->where('section_id', $section->id)->delete();
            TeacherAssignment::query()->where('section_id', $section->id)->delete();
            $section->delete();

            if ($oldClass->sections()->count() === 0 && $oldClass->subjects()->count() === 0 && $oldClass->students()->count() === 0) {
                $oldClass->delete();
            }

            AuditLogService::record('section.deleted', 'Section', $section->id, "Deleted empty section {$label}.");
        });

        if ($request->input('redirect_to') === 'classes') {
            $classesRoute = $request->user()->hasRole('teacher') ? 'teacher.classes' : 'admin.academics';

            return redirect()
                ->route($classesRoute)
                ->with('ok', "Deleted {$label}.");
        }

        $redirectRoute = $request->user()->hasRole('teacher') ? 'teacher.attendance' : 'admin.attendance';

        return redirect()
            ->route($redirectRoute)
            ->with('ok', "Deleted {$label}.");
    }

    private function authorizeAccess(Request $request, Section $section): void
    {
        $user = $request->user();
        abort_if($user->hasRole('super_admin'), 403, 'Super Admin has read-only access.');
        abort_unless($user->hasRole('admin', 'teacher'), 403);

        if ($user->hasRole('teacher')) {
            $teacher = $user->employee;
            abort_unless($teacher && $teacher->teachesSection($section->school_class_id, $section->id), 403, 'You are not assigned to this class section.');
        }
    }

    private function extractNumericLevel(string $className, int $fallback): int
    {
        if (preg_match('/(\d+)/', $className, $m)) {
            return max(1, min(12, (int) $m[1]));
        }

        return max(1, min(12, $fallback));
    }
}
