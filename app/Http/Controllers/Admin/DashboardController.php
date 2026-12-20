<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\Attendance;
use App\Models\Book;
use App\Models\ContactMessage;
use App\Models\Employee;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Notice;
use App\Models\Student;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = today()->toDateString();

        return view('dashboards.admin', [
            'stats' => [
                'students' => Student::query()->where('status', 'active')->count(),
                'teachers' => Employee::query()->where('status', 'active')->count(),
                'present_today' => Attendance::query()->whereDate('date', $today)->where('status', 'present')->count(),
                'absent_today' => Attendance::query()->whereDate('date', $today)->where('status', 'absent')->count(),
                'pending_admissions' => Admission::query()->where('status', 'pending')->count(),
                'unread_messages' => ContactMessage::query()->where('is_read', false)->count(),
                'fees_collected' => (string) (FeePayment::query()->sum('amount') ?? '0.00'),
                'fees_due' => (string) (FeeInvoice::query()->where('status', '!=', 'paid')->selectRaw('coalesce(sum(amount - paid_amount), 0) as due')->value('due') ?? '0.00'),
                'books' => Book::query()->sum('total_copies'),
            ],
            'pendingAdmissions' => Admission::query()->with('appliedClass:id,name')->where('status', 'pending')->latest()->take(5)->get(),
            'recentNotices' => Notice::query()->latest('published_at')->take(5)->get(),
        ]);
    }
}
