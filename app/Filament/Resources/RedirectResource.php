<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RedirectResource\Pages;
use App\Models\Redirect;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Send old or changed URLs to their new address, so links from Google and
 * other sites keep working. Checked only when no page matches the URL.
 */
class RedirectResource extends Resource
{
    protected static ?string $model = Redirect::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-right';
    protected static ?string $navigationGroup = 'Settings';
    protected static ?string $navigationLabel = 'URL redirects';
    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('from_url')
                ->label('Old URL path')
                ->placeholder('/old-page-name')
                ->helperText('The path people or Google still use, e.g. /property/old-slug or /indore-flats.')
                ->required()
                ->maxLength(255)
                ->dehydrateStateUsing(fn (?string $state) => '/' . trim(parse_url((string) $state, PHP_URL_PATH) ?: (string) $state, '/'))
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('to_url')
                ->label('New URL')
                ->placeholder('/property-in-indore')
                ->helperText('A path on this site, or a full https:// address.')
                ->required()
                ->maxLength(255),
            Forms\Components\Select::make('http_code')
                ->label('Type')
                ->options([301 => 'Permanent (301): use for moved pages', 302 => 'Temporary (302)'])
                ->default(301)
                ->required(),
            Forms\Components\Toggle::make('is_active')
                ->label('Active')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('from_url')->label('Old URL')->searchable()->copyable(),
                Tables\Columns\TextColumn::make('to_url')->label('Redirects to')->searchable()->limit(50),
                Tables\Columns\TextColumn::make('http_code')->label('Type')->badge(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
                Tables\Columns\TextColumn::make('updated_at')->label('Updated')->since()->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('test')
                    ->label('Test')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Redirect $record) => url($record->from_url))
                    ->openUrlInNewTab(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRedirects::route('/'),
            'create' => Pages\CreateRedirect::route('/create'),
            'edit' => Pages\EditRedirect::route('/{record}/edit'),
        ];
    }
}
