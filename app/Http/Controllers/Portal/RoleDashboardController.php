<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Book;
use App\Models\BookIssue;
use App\Models\Exam;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Mark;
use App\Models\Notice;
use App\Models\Timetable;
use App\Services\ResultCalculatorService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleDashboardController extends Controller
{
    public function teacher(Request $request): View
    {
        $employee = $request->user()->employee;
        $todayName = now()->format('l');

        $assignments = $employee
            ? $employee->assignments()->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name'])->get()
            : collect();

        $todaySchedule = $employee
            ? Timetable::query()
                ->with(['schoolClass:id,name', 'section:id,name', 'subject:id,name'])
                ->where('employee_id', $employee->id)
                ->where('day_of_week', $todayName)
                ->orderBy('start_time')
                ->get()
            : collect();

        $returnedMarks = Mark::query()
            ->where('entered_by', $request->user()->id)
            ->where('status', 'returned')
            ->count();

        $notices = Notice::query()->whereIn('audience', ['all', 'teachers'])->latest('published_at')->take(5)->get();

        return view('dashboards.teacher', [
            'employee' => $employee,
            'assignments' => $assignments,
            'todaySchedule' => $todaySchedule,
            'returnedMarks' => $returnedMarks,
            'notices' => $notices,
        ]);
    }

    public function student(Request $request, ResultCalculatorService $calculator): View
    {
        $student = $request->user()->student?->load(['schoolClass:id,name', 'section:id,name', 'academicYear:id,name']);
        $todayName = now()->format('l');

        $attendanceSummary = $student
            ? Attendance::query()
                ->where('student_id', $student->id)
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status')
                ->all()
            : [];

        $todayRoutine = $student
            ? Timetable::query()
                ->with(['subject:id,name', 'employee.user:id,name'])
                ->where('section_id', $student->section_id)
                ->where('day_of_week', $todayName)
                ->orderBy('start_time')
                ->get()
            : collect();

        $invoices = $student
            ? FeeInvoice::query()->with('payments')->where('student_id', $student->id)->latest('due_date')->take(10)->get()
            : collect();

        $latestExam = Exam::query()->where('is_published', true)->orderByDesc('starts_on')->first();
        $latestResult = ($student && $latestExam)
            ? $calculator->resultForStudent($latestExam->id, $student, true)
            : null;

        $notices = Notice::query()->whereIn('audience', ['all', 'students'])->latest('published_at')->take(5)->get();

        return view('dashboards.student', [
            'student' => $student,
            'attendanceSummary' => $attendanceSummary,
            'todayRoutine' => $todayRoutine,
            'invoices' => $invoices,
            'latestExam' => $latestExam,
            'latestResult' => $latestResult,
            'notices' => $notices,
        ]);
    }

    public function parent(Request $request, ResultCalculatorService $calculator): View
    {
        $children = $request->user()->children()
            ->with(['user:id,name', 'schoolClass:id,name', 'section:id,name', 'invoices.payments'])
            ->get();

        $latestExam = Exam::query()->where('is_published', true)->orderByDesc('starts_on')->first();

        $childrenData = $children->map(function ($child) use ($latestExam, $calculator) {
            $present = Attendance::query()->where('student_id', $child->id)->where('status', 'present')->count();
            $totalAtt = Attendance::query()->where('student_id', $child->id)->count();
            $due = $child->invoices->where('status', '!=', 'paid')
                ->reduce(fn ($carry, $inv) => bcadd($carry, $inv->dueAmount(), 2), '0.00');
            $result = $latestExam ? $calculator->resultForStudent($latestExam->id, $child, true) : null;

            return [
                'student' => $child,
                'present' => $present,
                'total_attendance' => $totalAtt,
                'due' => $due,
                'result' => $result,
            ];
        });

        $notices = Notice::query()->whereIn('audience', ['all', 'parents'])->latest('published_at')->take(5)->get();

        return view('dashboards.parent', [
            'childrenData' => $childrenData,
            'latestExam' => $latestExam,
            'notices' => $notices,
        ]);
    }

    public function accountant(): View
    {
        $byMethod = FeePayment::query()
            ->selectRaw('method, sum(amount) as total')
            ->groupBy('method')
            ->pluck('total', 'method')
            ->all();

        $recentPayments = FeePayment::query()
            ->with(['invoice.student.user:id,name', 'invoice.student:id,user_id,student_no'])
            ->latest('id')
            ->take(10)
            ->get();

        return view('dashboards.accountant', [
            'stats' => [
                'collected' => (string) (FeePayment::query()->sum('amount') ?? '0.00'),
                'today_collected' => (string) (FeePayment::query()->whereDate('paid_on', today())->sum('amount') ?? '0.00'),
                'outstanding' => (string) (FeeInvoice::query()->where('status', '!=', 'paid')->selectRaw('coalesce(sum(amount - paid_amount), 0) as due')->value('due') ?? '0.00'),
                'unpaid_count' => FeeInvoice::query()->where('status', '!=', 'paid')->count(),
            ],
            'byMethod' => $byMethod,
            'recentPayments' => $recentPayments,
            'methods' => FeePayment::METHODS,
        ]);
    }

    public function librarian(): View
    {
        return view('dashboards.librarian', [
            'stats' => [
                'titles' => Book::query()->count(),
                'total_copies' => (int) Book::query()->sum('total_copies'),
                'available_copies' => (int) Book::query()->sum('available_copies'),
                'issued' => BookIssue::query()->where('status', 'issued')->count(),
                'overdue' => BookIssue::query()->where('status', 'issued')->whereDate('due_on', '<', today())->count(),
            ],
            'activeIssues' => BookIssue::query()
                ->with(['book:id,title', 'student.user:id,name', 'student:id,user_id,student_no'])
                ->where('status', 'issued')
                ->orderBy('due_on')
                ->take(10)
                ->get(),
        ]);
    }
}
