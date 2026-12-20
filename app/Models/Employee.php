<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $fillable = [
        'user_id',
        'employee_no',
        'designation',
        'department',
        'phone',
        'joining_date',
        'basic_salary',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'joining_date' => 'date',
            'basic_salary' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TeacherAssignment::class);
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class)->orderByDesc('month');
    }

    public function teachesSection(int $classId, int $sectionId): bool
    {
        return $this->assignments()
            ->where('school_class_id', $classId)
            ->where('section_id', $sectionId)
            ->exists();
    }

    public function teachesSubject(int $classId, int $sectionId, int $subjectId): bool
    {
        return $this->assignments()
            ->where('school_class_id', $classId)
            ->where('section_id', $sectionId)
            ->where(function ($q) use ($subjectId) {
                $q->where('subject_id', $subjectId)->orWhere('is_class_teacher', true);
            })
            ->exists();
    }
}
