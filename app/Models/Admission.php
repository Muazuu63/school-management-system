<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Admission extends Model
{
    protected $fillable = [
        'application_no',
        'student_name',
        'guardian_name',
        'guardian_phone',
        'email',
        'applied_class_id',
        'gender',
        'date_of_birth',
        'previous_school',
        'address',
        'status',
        'reviewed_by',
        'reviewed_at',
        'notes',
        'created_student_id',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function appliedClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'applied_class_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function createdStudent(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'created_student_id');
    }
}
