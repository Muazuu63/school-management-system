<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SequenceNumberService
{
    public static function nextStudentNo(string $yearPrefix): string
    {
        $prefix = substr(preg_replace('/\D/', '', $yearPrefix) ?: now()->format('Y'), -2);
        $last = DB::table('students')
            ->where('student_no', 'like', $prefix.'%')
            ->orderByDesc('student_no')
            ->value('student_no');

        $seq = $last ? ((int) substr((string) $last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    public static function nextApplicationNo(): string
    {
        return 'ADM-'.now()->format('Y').'-'.strtoupper(Str::random(5));
    }

    public static function nextInvoiceNo(): string
    {
        $prefix = 'INV-'.now()->format('Ym').'-';
        $last = DB::table('fee_invoices')
            ->where('invoice_no', 'like', $prefix.'%')
            ->orderByDesc('invoice_no')
            ->value('invoice_no');

        $seq = $last ? ((int) substr((string) $last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    public static function nextReceiptNo(): string
    {
        $prefix = 'RCP-'.now()->format('Ym').'-';
        $last = DB::table('fee_payments')
            ->where('receipt_no', 'like', $prefix.'%')
            ->orderByDesc('receipt_no')
            ->value('receipt_no');

        $seq = $last ? ((int) substr((string) $last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
