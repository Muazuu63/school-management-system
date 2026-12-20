<?php

namespace App\Services;

use App\Models\GradeScale;
use App\Models\Mark;
use App\Models\Student;
use Illuminate\Support\Collection;

class ResultCalculatorService
{
    public function gradeScales(): Collection
    {
        return GradeScale::query()->orderByDesc('min_percent')->get();
    }

    public function gradeForPercent(float $percent, ?Collection $scales = null): ?GradeScale
    {
        $scales ??= $this->gradeScales();

        return $scales->first(fn (GradeScale $g) => $percent >= (float) $g->min_percent)
            ?? $scales->last();
    }

    /**
     * Build ranked merit list for an exam and class (optionally scoped to section).
     * When $approvedOnly is true, only approved marks count toward published results.
     */
    public function buildMeritList(int $examId, int $classId, ?int $sectionId = null, bool $approvedOnly = true): array
    {
        $scales = $this->gradeScales();

        $students = Student::query()
            ->with(['user:id,name', 'section:id,name', 'schoolClass:id,name'])
            ->where('school_class_id', $classId)
            ->where('status', 'active')
            ->when($sectionId, fn ($q) => $q->where('section_id', $sectionId))
            ->get();

        if ($students->isEmpty()) {
            return [];
        }

        $marksByStudent = Mark::query()
            ->with('subject:id,name,code,pass_marks,is_optional')
            ->where('exam_id', $examId)
            ->whereIn('student_id', $students->pluck('id'))
            ->when($approvedOnly, fn ($q) => $q->where('status', 'approved'))
            ->get()
            ->groupBy('student_id');

        $rows = [];

        foreach ($students as $student) {
            $studentMarks = $marksByStudent->get($student->id);
            if (! $studentMarks || $studentMarks->isEmpty()) {
                continue;
            }

            $subjects = [];
            $failed = false;
            $corePoints = [];
            $totalObtained = '0.00';
            $totalFull = '0.00';

            foreach ($studentMarks->sortBy(fn ($m) => $m->subject->name) as $mark) {
                $full = max((float) $mark->full_marks, 1.0);
                $obtained = (float) $mark->marks_obtained;
                $percent = ($obtained / $full) * 100.0;
                $scale = $this->gradeForPercent($percent, $scales);
                $isOptional = (bool) ($mark->subject->is_optional ?? false);
                $subjectPassed = $scale ? (bool) $scale->is_passing : ($obtained >= (float) $mark->subject->pass_marks);

                if (! $isOptional && ! $subjectPassed) {
                    $failed = true;
                }

                $point = $scale ? (float) $scale->gpa_point : 0.0;
                if (! $isOptional) {
                    $corePoints[] = $point;
                }

                $totalObtained = bcadd($totalObtained, (string) $mark->marks_obtained, 2);
                $totalFull = bcadd($totalFull, (string) $mark->full_marks, 2);

                $subjects[] = [
                    'subject' => $mark->subject->name,
                    'code' => $mark->subject->code,
                    'obtained' => (string) $mark->marks_obtained,
                    'full' => (string) $mark->full_marks,
                    'percent' => round($percent, 2),
                    'letter' => $scale?->letter ?? 'F',
                    'gpa_point' => number_format($point, 2),
                    'passed' => $subjectPassed,
                    'status' => $mark->status,
                ];
            }

            $gpa = $failed || empty($corePoints)
                ? 0.0
                : round(array_sum($corePoints) / count($corePoints), 2);

            $letter = $failed
                ? 'F'
                : ($scales->first(fn (GradeScale $g) => $gpa >= (float) $g->gpa_point)?->letter ?? 'F');

            $rows[] = [
                'student' => $student,
                'subjects' => $subjects,
                'total_obtained' => $totalObtained,
                'total_full' => $totalFull,
                'gpa' => number_format($gpa, 2),
                'gpa_numeric' => $gpa,
                'letter' => $letter,
                'passed' => ! $failed,
            ];
        }

        usort($rows, fn ($a, $b) => [$b['passed'], $b['gpa_numeric'], (float) $b['total_obtained']]
            <=> [$a['passed'], $a['gpa_numeric'], (float) $a['total_obtained']]);

        foreach ($rows as $i => &$row) {
            $row['rank'] = $i + 1;
        }

        return $rows;
    }

    public function resultForStudent(int $examId, Student $student, bool $approvedOnly = true): ?array
    {
        $list = $this->buildMeritList($examId, (int) $student->school_class_id, (int) $student->section_id, $approvedOnly);

        foreach ($list as $row) {
            if ((int) $row['student']->id === (int) $student->id) {
                return $row;
            }
        }

        return null;
    }
}
