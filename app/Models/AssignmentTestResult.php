<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentTestResult extends Model
{
    protected $fillable = [
        'assignment_submission_id',
        'assignment_test_id',
        'status',
        'actual_output',
        'expected_output',
        'stderr',
        'execution_time_ms',
        'memory_kb',
    ];

    protected function casts(): array
    {
        return [
            'execution_time_ms' => 'integer',
            'memory_kb' => 'integer',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(AssignmentSubmission::class, 'assignment_submission_id');
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(AssignmentTest::class, 'assignment_test_id');
    }
}
