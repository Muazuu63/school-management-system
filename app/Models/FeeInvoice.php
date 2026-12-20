<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeInvoice extends Model
{
    protected $fillable = [
        'invoice_no',
        'student_id',
        'fee_head_id',
        'title',
        'period',
        'amount',
        'paid_amount',
        'due_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeHead(): BelongsTo
    {
        return $this->belongsTo(FeeHead::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class)->orderByDesc('paid_on')->orderByDesc('id');
    }

    public function dueAmount(): string
    {
        $due = bcsub((string) $this->amount, (string) $this->paid_amount, 2);

        return bccomp($due, '0.00', 2) < 0 ? '0.00' : $due;
    }
}
