<?php

namespace App\Filament\Resources\OpportunityResource\Pages;

use App\Filament\Resources\OpportunityResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EditOpportunity extends EditRecord
{
    protected static string $resource = OpportunityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function (): void {
                    $this->deleteLocalCover($this->record->image_path);
                }),
        ];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['cover_image'] = $this->isLocalCover($data['image_path'] ?? null)
            ? $data['image_path']
            : null;

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $newImagePath = $this->normalizeCoverPath($data['cover_image'] ?? null);

        if ($newImagePath) {
            if ($this->record->image_path !== $newImagePath) {
                $this->deleteLocalCover($this->record->image_path);
            }

            $data['image_path'] = $newImagePath;
        }

        unset($data['cover_image']);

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
        if (! $this->isLocalCover($path)) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function isLocalCover(?string $path): bool
    {
        return filled($path) && ! Str::startsWith($path, ['http://', 'https://']);
    }
}
