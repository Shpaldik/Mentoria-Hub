<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LessonContent extends Model
{
    use HasFactory;

    protected $fillable = [
        'lesson_id',
        'type',
        'title',
        'body',
        'url',
        'file_path',
        'code_language',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'order' => 'integer',
        ];
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function getBodyAttribute(?string $value): ?string
    {
        return $this->normalizeStorageUrls($value);
    }

    public function setBodyAttribute(?string $value): void
    {
        $this->attributes['body'] = $this->normalizeStorageUrls($value);
    }

    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        if ($this->type !== 'youtube' || ! $this->url) {
            return null;
        }

        $videoId = null;

        if (preg_match('/[?&]v=([^&#]+)/', $this->url, $matches)) {
            $videoId = $matches[1];
        } elseif (preg_match('/youtu\.be\/([^?&#]+)/', $this->url, $matches)) {
            $videoId = $matches[1];
        } elseif (preg_match('/embed\/([^?&#]+)/', $this->url, $matches)) {
            $videoId = $matches[1];
        }

        return $videoId ? "https://www.youtube.com/embed/{$videoId}" : null;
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
