<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Exam;
use App\Models\Setting;
use App\Models\Student;
use App\Services\ResultCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ResultCardController extends Controller
{
    public function show(Request $request, Exam $exam, Student $student, ResultCalculatorService $calculator): View
    {
        $user = $request->user();
        $student->load(['user:id,name', 'schoolClass:id,name', 'section:id,name', 'academicYear:id,name']);

        if ($user->hasRole('teacher')) {
            $teacher = $user->employee;
            abort_unless($teacher && $teacher->teachesSection($student->school_class_id, $student->section_id), 403, 'You are not assigned to this student\'s section.');
        } elseif ($user->hasRole('student')) {
            abort_unless($student->user_id === $user->id && $exam->is_published, 403);
        } elseif ($user->hasRole('parent')) {
            abort_unless($student->parent_user_id === $user->id && $exam->is_published, 403);
        } else {
            abort_unless($user->hasRole('super_admin', 'admin'), 403);
        }

        // Teachers & admins see all entered marks; students/parents only see approved published marks
        $approvedOnly = $user->hasRole('student', 'parent');
        $result = $calculator->resultForStudent($exam->id, $student, $approvedOnly);

        $attendanceCounts = Attendance::query()
            ->where('student_id', $student->id)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $totalAtt = array_sum($attendanceCounts);
        $presentAtt = ($attendanceCounts['present'] ?? 0) + ($attendanceCounts['late'] ?? 0);
        $attendancePct = $totalAtt > 0 ? round(($presentAtt / $totalAtt) * 100, 1) : 0;

        return view('shared.result-card', [
            'school' => Setting::allMap(),
            'exam' => $exam,
            'student' => $student,
            'result' => $result,
            'attendanceCounts' => $attendanceCounts,
            'totalAtt' => $totalAtt,
            'attendancePct' => $attendancePct,
            'isPublishedView' => $approvedOnly,
        ]);
    }
}
