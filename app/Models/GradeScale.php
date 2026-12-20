<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GradeScale extends Model
{
    protected $fillable = ['letter', 'min_percent', 'max_percent', 'gpa_point', 'is_passing'];

    protected function casts(): array
    {
        return [
            'min_percent' => 'decimal:2',
            'max_percent' => 'decimal:2',
            'gpa_point' => 'decimal:2',
            'is_passing' => 'boolean',
        ];
    }
}
