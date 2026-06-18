<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssignmentSubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'student_id',
        'answer_text',
        'code',
        'language',
        'attachment_path',
        'status',
        'runner_status',
        'stdout',
        'stderr',
        'execution_time_ms',
        'memory_kb',
        'passed_tests',
        'total_tests',
        'attempts_count',
        'score',
        'feedback',
        'submitted_at',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'execution_time_ms' => 'integer',
            'memory_kb' => 'integer',
            'passed_tests' => 'integer',
            'total_tests' => 'integer',
            'attempts_count' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $submission): void {
            $hasScore = $submission->score !== null;

            if ($hasScore && $submission->status !== 'reviewed') {
                $submission->status = 'reviewed';
            }

            if ($submission->status === 'reviewed' && ! $submission->reviewed_at) {
                $submission->reviewed_at = now();
            }

            if ($submission->status === 'submitted' && ! $hasScore) {
                $submission->reviewed_at = null;
            }
        });
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function testResults(): HasMany
    {
        return $this->hasMany(AssignmentTestResult::class);
    }
}
