<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Timetable;
use App\Services\AuditLogService;
use App\Services\DataBackupService;
use App\Services\TimetableClashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class TimetableController extends Controller
{
    public function admin(Request $request): View
    {
        $sectionId = $request->integer('section_id');
        $employeeId = $request->integer('employee_id');

        $entries = Timetable::query()
            ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name', 'employee.user:id,name'])
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $sections = Section::query()
            ->with('schoolClass:id,name,sort_order')
            ->get()
            ->sortBy(fn (Section $sec) => sprintf(
                '%04d-%s-%s',
                $sec->schoolClass?->sort_order ?? 999,
                $sec->schoolClass?->name ?? '',
                $sec->name
            ))
            ->values();

        return view('shared.timetable', [
            'mode' => 'admin',
            'days' => Timetable::DAYS,
            'entries' => $entries,
            'sections' => $sections,
            'subjects' => Subject::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get(),
            'teachers' => Employee::query()->with('user:id,name')->where('status', 'active')->get(),
            'selectedSectionId' => $sectionId ?: null,
            'selectedEmployeeId' => $employeeId ?: null,
        ]);
    }

    public function adminTeacher(Request $request, Employee $employee): View
    {
        $employee->loadMissing('user:id,name,login');

        $selectedDay = $request->query('day');
        if ($selectedDay && ! in_array($selectedDay, Timetable::DAYS, true)) {
            $selectedDay = null;
        }

        $allEntries = Timetable::query()
            ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name,code'])
            ->where('employee_id', $employee->id)
            ->orderBy('start_time')
            ->get();

        $countsByDay = $allEntries->groupBy('day_of_week')->map->count();
        $entries = ($selectedDay ? $allEntries->where('day_of_week', $selectedDay) : $allEntries)
            ->groupBy('day_of_week');

        return view('admin.teacher-routine', [
            'teacher' => $employee,
            'days' => Timetable::DAYS,
            'selectedDay' => $selectedDay,
            'countsByDay' => $countsByDay,
            'totalPeriods' => $allEntries->count(),
            'entries' => $entries,
            'canEdit' => ! $request->user()->hasRole('super_admin'),
        ]);
    }

    public function store(Request $request, TimetableClashService $clashes): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
            'employee_id' => ['required', 'exists:employees,id'],
            'day_of_week' => ['required', 'in:'.implode(',', Timetable::DAYS)],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'room' => ['nullable', 'string', 'max:40'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        $year = AcademicYear::current();

        $clash = $clashes->findClash(
            $year->id,
            $section->id,
            (int) $data['employee_id'],
            $data['day_of_week'],
            $data['start_time'],
            $data['end_time'],
            $data['room'] ?? null
        );

        if ($clash) {
            return back()->with('error', $clash)->withInput();
        }

        Timetable::query()->create($data + [
            'academic_year_id' => $year->id,
            'school_class_id' => $section->school_class_id,
        ]);

        return back()->with('ok', 'Class period added to timetable.');
    }

    public function destroy(Timetable $timetable): RedirectResponse
    {
        $timetable->delete();

        return back()->with('ok', 'Period removed.');
    }

    public function bulkStore(Request $request, TimetableClashService $clashes): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['nullable', 'exists:sections,id'],
            'replace_existing' => ['nullable', 'boolean'],
            'periods' => ['required', 'array', 'min:1'],
            'periods.*.section_id' => ['nullable', 'exists:sections,id'],
            'periods.*.day_of_week' => ['required', 'in:'.implode(',', Timetable::DAYS)],
            'periods.*.start_time' => ['required', 'date_format:H:i'],
            'periods.*.end_time' => ['required', 'date_format:H:i'],
            'periods.*.subject_id' => ['required', 'exists:subjects,id'],
            'periods.*.employee_id' => ['required', 'exists:employees,id'],
            'periods.*.room' => ['nullable', 'string', 'max:40'],
        ], [
            'periods.required' => 'কমপক্ষে ১টি পিরিয়ড যোগ করুন।',
            'periods.min' => 'কমপক্ষে ১টি পিরিয়ড যোগ করুন।',
        ]);

        $defaultSectionId = ! empty($data['section_id']) ? (int) $data['section_id'] : null;

        // Collect all section IDs used across the batch
        $usedSectionIds = [];
        foreach ($data['periods'] as $idx => $row) {
            $rowSecId = ! empty($row['section_id']) ? (int) $row['section_id'] : $defaultSectionId;
            if (! $rowSecId) {
                return back()->with('error', 'Row #'.($idx + 1).': Please select a Class & Section.');
            }
            $usedSectionIds[] = $rowSecId;
        }
        $usedSectionIds = array_values(array_unique($usedSectionIds));

        $sectionsMap = Section::query()
            ->with('schoolClass:id,name')
            ->whereIn('id', $usedSectionIds)
            ->get()
            ->keyBy('id');

        $year = AcademicYear::current();
        if (! $year) {
            return back()->with('error', 'No active academic year found.');
        }

        $replaceExisting = $request->boolean('replace_existing');
        if ($replaceExisting) {
            DataBackupService::snapshotSafe('before_timetable_bulk_replace');
        }

        $subjectsByClass = Subject::query()
            ->whereIn('school_class_id', $sectionsMap->pluck('school_class_id')->unique()->all())
            ->get(['id', 'school_class_id'])
            ->groupBy('school_class_id')
            ->map(fn ($group) => $group->pluck('id')->all());

        $savedCount = 0;

        try {
            DB::transaction(function () use ($data, $defaultSectionId, $usedSectionIds, $sectionsMap, $subjectsByClass, $year, $replaceExisting, $clashes, &$savedCount) {
                if ($replaceExisting) {
                    Timetable::query()
                        ->where('academic_year_id', $year->id)
                        ->whereIn('section_id', $usedSectionIds)
                        ->delete();
                }

                foreach ($data['periods'] as $idx => $row) {
                    $rowNum = $idx + 1;
                    $rowSecId = ! empty($row['section_id']) ? (int) $row['section_id'] : $defaultSectionId;
                    $section = $sectionsMap->get($rowSecId);
                    if (! $section) {
                        throw new RuntimeException("Row #{$rowNum}: Invalid class section.");
                    }

                    $start = $row['start_time'];
                    $end = $row['end_time'];

                    if ($end <= $start) {
                        throw new RuntimeException("Row #{$rowNum}: End time ({$end}) must be after start time ({$start}).");
                    }

                    $validSubIds = $subjectsByClass->get($section->school_class_id, []);
                    if (! in_array((int) $row['subject_id'], $validSubIds, true)) {
                        throw new RuntimeException("Row #{$rowNum}: Selected subject does not belong to {$section->schoolClass->name}.");
                    }

                    $room = isset($row['room']) && trim((string) $row['room']) !== '' ? trim((string) $row['room']) : null;

                    $clash = $clashes->findClash(
                        $year->id,
                        $section->id,
                        (int) $row['employee_id'],
                        $row['day_of_week'],
                        $start,
                        $end,
                        $room
                    );

                    if ($clash) {
                        throw new RuntimeException("Row #{$rowNum} ({$section->schoolClass->name}, {$row['day_of_week']} {$start}–{$end}): {$clash}");
                    }

                    Timetable::query()->create([
                        'academic_year_id' => $year->id,
                        'school_class_id' => $section->school_class_id,
                        'section_id' => $section->id,
                        'subject_id' => (int) $row['subject_id'],
                        'employee_id' => (int) $row['employee_id'],
                        'day_of_week' => $row['day_of_week'],
                        'start_time' => $start,
                        'end_time' => $end,
                        'room' => $room,
                    ]);

                    $savedCount++;
                }

                $scopeText = count($usedSectionIds) === 1
                    ? ($sectionsMap->first()->name === 'None' ? $sectionsMap->first()->schoolClass->name : "{$sectionsMap->first()->schoolClass->name} – {$sectionsMap->first()->name}")
                    : count($usedSectionIds).' classes';

                AuditLogService::record(
                    'timetable.bulk_saved',
                    'Timetable',
                    count($usedSectionIds) === 1 ? $usedSectionIds[0] : null,
                    ($replaceExisting ? 'Replaced' : 'Added')." {$savedCount} routine period(s) for {$scopeText}."
                );
            });
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        DataBackupService::snapshotSafe('timetable_bulk_saved');

        if (count($usedSectionIds) === 1) {
            $sec = $sectionsMap->first();
            $label = $sec->name === 'None' ? $sec->schoolClass->name : "{$sec->schoolClass->name} – {$sec->name}";

            return redirect()
                ->route('admin.timetable', ['section_id' => $sec->id])
                ->with('ok', "{$label}-এর মোট {$savedCount}টি রুটিন পিরিয়ড সফলভাবে সেভ হয়েছে!");
        }

        return redirect()
            ->route('admin.timetable')
            ->with('ok', count($usedSectionIds)."টি ক্লাসের মোট {$savedCount}টি রুটিন পিরিয়ড সফলভাবে সেভ হয়েছে!");
    }

    public function teacher(Request $request): View
    {
        $employee = $request->user()->employee;
        $entries = $employee
            ? Timetable::query()
                ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name'])
                ->where('employee_id', $employee->id)
                ->orderBy('start_time')
                ->get()
                ->groupBy('day_of_week')
            : collect();

        return view('shared.timetable', [
            'mode' => 'teacher',
            'days' => Timetable::DAYS,
            'entries' => $entries,
        ]);
    }

    public function student(Request $request): View
    {
        $student = $request->user()->student;
        $entries = $student
            ? Timetable::query()
                ->with(['subject:id,name', 'employee.user:id,name'])
                ->where('section_id', $student->section_id)
                ->orderBy('start_time')
                ->get()
                ->groupBy('day_of_week')
            : collect();

        return view('shared.timetable', [
            'mode' => 'student',
            'days' => Timetable::DAYS,
            'entries' => $entries,
        ]);
    }
}
