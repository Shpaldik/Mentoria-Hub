<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentTest extends Model
{
    protected $fillable = [
        'assignment_id',
        'name',
        'input',
        'expected_output',
        'is_hidden',
        'points',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'is_hidden' => 'boolean',
            'points' => 'integer',
            'order' => 'integer',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(AssignmentTestResult::class);
    }
}
