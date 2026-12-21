<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Exam;
use App\Models\Mark;
use App\Models\Section;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Services\ResultCalculatorService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function attendanceExcel(Request $request): StreamedResponse|View
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $section = Section::query()->with('schoolClass:id,name')->findOrFail((int) $data['section_id']);
        $this->authorizeSection($request, $section);

        $month = $data['month'] ?? null;
        $label = $section->name === 'None' ? $section->schoolClass->name : "{$section->schoolClass->name} - {$section->name}";
        $schoolName = Setting::getValue('school_name', 'EduCore School');
        $periodLabel = $month ? 'Month: '.date('F Y', strtotime($month.'-01')) : 'All Recorded Dates';

        $exportData = $this->buildAttendanceExportData($section, $month);
        $dates = $exportData['dates'];
        $rows = $exportData['rows'];
        $totals = $exportData['totals'];

        // Show preview first unless ?download=1 is passed
        if (! $request->boolean('download')) {
            $isTeacher = $request->user()->hasRole('teacher');
            $exportRoute = $isTeacher ? 'teacher.exports.attendance' : 'admin.exports.attendance';
            $backRoute = $isTeacher ? 'teacher.attendance' : 'admin.attendance';

            $downloadParams = array_filter([
                'section_id' => $section->id,
                'month' => $month,
                'download' => 1,
            ]);

            return view('shared.attendance-export-preview', [
                'schoolName' => $schoolName,
                'section' => $section,
                'label' => $label,
                'month' => $month,
                'periodLabel' => $periodLabel,
                'dates' => $dates,
                'rows' => $rows,
                'totals' => $totals,
                'exportRoute' => $exportRoute,
                'backRoute' => $backRoute,
                'downloadUrl' => route($exportRoute, $downloadParams),
            ]);
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Attendance');

        // Headers
        $headers = ['Serial No', 'Student Name', 'Student ID'];
        foreach ($dates as $d) {
            $headers[] = date('d M', strtotime($d));
        }
        $headers = array_merge($headers, ['Present', 'Absent', 'Late', 'Leave', 'Total Days', 'Attendance %']);

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', "{$schoolName} — Total Attendance Sheet");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', "Class: {$label}   |   {$periodLabel}");
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerRow = 4;
        foreach ($headers as $idx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $h);
        }
        $this->styleHeaderRow($sheet, "A{$headerRow}:{$lastCol}{$headerRow}");

        $rowNum = $headerRow + 1;
        foreach ($rows as $row) {
            $sheet->setCellValue("A{$rowNum}", $row['serial']);
            $sheet->setCellValueExplicit("B{$rowNum}", $row['name'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowNum}", $row['student_no'], DataType::TYPE_STRING);

            $colIdx = 4;
            foreach ($dates as $d) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++);
                $sheet->setCellValue("{$col}{$rowNum}", $row['cells'][$d]['short']);
            }

            foreach ([$row['present'], $row['absent'], $row['late'], $row['leave'], $row['total_days'], "{$row['percent']}%"] as $summaryVal) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++);
                $sheet->setCellValue("{$col}{$rowNum}", $summaryVal);
            }

            $rowNum++;
        }

        $this->autoSizeColumns($sheet, count($headers));

        $fileName = 'attendance_'.Str::slug($label).($month ? "_{$month}" : '_all').'.xlsx';

        return $this->streamSpreadsheet($spreadsheet, $fileName);
    }

    /**
     * Build the exact cell matrix and summary stats shared by both Preview and .xlsx download.
     */
    private function buildAttendanceExportData(Section $section, ?string $month): array
    {
        $students = Student::query()
            ->with('user:id,name')
            ->where('section_id', $section->id)
            ->where('status', 'active')
            ->orderBy('roll')
            ->get();

        $attQuery = Attendance::query()->where('section_id', $section->id);
        if ($month) {
            [$y, $m] = explode('-', $month);
            $attQuery->whereYear('date', (int) $y)->whereMonth('date', (int) $m);
        }
        $records = $attQuery->orderBy('date')->orderBy('attendance_time')->get();

        $dates = $records
            ->map(fn ($r) => $r->date->toDateString())
            ->unique()
            ->sort()
            ->values();

        $matrix = [];
        foreach ($records as $r) {
            $matrix[$r->student_id][$r->date->toDateString()] = $r->status;
        }

        $statusShort = ['present' => 'P', 'absent' => 'A', 'late' => 'L', 'leave' => 'Lv'];
        $rows = [];
        $totals = ['present' => 0, 'absent' => 0, 'late' => 0, 'leave' => 0, 'total_marks' => 0];

        foreach ($students as $i => $st) {
            $counts = ['present' => 0, 'absent' => 0, 'late' => 0, 'leave' => 0];
            $cells = [];

            foreach ($dates as $d) {
                $status = $matrix[$st->id][$d] ?? null;
                if ($status) {
                    $counts[$status]++;
                    $totals[$status]++;
                    $cells[$d] = ['status' => $status, 'short' => $statusShort[$status] ?? $status];
                } else {
                    $cells[$d] = ['status' => null, 'short' => '-'];
                }
            }

            $totalDays = array_sum($counts);
            $totals['total_marks'] += $totalDays;
            $percent = $totalDays > 0 ? round((($counts['present'] + $counts['late']) / $totalDays) * 100, 1) : 0;

            $rows[] = [
                'serial' => $i + 1,
                'name' => $st->user->name,
                'student_no' => $st->student_no,
                'cells' => $cells,
                'present' => $counts['present'],
                'absent' => $counts['absent'],
                'late' => $counts['late'],
                'leave' => $counts['leave'],
                'total_days' => $totalDays,
                'percent' => $percent,
            ];
        }

        $totals['avg_percent'] = $totals['total_marks'] > 0
            ? round((($totals['present'] + $totals['late']) / $totals['total_marks']) * 100, 1)
            : 0;

        return [
            'dates' => $dates,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    public function subjectMarksExcel(Request $request, ResultCalculatorService $calculator): StreamedResponse
    {
        $data = $request->validate([
            'exam_id' => ['required', 'exists:exams,id'],
            'section_id' => ['required', 'exists:sections,id'],
            'subject_id' => ['required', 'exists:subjects,id'],
        ]);

        $exam = Exam::query()->findOrFail((int) $data['exam_id']);
        $section = Section::query()->with('schoolClass:id,name')->findOrFail((int) $data['section_id']);
        $subject = Subject::query()->findOrFail((int) $data['subject_id']);

        $this->authorizeSection($request, $section);

        $label = $section->name === 'None' ? $section->schoolClass->name : "{$section->schoolClass->name} - {$section->name}";
        $students = Student::query()
            ->with('user:id,name')
            ->where('section_id', $section->id)
            ->where('status', 'active')
            ->orderBy('roll')
            ->get();

        $marks = Mark::query()
            ->where('exam_id', $exam->id)
            ->where('subject_id', $subject->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->get()
            ->keyBy('student_id');

        $scales = $calculator->gradeScales();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Subject Marks');

        $schoolName = Setting::getValue('school_name', 'EduCore School');
        $headers = ['Serial No', 'Student Name', 'Student ID', 'Marks Obtained', 'Full Marks', 'Percent %', 'Grade', 'GPA Point', 'Status'];
        $lastCol = 'I';

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', "{$schoolName} — {$exam->name}");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', "Class: {$label}   |   Subject: {$subject->name} ({$subject->code})   |   Full Marks: {$subject->full_marks}");
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerRow = 4;
        foreach ($headers as $idx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $h);
        }
        $this->styleHeaderRow($sheet, "A{$headerRow}:{$lastCol}{$headerRow}");

        $rowNum = $headerRow + 1;
        foreach ($students as $i => $st) {
            $m = $marks->get($st->id);
            $sheet->setCellValue("A{$rowNum}", $i + 1);
            $sheet->setCellValueExplicit("B{$rowNum}", $st->user->name, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowNum}", $st->student_no, DataType::TYPE_STRING);

            if ($m) {
                $full = max((float) $m->full_marks, 1.0);
                $pct = round(((float) $m->marks_obtained / $full) * 100, 2);
                $scale = $calculator->gradeForPercent($pct, $scales);

                $sheet->setCellValue("D{$rowNum}", (float) $m->marks_obtained);
                $sheet->setCellValue("E{$rowNum}", (float) $m->full_marks);
                $sheet->setCellValue("F{$rowNum}", $pct);
                $sheet->setCellValue("G{$rowNum}", $scale?->letter ?? 'F');
                $sheet->setCellValue("H{$rowNum}", (float) ($scale?->gpa_point ?? 0));
                $sheet->setCellValue("I{$rowNum}", ucfirst($m->status));
            } else {
                $sheet->setCellValue("D{$rowNum}", '-');
                $sheet->setCellValue("E{$rowNum}", (float) $subject->full_marks);
                $sheet->setCellValue("F{$rowNum}", '-');
                $sheet->setCellValue("G{$rowNum}", '-');
                $sheet->setCellValue("H{$rowNum}", '-');
                $sheet->setCellValue("I{$rowNum}", 'Pending');
            }
            $rowNum++;
        }

        $this->autoSizeColumns($sheet, count($headers));

        $fileName = 'marks_'.Str::slug($label).'_'.Str::slug($subject->name).'.xlsx';

        return $this->streamSpreadsheet($spreadsheet, $fileName);
    }

    public function examResultsExcel(Request $request, Exam $exam, ResultCalculatorService $calculator): StreamedResponse
    {
        $data = $request->validate([
            'section_id' => ['required', 'exists:sections,id'],
        ]);

        $section = Section::query()->with('schoolClass:id,name')->findOrFail((int) $data['section_id']);
        $this->authorizeSection($request, $section);

        $label = $section->name === 'None' ? $section->schoolClass->name : "{$section->schoolClass->name} - {$section->name}";
        $subjects = Subject::query()->where('school_class_id', $section->school_class_id)->orderBy('name')->get();
        $rows = $calculator->buildMeritList($exam->id, $section->school_class_id, $section->id, false);

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Result Sheet');

        $headers = ['Rank', 'Student Name', 'Student ID'];
        foreach ($subjects as $sub) {
            $headers[] = $sub->name;
        }
        $headers = array_merge($headers, ['Total Obtained', 'Full Marks', 'GPA', 'Grade', 'Status']);

        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $schoolName = Setting::getValue('school_name', 'EduCore School');

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', "{$schoolName} — Tabulation / Result Sheet");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', "Exam: {$exam->name}   |   Class: {$label}");
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $headerRow = 4;
        foreach ($headers as $idx => $h) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$col}{$headerRow}", $h);
        }
        $this->styleHeaderRow($sheet, "A{$headerRow}:{$lastCol}{$headerRow}");

        $rowNum = $headerRow + 1;
        foreach ($rows as $row) {
            $sheet->setCellValue("A{$rowNum}", $row['rank']);
            $sheet->setCellValueExplicit("B{$rowNum}", $row['student']->user->name, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowNum}", $row['student']->student_no, DataType::TYPE_STRING);

            $subMap = collect($row['subjects'])->keyBy('code');
            $colIdx = 4;
            foreach ($subjects as $sub) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++);
                $entry = $subMap->get($sub->code);
                $sheet->setCellValue("{$col}{$rowNum}", $entry ? (float) $entry['obtained'] : '-');
            }

            foreach ([(float) $row['total_obtained'], (float) $row['total_full'], (float) $row['gpa'], $row['letter'], $row['passed'] ? 'Passed' : 'Failed'] as $val) {
                $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIdx++);
                $sheet->setCellValue("{$col}{$rowNum}", $val);
            }
            $rowNum++;
        }

        $this->autoSizeColumns($sheet, count($headers));

        $fileName = 'results_'.Str::slug($exam->name).'_'.Str::slug($label).'.xlsx';

        return $this->streamSpreadsheet($spreadsheet, $fileName);
    }

    private function authorizeSection(Request $request, Section $section): void
    {
        $user = $request->user();
        abort_unless($user->hasRole('super_admin', 'admin', 'teacher'), 403);

        if ($user->hasRole('teacher')) {
            /** @var Employee|null $teacher */
            $teacher = $user->employee;
            abort_unless($teacher && $teacher->teachesSection($section->school_class_id, $section->id), 403, 'You are not assigned to this class section.');
        }
    }

    private function styleHeaderRow($sheet, string $range): void
    {
        $sheet->getStyle($range)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('B45309');
        $sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function autoSizeColumns($sheet, int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            $col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $fileName): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ]);
    }
}
