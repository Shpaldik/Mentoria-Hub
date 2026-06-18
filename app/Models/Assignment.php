<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'lesson_id',
        'title',
        'description',
        'type',
        'placement',
        'code_language',
        'starter_code',
        'attempts_limit',
        'time_limit_ms',
        'memory_limit_kb',
        'compare_mode',
        'max_score',
        'due_at',
        'order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'integer',
            'due_at' => 'datetime',
            'order' => 'integer',
            'is_published' => 'boolean',
            'attempts_limit' => 'integer',
            'time_limit_ms' => 'integer',
            'memory_limit_kb' => 'integer',
        ];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }

    public function codeTests(): HasMany
    {
        return $this->hasMany(AssignmentTest::class)->orderBy('order');
    }

    public function isCodeAssignment(): bool
    {
        return $this->type === 'code';
    }

    public function getDescriptionAttribute(?string $value): ?string
    {
        return $this->normalizeStorageUrls($value);
    }

    public function setDescriptionAttribute(?string $value): void
    {
        $this->attributes['description'] = $this->normalizeStorageUrls($value);
    }

    private function normalizeStorageUrls(?string $value): ?string
    {
        if (! $value) {
            return $value;
        }

        $normalized = preg_replace('#/storage/https?://[^\s"\'>]+/storage/#i', '/storage/', $value);
        $normalized = preg_replace('#https?://[^\s"\'>]+/storage/#i', '/storage/', $normalized ?? $value);

        return preg_replace('#/storage/+storage/#i', '/storage/', $normalized ?? $value);
    }
}
