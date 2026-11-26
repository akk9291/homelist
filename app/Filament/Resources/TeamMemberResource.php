<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TeamMemberResource\Pages;
use App\Models\TeamMember;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/** People shown in the "Our team" section of the About page. */
class TeamMemberResource extends Resource
{
    protected static ?string $model = TeamMember::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    protected static ?string $navigationGroup = 'CMS & Blog';
    protected static ?string $navigationLabel = 'Team members';
    protected static ?int $navigationSort = 22;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make()->columns(2)->schema([
                Forms\Components\FileUpload::make('photo')
                    ->image()->imageEditor()->imageCropAspectRatio('4:5')
                    ->disk('public')->directory('team')
                    ->helperText('Portrait photo, roughly 4:5.'),
                Forms\Components\Grid::make(1)->columnSpan(1)->schema([
                    Forms\Components\TextInput::make('name')->required()->maxLength(120),
                    Forms\Components\TextInput::make('designation')->placeholder('Founder & Director')->maxLength(120),
                    Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers show first.'),
                    Forms\Components\Toggle::make('is_active')->label('Show on About page')->default(true),
                ]),
                Forms\Components\Textarea::make('bio')->rows(3)->maxLength(400)->columnSpanFull(),
                Forms\Components\TextInput::make('phone')->tel(),
                Forms\Components\TextInput::make('email')->email(),
                Forms\Components\TextInput::make('linkedin')->label('LinkedIn URL')->url()->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('photo')->disk('public')->circular(),
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('designation'),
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
            'index' => Pages\ListTeamMembers::route('/'),
            'create' => Pages\CreateTeamMember::route('/create'),
            'edit' => Pages\EditTeamMember::route('/{record}/edit'),
        ];
    }
}
