<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ResultCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function viewAttendance(Request $request): View
    {
        $teacher = $this->currentTeacher($request);
        $sections = $this->accessibleSections($teacher)
            ->loadCount(['students' => fn ($q) => $q->where('status', 'active')]);

        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? (string) $request->query('month')
            : now()->format('Y-m');
        [$year, $monthNum] = explode('-', $month);

        $sectionIds = $sections->pluck('id');
        $monthlySummary = [];

        if ($sectionIds->isNotEmpty()) {
            $monthRecords = Attendance::query()
                ->whereIn('section_id', $sectionIds)
                ->whereYear('date', (int) $year)
                ->whereMonth('date', (int) $monthNum)
                ->get(['section_id', 'date', 'attendance_time', 'status']);

            foreach ($monthRecords->groupBy('section_id') as $secId => $recs) {
                $total = $recs->count();
                $present = $recs->where('status', 'present')->count();
                $late = $recs->where('status', 'late')->count();
                $absent = $recs->where('status', 'absent')->count();
                $leave = $recs->where('status', 'leave')->count();
                $sessionsCount = $recs->map(fn ($r) => $r->date->toDateString().'|'.($r->attendance_time ?: '09:00'))->unique()->count();
                $rate = $total > 0 ? round((($present + $late) / $total) * 100, 1) : null;

                $monthlySummary[(int) $secId] = [
                    'sessions' => $sessionsCount,
                    'present' => $present,
                    'absent' => $absent,
                    'late' => $late,
                    'leave' => $leave,
                    'rate' => $rate,
                ];
            }
        }

        $selectedSection = null;
        $students = collect();
        $sessionColumns = [];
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

            $records = Attendance::query()
                ->with('subject:id,name')
                ->where('section_id', $selectedSection->id)
                ->whereYear('date', (int) $year)
                ->whereMonth('date', (int) $monthNum)
                ->orderBy('date')
                ->orderBy('attendance_time')
                ->get();

            // Group sessions per date so we know which dates have multiple times
            $sessionsByDate = [];
            foreach ($records as $r) {
                $dStr = $r->date->toDateString();
                $tStr = $r->attendance_time ?: '09:00';
                if (! isset($sessionsByDate[$dStr][$tStr])) {
                    $sessionsByDate[$dStr][$tStr] = ['subject_id' => $r->subject_id, 'subject_name' => $r->subject?->name];
                } elseif (! $sessionsByDate[$dStr][$tStr]['subject_name'] && $r->subject?->name) {
                    $sessionsByDate[$dStr][$tStr] = ['subject_id' => $r->subject_id, 'subject_name' => $r->subject?->name];
                }
            }
            ksort($sessionsByDate);

            foreach ($sessionsByDate as $dStr => $times) {
                ksort($times);
                $hasMultiple = count($times) > 1;
                foreach ($times as $tStr => $meta) {
                    $key = "{$dStr}|{$tStr}";
                    $timeLabel = preg_match('/^\d{2}:\d{2}$/', $tStr)
                        ? Carbon::createFromFormat('H:i', $tStr)->format('h:i A')
                        : $tStr;

                    $sessionColumns[] = [
                        'key' => $key,
                        'date' => $dStr,
                        'time' => $tStr,
                        'subject_id' => $meta['subject_id'],
                        'subject_name' => $meta['subject_name'],
                        'day_label' => date('d M', strtotime($dStr)),
                        'day_short' => date('d', strtotime($dStr)),
                        'time_label' => $timeLabel,
                        'show_time' => $hasMultiple,
                    ];
                }
            }

            foreach ($records as $r) {
                $key = $r->date->toDateString().'|'.($r->attendance_time ?: '09:00');
                $matrix[$r->student_id][$key] = $r->status;
            }
        }

        return view('shared.attendance-view', [
            'sections' => $sections,
            'monthlySummary' => $monthlySummary,
            'selectedSection' => $selectedSection,
            'month' => $month,
            'students' => $students,
            'sessionColumns' => $sessionColumns,
            'matrix' => $matrix,
            'isTeacher' => (bool) $teacher,
            'canTakeAttendance' => ! $request->user()->hasRole('super_admin'),
        ]);
    }

    public function attendanceReport(Request $request): View
    {
        $teacher = $this->currentTeacher($request);
        $sections = $this->accessibleSections($teacher);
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

        return view('shared.reports-attendance', [
            'sections' => $sections,
            'selectedSection' => $selectedSection,
            'month' => $month,
            'students' => $students,
            'dates' => $dates,
            'matrix' => $matrix,
            'isTeacher' => (bool) $teacher,
            'canTakeAttendance' => ! $request->user()->hasRole('super_admin'),
        ]);
    }

    public function academicReport(Request $request, ResultCalculatorService $calculator): View
    {
        $teacher = $this->currentTeacher($request);
        $sections = $this->accessibleSections($teacher);
        $exams = Exam::query()->orderByDesc('starts_on')->get();

        $selectedExam = null;
        $selectedSection = null;
        $summary = null;
        $subjectStats = [];
        $rows = [];
        $attendancePctByStudent = [];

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

            $studentIds = collect($rows)->pluck('student.id')->all();

            // Per-student attendance %
            if (! empty($studentIds)) {
                $attRows = Attendance::query()
                    ->whereIn('student_id', $studentIds)
                    ->selectRaw('student_id, status, count(*) as total')
                    ->groupBy('student_id', 'status')
                    ->get()
                    ->groupBy('student_id');

                foreach ($studentIds as $sid) {
                    $group = $attRows->get($sid, collect());
                    $total = (int) $group->sum('total');
                    $present = (int) $group->whereIn('status', ['present', 'late'])->sum('total');
                    $attendancePctByStudent[$sid] = $total > 0 ? round(($present / $total) * 100, 1) : null;
                }
            }

            $totalEvaluated = count($rows);
            $passedCount = collect($rows)->where('passed', true)->count();
            $failedCount = $totalEvaluated - $passedCount;
            $avgGpa = $totalEvaluated > 0
                ? round(collect($rows)->avg('gpa_numeric'), 2)
                : 0.00;
            $passRate = $totalEvaluated > 0 ? round(($passedCount / $totalEvaluated) * 100, 1) : 0.0;
            $topper = $rows[0] ?? null;

            $summary = [
                'evaluated' => $totalEvaluated,
                'passed' => $passedCount,
                'failed' => $failedCount,
                'pass_rate' => $passRate,
                'avg_gpa' => number_format($avgGpa, 2),
                'topper_name' => $topper ? $topper['student']->user->name : '—',
                'topper_gpa' => $topper ? $topper['gpa'] : '—',
            ];

            // Subject-wise analytics
            $subjects = Subject::query()
                ->where('school_class_id', $selectedSection->school_class_id)
                ->orderBy('name')
                ->get();

            $activeStudentIds = Student::query()
                ->where('section_id', $selectedSection->id)
                ->where('status', 'active')
                ->pluck('id');

            $marksBySubject = Mark::query()
                ->where('exam_id', $selectedExam->id)
                ->whereIn('student_id', $activeStudentIds)
                ->get()
                ->groupBy('subject_id');

            foreach ($subjects as $sub) {
                $subMarks = $marksBySubject->get($sub->id, collect());
                $appeared = $subMarks->count();
                if ($appeared === 0) {
                    continue;
                }

                $passed = $subMarks->filter(fn ($m) => (float) $m->marks_obtained >= (float) $sub->pass_marks)->count();
                $failed = $appeared - $passed;
                $scores = $subMarks->map(fn ($m) => (float) $m->marks_obtained);

                $subjectStats[] = [
                    'name' => $sub->name,
                    'code' => $sub->code,
                    'appeared' => $appeared,
                    'passed' => $passed,
                    'failed' => $failed,
                    'pass_rate' => round(($passed / $appeared) * 100, 1),
                    'avg' => round($scores->avg(), 1),
                    'highest' => $scores->max(),
                    'lowest' => $scores->min(),
                ];
            }
        }

        return view('shared.reports-academic', [
            'exams' => $exams,
            'sections' => $sections,
            'selectedExam' => $selectedExam,
            'selectedSection' => $selectedSection,
            'summary' => $summary,
            'subjectStats' => $subjectStats,
            'rows' => $rows,
            'attendancePctByStudent' => $attendancePctByStudent,
            'isTeacher' => (bool) $teacher,
        ]);
    }

    private function currentTeacher(Request $request): ?Employee
    {
        return $request->user()->hasRole('teacher') ? $request->user()->employee : null;
    }

    private function accessibleSections(?Employee $teacher)
    {
        $query = Section::query()->with('schoolClass:id,name,sort_order');

        if ($teacher) {
            $ids = $teacher->assignments()->pluck('section_id')->unique();
            $query->whereIn('id', $ids);
        }

        return $query->get()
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
        abort_if(
            $teacher && ! $teacher->teachesSection($section->school_class_id, $section->id),
            403,
            'You are not assigned to this class section.'
        );
    }
}
