<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Course extends Model
{
    /** @use HasFactory<\Database\Factories\CourseFactory> */
    use HasFactory;

    protected $fillable = [
        'teacher_id',
        'title',
        'slug',
        'description',
        'level',
        'difficulty_level',
        'language',
        'is_published',
        'image_path',
        'materials',
        'tags',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'materials' => 'array',
            'is_published' => 'boolean',
        ];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('order');
    }

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('order');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function communityPosts(): MorphMany
    {
        return $this->morphMany(CommunityPost::class, 'commentable');
    }

    public function reviews(): MorphMany
    {
        return $this->communityPosts()->where('type', 'course_review');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'enrollments')
            ->withPivot(['progress', 'started_at', 'completed_at'])
            ->withTimestamps();
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field) {
            return $this->where($field, $value)->firstOrFail();
        }

        return $this->whereKey($value)->orWhere('slug', $value)->firstOrFail();
    }

    public function getRouteKeyName(): string
    {
        return 'id';
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        if (Str::startsWith($this->image_path, ['http://', 'https://'])) {
            return $this->image_path;
        }

        return '/storage/'.ltrim($this->image_path, '/');
    }

    public function getTagsAttribute(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_filter($value));
        }

        if (blank($value)) {
            return [];
        }

        $decoded = is_string($value) ? json_decode($value, true) : null;

        if (is_array($decoded)) {
            return array_values(array_filter($decoded));
        }

        return Str::of((string) $value)
            ->explode(',')
            ->map(fn (string $tag) => trim($tag, " \t\n\r\0\x0B\"'[]"))
            ->filter()
            ->values()
            ->all();
    }

    public function getIsLocalCoverAttribute(): bool
    {
        return filled($this->image_path) && ! Str::startsWith($this->image_path, ['http://', 'https://']);
    }

    public function getDifficultyLabelAttribute(): string
    {
        return match ($this->difficulty_level ?: $this->level) {
            'beginner', 'Beginner' => 'Начинающий',
            'intermediate', 'Intermediate' => 'Средний',
            'advanced', 'Advanced' => 'Продвинутый',
            default => (string) ($this->difficulty_level ?: $this->level),
        };
    }

    public function getDifficultyColorAttribute(): string
    {
        return match ($this->difficulty_level ?: $this->level) {
            'beginner', 'Beginner' => 'emerald',
            'intermediate', 'Intermediate' => 'amber',
            'advanced', 'Advanced' => 'rose',
            default => 'violet',
        };
    }
}
