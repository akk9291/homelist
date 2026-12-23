<?php

namespace App\Filament\Resources\BuilderResource\RelationManagers;

use App\Filament\Resources\BuilderProjectResource;
use App\Models\BuilderProject;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ProjectsRelationManager extends RelationManager
{
    protected static string $relationship = 'projects';

    protected static ?string $title = 'Projects';

    public function form(Form $form): Form
    {
        return $form->schema(BuilderProjectResource::fields(withBuilder: false));
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns(BuilderProjectResource::columns(withBuilder: false))
            ->headerActions([
                Tables\Actions\CreateAction::make()->label('Add project')->slideOver(),
            ])
            ->actions([
                Tables\Actions\Action::make('view')->label('View')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (BuilderProject $r) => route('projects.show', $r->slug), true),
                Tables\Actions\EditAction::make()->slideOver(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
            ]);
    }
}
