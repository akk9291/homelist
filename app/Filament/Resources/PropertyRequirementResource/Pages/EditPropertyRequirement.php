<?php

namespace App\Filament\Resources\PropertyRequirementResource\Pages;

use App\Filament\Resources\PropertyRequirementResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditPropertyRequirement extends EditRecord
{
    protected static string $resource = PropertyRequirementResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
