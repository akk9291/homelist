<?php

namespace App\Filament\Resources\BuilderProjectResource\Pages;

use App\Filament\Resources\BuilderProjectResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBuilderProjects extends ListRecords
{
    protected static string $resource = BuilderProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
