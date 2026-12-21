<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ResultCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherPortalController extends Controller
{
    public function classes(Request $request): View
    {
        $teacher = $this->teacher($request);
        $sections = $this->assignedSections($teacher)
            ->loadCount(['students' => fn ($q) => $q->where('status', 'active')]);

        $assignmentsBySection = $teacher
            ? $teacher->assignments()->with('subject:id,name,code')->get()->groupBy('section_id')
            : collect();

        return view('teacher.classes', [
            'sections' => $sections,
            'assignmentsBySection' => $assignmentsBySection,
        ]);
    }

    public function subjects(Request $request): View
    {
        $teacher = $this->teacher($request);
        $assignedSections = $this->assignedSections($teacher);
        $sectionsByClass = $assignedSections->groupBy('school_class_id');

        // Always build Subject List's classes strictly from Class List's assigned sections
        // so Class List, Subject List, Student List & Exam Schedule always match 1:1.
        $classes = $assignedSections->pluck('schoolClass')
            ->filter()
            ->unique('id')
            ->sortBy(fn ($cls) => sprintf('%04d-%s', $cls->sort_order ?? 999, $cls->name))
            ->values();

        $allowedClassIds = $classes->pluck('id');

        $assignments = $teacher
            ? $teacher->assignments()->with(['schoolClass:id,name', 'section:id,name', 'subject'])->get()
            : collect();

        $specificSubjectIds = $assignments
            ->whereIn('school_class_id', $allowedClassIds)
            ->pluck('subject_id')
            ->filter()
            ->unique();
        $classTeacherClassIds = $assignments
            ->where('is_class_teacher', true)
            ->whereIn('school_class_id', $allowedClassIds)
            ->pluck('school_class_id')
            ->unique();

        $allSubjects = ($allowedClassIds->isNotEmpty() && ($specificSubjectIds->isNotEmpty() || $classTeacherClassIds->isNotEmpty()))
            ? Subject::query()
                ->with('schoolClass:id,name')
                ->whereIn('school_class_id', $allowedClassIds)
                ->where(function ($q) use ($specificSubjectIds, $classTeacherClassIds) {
                    if ($specificSubjectIds->isNotEmpty()) {
                        $q->orWhereIn('id', $specificSubjectIds);
                    }
                    if ($classTeacherClassIds->isNotEmpty()) {
                        $q->orWhereIn('school_class_id', $classTeacherClassIds);
                    }
                })
                ->orderBy('school_class_id')
                ->orderBy('name')
                ->get()
            : collect();

        $subjectsCountByClass = $allSubjects->groupBy('school_class_id')->map->count();

        $selectedClassId = $request->integer('class_id') ?: null;
        if ($selectedClassId) {
            abort_unless($classes->contains('id', $selectedClassId), 403, 'You are not assigned to this class.');
        }

        $selectedClass = $selectedClassId ? $classes->firstWhere('id', $selectedClassId) : null;
        $subjects = $selectedClass ? $allSubjects->where('school_class_id', $selectedClass->id)->values() : collect();

        return view('teacher.subjects', [
            'classes' => $classes,
            'subjectsCountByClass' => $subjectsCountByClass,
            'selectedClass' => $selectedClass,
            'subjects' => $subjects,
            'sectionsByClass' => $sectionsByClass,
        ]);
    }

    public function attendanceReport(Request $request): View
    {
        $teacher = $this->teacher($request);
        $sections = $this->assignedSections($teacher);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? (string) $request->query('month')
            : now()->format('Y-m');

        $selectedSection = null;
        $students = collect();
        $dates = collect();
        $matrix = [];

        if ($request->filled('section_id')) {
            $selectedSection = Section::query()->with('schoolClass:id,name')->findOrFail($request->integer('section_id'));
            $this->authorizeSection($teacher, $selectedSection);

            $students = Student::query()
                ->with('user:id,name')
                ->where('section_id', $selectedSection->id)
                ->where('status', 'active')
                ->orderBy('roll')
                ->get();

            [$year, $monthNum] = explode('-', $month);
            $records = Attendance::query()
                ->where('section_id', $selectedSection->id)
                ->whereYear('date', (int) $year)
                ->whereMonth('date', (int) $monthNum)
                ->orderBy('date')
                ->get();

            $dates = $records->map(fn ($r) => $r->date->toDateString())->unique()->sort()->values();
            foreach ($records as $r) {
                $matrix[$r->student_id][$r->date->toDateString()] = $r->status;
            }
        }

        return view('teacher.attendance-report', [
            'sections' => $sections,
            'selectedSection' => $selectedSection,
            'month' => $month,
            'students' => $students,
            'dates' => $dates,
            'matrix' => $matrix,
        ]);
    }

    public function exams(Request $request): View
    {
        $teacher = $this->teacher($request);
        $assignedSections = $this->assignedSections($teacher);
        $sectionsByClass = $assignedSections->groupBy('school_class_id');

        $classes = $assignedSections->pluck('schoolClass')
            ->filter()
            ->unique('id')
            ->sortBy(fn ($cls) => sprintf('%04d-%s', $cls->sort_order ?? 999, $cls->name))
            ->values();

        $exams = Exam::query()->with('academicYear:id,name')->withCount('marks')->orderByDesc('starts_on')->get();

        $selectedClassId = $request->integer('class_id') ?: null;
        if ($selectedClassId) {
            abort_unless($classes->contains('id', $selectedClassId), 403, 'You are not assigned to this class.');
        }

        $selectedClass = $selectedClassId ? $classes->firstWhere('id', $selectedClassId) : null;
        $classSubjects = $selectedClass
            ? Subject::query()->where('school_class_id', $selectedClass->id)->orderBy('name')->get()
            : collect();
        $firstSection = $selectedClass
            ? $sectionsByClass->get($selectedClass->id, collect())->first()
            : null;
        $classSections = $selectedClass
            ? $sectionsByClass->get($selectedClass->id, collect())
            : collect();

        $subjectCountByClass = $classes->isNotEmpty()
            ? Subject::query()
                ->whereIn('school_class_id', $classes->pluck('id'))
                ->selectRaw('school_class_id, COUNT(*) as cnt')
                ->groupBy('school_class_id')
                ->pluck('cnt', 'school_class_id')
            : collect();

        return view('teacher.exams', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'classSubjects' => $classSubjects,
            'classSections' => $classSections,
            'firstSection' => $firstSection,
            'subjectCountByClass' => $subjectCountByClass,
            'sectionsByClass' => $sectionsByClass,
            'exams' => $exams,
        ]);
    }

    public function results(Request $request, ResultCalculatorService $calculator): View
    {
        $teacher = $this->teacher($request);
        $sections = $this->assignedSections($teacher);
        $exams = Exam::query()->orderByDesc('starts_on')->get();

        $selectedExam = null;
        $selectedSection = null;
        $rows = [];

        if ($request->filled(['exam_id', 'section_id'])) {
            $selectedExam = Exam::query()->findOrFail($request->integer('exam_id'));
            $selectedSection = Section::query()->with('schoolClass:id,name')->findOrFail($request->integer('section_id'));
            $this->authorizeSection($teacher, $selectedSection);

            $rows = $calculator->buildMeritList(
                $selectedExam->id,
                $selectedSection->school_class_id,
                $selectedSection->id,
                false
            );
        }

        return view('teacher.results', [
            'exams' => $exams,
            'sections' => $sections,
            'selectedExam' => $selectedExam,
            'selectedSection' => $selectedSection,
            'rows' => $rows,
        ]);
    }

    public function students(Request $request): View
    {
        $teacher = $this->teacher($request);
        $sections = $this->assignedSections($teacher)
            ->loadCount(['students' => fn ($q) => $q->where('status', 'active')]);
        $sectionIds = $sections->pluck('id');
        $selectedSectionId = $request->integer('section_id') ?: null;
        $searchTerm = trim($request->string('q')->toString());

        if ($selectedSectionId) {
            abort_unless($sectionIds->contains($selectedSectionId), 403, 'You are not assigned to this class section.');
        }

        $selectedSection = $selectedSectionId ? $sections->firstWhere('id', $selectedSectionId) : null;
        $showStudents = $selectedSection !== null || $searchTerm !== '';

        $students = ($showStudents && $sectionIds->isNotEmpty())
            ? Student::query()
                ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name'])
                ->whereIn('section_id', $selectedSectionId ? [$selectedSectionId] : $sectionIds)
                ->where('status', 'active')
                ->when($searchTerm !== '', function ($query) use ($searchTerm) {
                    $term = '%'.$searchTerm.'%';
                    $query->where(function ($q) use ($term) {
                        $q->where('student_no', 'like', $term)
                            ->orWhere('guardian_phone', 'like', $term)
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                    });
                })
                ->orderBy('school_class_id')
                ->orderBy('section_id')
                ->orderBy('roll')
                ->paginate(100)
                ->withQueryString()
            : collect();

        $latestExam = Exam::query()->orderByDesc('starts_on')->first();

        return view('teacher.students', [
            'sections' => $sections,
            'selectedSectionId' => $selectedSectionId,
            'selectedSection' => $selectedSection,
            'showStudents' => $showStudents,
            'searchTerm' => $searchTerm,
            'students' => $students,
            'latestExam' => $latestExam,
        ]);
    }

    private function teacher(Request $request): ?Employee
    {
        return $request->user()->employee;
    }

    private function assignedSections(?Employee $teacher)
    {
        if (! $teacher) {
            return collect();
        }

        $ids = $teacher->assignments()->pluck('section_id')->unique();

        return Section::query()
            ->with('schoolClass:id,name,sort_order')
            ->whereIn('id', $ids)
            ->get()
            ->sortBy(fn (Section $sec) => sprintf(
                '%04d-%s-%s',
                $sec->schoolClass?->sort_order ?? 999,
                $sec->schoolClass?->name ?? '',
                $sec->name
            ))
            ->values();
    }

    private function authorizeSection(?Employee $teacher, Section $section): void
    {
        abort_unless($teacher && $teacher->teachesSection($section->school_class_id, $section->id), 403, 'You are not assigned to this class section.');
    }
}
