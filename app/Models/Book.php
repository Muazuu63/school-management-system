<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = ['isbn', 'title', 'author', 'category', 'shelf', 'total_copies', 'available_copies'];

    public function issues(): HasMany
    {
        return $this->hasMany(BookIssue::class);
    }
}
