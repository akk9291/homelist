<?php

namespace App\Filament\Resources\BuilderResource\Pages;

use App\Filament\Resources\BuilderResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateBuilder extends CreateRecord
{
    protected static string $resource = BuilderResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
