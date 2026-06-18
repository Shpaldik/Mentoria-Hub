<?php

namespace App\Filament\Resources\OpportunityApplicationResource\Pages;

use App\Filament\Resources\OpportunityApplicationResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOpportunityApplication extends EditRecord
{
    protected static string $resource = OpportunityApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
