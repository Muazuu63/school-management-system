<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Exam;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherAssignment;
use App\Services\ResultCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentPortalController extends Controller
{
    public function classes(Request $request): View
    {
        $student = $this->currentStudent($request);
        $student->load(['schoolClass:id,name', 'section:id,name', 'academicYear:id,name']);

        $subjects = Subject::query()
            ->where('school_class_id', $student->school_class_id)
            ->orderBy('name')
            ->get();

        $assignments = TeacherAssignment::query()
            ->with('employee.user:id,name')
            ->where('school_class_id', $student->school_class_id)
            ->where('section_id', $student->section_id)
            ->get();

        $classTeacher = $assignments->firstWhere('is_class_teacher', true)?->employee?->user?->name;
        $teachersBySubject = $assignments
            ->filter(fn ($a) => $a->subject_id !== null)
            ->keyBy('subject_id');

        return view('student.classes', [
            'student' => $student,
            'subjects' => $subjects,
            'classTeacher' => $classTeacher,
            'teachersBySubject' => $teachersBySubject,
        ]);
    }

    public function results(Request $request, ResultCalculatorService $calculator): View
    {
        $student = $this->currentStudent($request);
        $student->load(['schoolClass:id,name', 'section:id,name']);

        $exams = Exam::query()
            ->where('is_published', true)
            ->orderByDesc('starts_on')
            ->get();

        $results = $exams->map(function (Exam $exam) use ($student, $calculator) {
            $calc = $calculator->resultForStudent($exam->id, $student, true);

            return [
                'exam' => $exam,
                'result' => $calc,
            ];
        })->filter(fn ($row) => $row['result'] !== null)->values();

        return view('student.results', [
            'student' => $student,
            'results' => $results,
        ]);
    }

    public function paymentDues(Request $request): View
    {
        $student = $this->currentStudent($request);

        $dues = FeeInvoice::query()
            ->with('feeHead:id,name')
            ->where('student_id', $student->id)
            ->where('status', '!=', 'paid')
            ->orderBy('due_date')
            ->get();

        $totalDue = $dues->reduce(fn ($carry, $inv) => bcadd($carry, $inv->dueAmount(), 2), '0.00');
        $overdueCount = $dues->filter(fn ($inv) => $inv->due_date && $inv->due_date->isPast())->count();

        return view('student.payment-dues', [
            'student' => $student,
            'dues' => $dues,
            'totalDue' => $totalDue,
            'overdueCount' => $overdueCount,
        ]);
    }

    public function paymentDetails(Request $request): View
    {
        $student = $this->currentStudent($request);

        $payments = FeePayment::query()
            ->with(['invoice:id,invoice_no,title,period,amount,status', 'receiver:id,name'])
            ->whereHas('invoice', fn ($q) => $q->where('student_id', $student->id))
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->get();

        $totalPaid = $payments->reduce(fn ($carry, $p) => bcadd($carry, (string) $p->amount, 2), '0.00');

        return view('student.payment-details', [
            'student' => $student,
            'payments' => $payments,
            'totalPaid' => $totalPaid,
        ]);
    }

    private function currentStudent(Request $request): Student
    {
        $student = $request->user()->student;
        abort_unless($student !== null, 403, 'Student profile not linked to this account.');

        return $student;
    }
}
