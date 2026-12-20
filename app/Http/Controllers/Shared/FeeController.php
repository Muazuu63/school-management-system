<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\SchoolClass;
use App\Models\Setting;
use App\Services\FeeLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeController extends Controller
{
    public function index(Request $request): View
    {
        $invoices = FeeInvoice::query()
            ->with(['student.user:id,name', 'student.schoolClass:id,name', 'payments'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%'.trim($request->string('q')->toString()).'%';
                $query->where(function ($q) use ($term) {
                    $q->where('invoice_no', 'like', $term)
                        ->orWhereHas('student', function ($s) use ($term) {
                            $s->where('student_no', 'like', $term)
                                ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                        });
                });
            })
            ->orderByRaw("CASE WHEN status = 'paid' THEN 1 ELSE 0 END")
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('shared.fees', [
            'invoices' => $invoices,
            'heads' => FeeHead::query()->orderBy('name')->get(),
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
            'methods' => FeePayment::METHODS,
            'collected' => (string) (FeePayment::query()->sum('amount') ?? '0.00'),
            'outstanding' => (string) (FeeInvoice::query()->where('status', '!=', 'paid')->selectRaw('coalesce(sum(amount - paid_amount), 0) as due')->value('due') ?? '0.00'),
        ]);
    }

    public function storeHead(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:fee_heads,name'],
            'default_amount' => ['required', 'numeric', 'min:1'],
            'frequency' => ['required', 'in:monthly,one_time,term'],
        ]);

        FeeHead::query()->create([
            'name' => $data['name'],
            'default_amount' => bcadd((string) $data['default_amount'], '0', 2),
            'frequency' => $data['frequency'],
            'is_active' => true,
        ]);

        return back()->with('ok', 'Fee head created.');
    }

    public function generateBulk(Request $request, FeeLedgerService $ledger): RedirectResponse
    {
        $data = $request->validate([
            'fee_head_id' => ['required', 'exists:fee_heads,id'],
            'period' => ['required', 'string', 'max:30'],
            'due_date' => ['required', 'date'],
            'school_class_id' => ['nullable', 'exists:school_classes,id'],
        ]);

        $head = FeeHead::query()->findOrFail($data['fee_head_id']);
        $count = $ledger->generateBulkInvoices(
            $head,
            $data['period'],
            $data['due_date'],
            $data['school_class_id'] ? (int) $data['school_class_id'] : null
        );

        return back()->with('ok', $count > 0 ? "Generated {$count} invoice(s)." : 'All matching students already have invoices for that period.');
    }

    public function collect(Request $request, FeeInvoice $invoice, FeeLedgerService $ledger): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', 'in:'.implode(',', array_keys(FeePayment::METHODS))],
            'reference' => ['nullable', 'string', 'max:80'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $payment = $ledger->collectPayment(
            $invoice,
            (string) $data['amount'],
            $data['method'],
            $data['reference'] ?? null,
            $data['paid_on'],
            $request->user()->id
        );

        return back()->with('ok', "Payment recorded! Receipt: {$payment->receipt_no}");
    }

    public function receipt(Request $request, FeePayment $payment): View
    {
        $payment->load(['invoice.student.user', 'invoice.student.schoolClass', 'invoice.student.section', 'receiver:id,name']);
        $student = $payment->invoice->student;
        $user = $request->user();

        // Ownership enforcement: students see own, parents see linked children
        if ($user->hasRole('student') && $student->user_id !== $user->id) {
            abort(403);
        }
        if ($user->hasRole('parent') && $student->parent_user_id !== $user->id) {
            abort(403);
        }

        return view('shared.receipt', [
            'payment' => $payment,
            'school' => Setting::allMap(),
        ]);
    }
}
