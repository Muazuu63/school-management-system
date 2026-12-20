<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $teacher = $this->currentTeacher($request);
        $sections = $this->accessibleSections($teacher);
        $date = $request->date('date')?->toDateString() ?? today()->toDateString();
        $selectedSection = null;
        $students = collect();
        $existing = [];

        if ($request->filled('section_id')) {
            $selectedSection = Section::query()->with('schoolClass:id,name')->findOrFail($request->integer('section_id'));
            $this->authorizeSection($teacher, $selectedSection);

            $students = Student::query()
                ->with('user:id,name')
                ->where('section_id', $selectedSection->id)
                ->where('status', 'active')
                ->orderBy('roll')
                ->get();

            $existing = Attendance::query()
                ->where('section_id', $selectedSection->id)
                ->where('date', $date)
                ->pluck('status', 'student_id')
                ->all();
        }

        return view('shared.attendance', [
            'sections' => $sections,
            'selectedSection' => $selectedSection,
            'date' => $date,
            'students' => $students,
            'existing' => $existing,
            'isTeacher' => (bool) $teacher,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'status' => ['required', 'array'],
            'status.*' => ['required', 'in:present,absent,late,leave'],
        ]);

        $section = Section::query()->findOrFail($data['section_id']);
        $teacher = $this->currentTeacher($request);
        $this->authorizeSection($teacher, $section);

        $validStudentIds = Student::query()
            ->where('section_id', $section->id)
            ->where('status', 'active')
            ->pluck('id')
            ->flip();

        $saved = 0;
        foreach ($data['status'] as $studentId => $status) {
            if (! $validStudentIds->has((int) $studentId)) {
                continue;
            }
            Attendance::query()->updateOrCreate(
                ['student_id' => (int) $studentId, 'date' => $data['date']],
                [
                    'school_class_id' => $section->school_class_id,
                    'section_id' => $section->id,
                    'status' => $status,
                    'marked_by' => $request->user()->id,
                ]
            );
            $saved++;
        }

        return back()->with('ok', "Attendance saved for {$saved} student(s).");
    }

    private function currentTeacher(Request $request): ?Employee
    {
        return $request->user()->hasRole('teacher') ? $request->user()->employee : null;
    }

    private function accessibleSections(?Employee $teacher)
    {
        $query = Section::query()->with('schoolClass:id,name')->orderBy('school_class_id')->orderBy('name');

        if ($teacher) {
            $sectionIds = $teacher->assignments()->pluck('section_id')->unique();
            $query->whereIn('id', $sectionIds);
        }

        return $query->get();
    }

    private function authorizeSection(?Employee $teacher, Section $section): void
    {
        abort_if($teacher && ! $teacher->teachesSection($section->school_class_id, $section->id), 403, 'You are not assigned to this class section.');
    }
}
