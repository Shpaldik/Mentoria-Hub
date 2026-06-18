<?php

namespace App\Filament\Resources\CourseResource\Pages;

use App\Filament\Resources\CourseResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EditCourse extends EditRecord
{
    protected static string $resource = CourseResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['cover_image'] = $data['image_path'] ?? null;
        $data['cover_preview_url'] = ! empty($data['image_path'])
            ? '/storage/'.ltrim($data['image_path'], '/')
            : null;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (): void {
                    $this->deleteLocalCover($this->record->image_path);
                }),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $currentImagePath = $this->record->image_path;
        $manualImagePath = $this->normalizeCoverPath($data['cover_image'] ?? null);
        $aiImagePath = $this->normalizeCoverPath($data['ai_generated_image_path'] ?? null);
        $newImagePath = match (true) {
            filled($manualImagePath) && $manualImagePath !== $currentImagePath => $manualImagePath,
            filled($aiImagePath) => $aiImagePath,
            default => $manualImagePath,
        };

        if ($newImagePath) {
            $oldImagePath = $currentImagePath;

            if ($oldImagePath && $oldImagePath !== $newImagePath) {
                $this->deleteLocalCover($oldImagePath);
            }

            $data['image_path'] = $newImagePath;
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

    private function deleteLocalCover(?string $path): void
    {
        if (blank($path) || Str::startsWith($path, ['http://', 'https://'])) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
