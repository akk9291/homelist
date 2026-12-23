<?php

namespace App\Filament\Resources\BuilderProjectResource\Pages;

use App\Filament\Resources\BuilderProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateBuilderProject extends CreateRecord
{
    protected static string $resource = BuilderProjectResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
