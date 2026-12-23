<?php

namespace App\Filament\Resources\BuilderProjectResource\Pages;

use App\Filament\Resources\BuilderProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBuilderProject extends EditRecord
{
    protected static string $resource = BuilderProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
