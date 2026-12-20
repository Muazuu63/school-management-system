<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Payroll;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeavePayrollController extends Controller
{
    public function leaves(Request $request): View
    {
        $user = $request->user();
        $isManager = $user->hasRole('admin', 'super_admin');

        $query = LeaveRequest::query()
            ->with(['user:id,name,login,role', 'reviewer:id,name'])
            ->latest('id');

        if (! $isManager) {
            $query->where('user_id', $user->id);
        }

        return view('shared.leaves', [
            'leaves' => $query->paginate(20),
            'isManager' => $isManager,
            'isReadOnly' => $user->hasRole('super_admin'),
        ]);
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->hasRole('super_admin'), 403);

        $data = $request->validate([
            'leave_type' => ['required', 'in:casual,sick,annual,maternity,emergency'],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        LeaveRequest::query()->create($data + [
            'user_id' => $user->id,
            'role' => $user->roleValue(),
            'status' => 'pending',
        ]);

        return back()->with('ok', 'Leave application submitted.');
    }

    public function reviewLeave(Request $request, LeaveRequest $leave): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin'), 403, 'Only Administrator can approve or reject leave applications.');

        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'review_remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $leave->update([
            'status' => $data['decision'],
            'review_remarks' => $data['review_remarks'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        AuditLogService::record(
            'leave.'.$data['decision'],
            'LeaveRequest',
            $leave->id,
            "Admin {$data['decision']} leave request #{$leave->id}."
        );

        return back()->with('ok', "Leave request {$data['decision']}.");
    }

    public function payroll(Request $request): View
    {
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? (string) $request->query('month')
            : now()->format('Y-m');

        $payrolls = Payroll::query()
            ->with(['employee.user:id,name,login,role', 'processor:id,name'])
            ->where('month', $month)
            ->orderBy('employee_id')
            ->get();

        return view('admin.payroll', [
            'month' => $month,
            'payrolls' => $payrolls,
            'totalNet' => $payrolls->sum('net_salary'),
            'paidTotal' => $payrolls->where('status', 'paid')->sum('net_salary'),
            'isReadOnly' => $request->user()->hasRole('super_admin'),
        ]);
    }

    public function generatePayroll(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'accountant'), 403, 'Only Admin or Accountant can generate payroll.');

        $data = $request->validate([
            'month' => ['required', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $employees = Employee::query()->where('status', 'active')->get();
        $created = 0;

        foreach ($employees as $emp) {
            $exists = Payroll::query()
                ->where('employee_id', $emp->id)
                ->where('month', $data['month'])
                ->exists();

            if ($exists) {
                continue;
            }

            Payroll::query()->create([
                'employee_id' => $emp->id,
                'month' => $data['month'],
                'basic_salary' => $emp->basic_salary,
                'allowance' => 0,
                'deduction' => 0,
                'net_salary' => $emp->basic_salary,
                'status' => 'pending',
                'processed_by' => $request->user()->id,
            ]);
            $created++;
        }

        AuditLogService::record('payroll.generated', 'Payroll', null, "Generated {$created} payroll slip(s) for {$data['month']}.");

        return back()->with('ok', "Generated {$created} salary slip(s) for {$data['month']}.");
    }

    public function markPayrollPaid(Request $request, Payroll $payroll): RedirectResponse
    {
        abort_unless($request->user()->hasRole('admin', 'accountant'), 403);

        $data = $request->validate([
            'allowance' => ['nullable', 'numeric', 'min:0'],
            'deduction' => ['nullable', 'numeric', 'min:0'],
        ]);

        $allowance = (float) ($data['allowance'] ?? $payroll->allowance);
        $deduction = (float) ($data['deduction'] ?? $payroll->deduction);
        $net = max(0, (float) $payroll->basic_salary + $allowance - $deduction);

        $payroll->update([
            'allowance' => $allowance,
            'deduction' => $deduction,
            'net_salary' => $net,
            'status' => 'paid',
            'paid_on' => today()->toDateString(),
            'processed_by' => $request->user()->id,
        ]);

        return back()->with('ok', 'Salary marked as Paid.');
    }
}
