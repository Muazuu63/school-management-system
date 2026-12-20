<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    protected $fillable = [
        'student_id',
        'type',
        'certificate_no',
        'verify_code',
        'issued_on',
        'reason',
        'remarks',
        'status',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'issued_on' => 'date:Y-m-d',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'bonafide' => 'Study / Bonafide Certificate',
            'tc' => 'Transfer Certificate (TC)',
            'testimonial' => 'Testimonial',
            'character' => 'Character Certificate',
            default => ucfirst($this->type),
        };
    }
}
