<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Subject;
use App\Models\Timetable;
use App\Services\TimetableClashService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TimetableController extends Controller
{
    public function admin(Request $request): View
    {
        $sectionId = $request->integer('section_id');
        $entries = Timetable::query()
            ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name', 'employee.user:id,name'])
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        return view('shared.timetable', [
            'mode' => 'admin',
            'days' => Timetable::DAYS,
            'entries' => $entries,
            'sections' => Section::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get(),
            'subjects' => Subject::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name')->get(),
            'teachers' => Employee::query()->with('user:id,name')->where('status', 'active')->get(),
            'selectedSectionId' => $sectionId ?: null,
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
