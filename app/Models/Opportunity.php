<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Opportunity extends Model
{
    /** @use HasFactory<\Database\Factories\OpportunityFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'image_path',
        'category',
        'format',
        'grade_min',
        'grade_max',
        'deadline',
        'requirements',
        'apply_link',
        'tags',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date',
            'grade_min' => 'integer',
            'grade_max' => 'integer',
            'tags' => 'array',
        ];
    }

    public function savedByUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_opportunities')->withTimestamps();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(OpportunityApplication::class);
    }

    public function communityPosts(): MorphMany
    {
        return $this->morphMany(CommunityPost::class, 'commentable');
    }

    public function comments(): MorphMany
    {
        return $this->communityPosts()->where('type', 'opportunity_comment');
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
}
