<?php

namespace App\Filament\Resources\OpportunityResource\Pages;

use App\Filament\Resources\OpportunityResource;
use Filament\Resources\Pages\CreateRecord;

class CreateOpportunity extends CreateRecord
{
    protected static string $resource = OpportunityResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (! empty($data['cover_image'])) {
            $data['image_path'] = $this->normalizeCoverPath($data['cover_image']);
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
}
