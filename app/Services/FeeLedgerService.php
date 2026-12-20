<?php

namespace App\Services;

use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeLedgerService
{
    public function generateBulkInvoices(FeeHead $head, string $period, string $dueDate, ?int $classId = null): int
    {
        $students = Student::query()
            ->where('status', 'active')
            ->when($classId, fn ($q) => $q->where('school_class_id', $classId))
            ->get(['id']);

        return DB::transaction(function () use ($students, $head, $period, $dueDate) {
            $created = 0;

            foreach ($students as $student) {
                $exists = FeeInvoice::query()
                    ->where('student_id', $student->id)
                    ->where('fee_head_id', $head->id)
                    ->where('period', $period)
                    ->exists();

                if ($exists) {
                    continue;
                }

                FeeInvoice::query()->create([
                    'invoice_no' => SequenceNumberService::nextInvoiceNo(),
                    'student_id' => $student->id,
                    'fee_head_id' => $head->id,
                    'title' => $head->name,
                    'period' => $period,
                    'amount' => bcadd((string) $head->default_amount, '0', 2),
                    'paid_amount' => '0.00',
                    'due_date' => $dueDate,
                    'status' => 'unpaid',
                ]);
                $created++;
            }

            if ($created > 0) {
                AuditLogService::record(
                    'fee.bulk_generate',
                    'FeeInvoice',
                    null,
                    "Generated {$created} invoice(s) for {$head->name} ({$period}).",
                    ['fee_head_id' => $head->id, 'period' => $period, 'class_id' => $classId]
                );
            }

            return $created;
        });
    }

    public function collectPayment(
        FeeInvoice $invoice,
        string $amount,
        string $method,
        ?string $reference,
        string $paidOn,
        int $receivedByUserId
    ): FeePayment {
        $normalized = bcadd($amount, '0', 2);

        if (bccomp($normalized, '0.00', 2) <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Payment amount must be greater than zero.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $normalized, $method, $reference, $paidOn, $receivedByUserId) {
            $locked = FeeInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $due = $locked->dueAmount();

            if (bccomp($normalized, $due, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => "Payment cannot exceed the due amount of ৳{$due}.",
                ]);
            }

            $newPaid = bcadd((string) $locked->paid_amount, $normalized, 2);
            $status = bccomp($newPaid, (string) $locked->amount, 2) >= 0 ? 'paid' : 'partial';

            $locked->update([
                'paid_amount' => $newPaid,
                'status' => $status,
            ]);

            $payment = FeePayment::query()->create([
                'receipt_no' => SequenceNumberService::nextReceiptNo(),
                'fee_invoice_id' => $locked->id,
                'amount' => $normalized,
                'method' => $method,
                'reference' => $reference ?: null,
                'paid_on' => $paidOn,
                'received_by' => $receivedByUserId,
            ]);

            AuditLogService::record(
                'fee.payment_collected',
                'FeePayment',
                $payment->id,
                "Collected ৳{$normalized} ({$method}) for invoice {$locked->invoice_no}.",
                ['receipt_no' => $payment->receipt_no, 'invoice_no' => $locked->invoice_no]
            );

            return $payment;
        });
    }
}
