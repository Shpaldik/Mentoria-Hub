<?php

namespace App\Filament\Resources\CourseResource\Pages;

use App\Filament\Resources\CourseResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateCourse extends CreateRecord
{
    protected static string $resource = CourseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['slug'] = $data['slug'] ?: Str::slug($data['title']);
        $data['teacher_id'] = $data['teacher_id'] ?? auth()->id();
        $data['difficulty_level'] = $data['difficulty_level'] ?? match ($data['level'] ?? 'Beginner') {
            'Intermediate' => 'intermediate',
            'Advanced' => 'advanced',
            default => 'beginner',
        };

        $manualImagePath = $this->normalizeCoverPath($data['cover_image'] ?? null);
        $aiImagePath = $this->normalizeCoverPath($data['ai_generated_image_path'] ?? null);

        if ($manualImagePath) {
            $data['image_path'] = $manualImagePath;
        } elseif ($aiImagePath) {
            $data['image_path'] = $aiImagePath;
        }

        unset($data['cover_image'], $data['ai_generated_image_path'], $data['cover_preview_url'], $data['ai_course_tools'], $data['ai_description_tool'], $data['ai_cover_tool']);

        return $data;
    }

    private function normalizeCoverPath(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = collect($value)->flatten()->first();
        }

        return filled($value) ? (string) $value : null;
    }
}
