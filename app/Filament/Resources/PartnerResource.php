<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PartnerResource\Pages;
use App\Models\Partner;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** Builders and partner companies shown in the scrolling strip on the home page. */
class PartnerResource extends Resource
{
    protected static ?string $model = Partner::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationGroup = 'CMS & Blog';
    protected static ?string $navigationLabel = 'Partner companies';
    protected static ?int $navigationSort = 21;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(120),
                Forms\Components\TextInput::make('website')->url()->placeholder('https://'),
                Forms\Components\FileUpload::make('logo')
                    ->image()->imageEditor()
                    ->disk('public')->directory('partners')
                    ->helperText('A wide logo on a transparent or white background works best. Without a logo, the name is shown.'),
                Forms\Components\Grid::make(1)->columnSpan(1)->schema([
                    Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers show first.'),
                    Forms\Components\Toggle::make('is_active')->label('Show on home page')->default(true),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('logo')->disk('public')->height(32),
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('website')->limit(40)->url(fn ($state) => $state, true)->placeholder('—'),
                Tables\Columns\ToggleColumn::make('is_active')->label('Shown'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPartners::route('/'),
            'create' => Pages\CreatePartner::route('/create'),
            'edit' => Pages\EditPartner::route('/{record}/edit'),
        ];
    }
}
