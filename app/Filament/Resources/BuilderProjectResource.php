<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BuilderProjectResource\Pages;
use App\Models\Builder;
use App\Models\BuilderProject;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** Projects by builders, shown on /builders and /projects/{slug}. */
class BuilderProjectResource extends Resource
{
    protected static ?string $model = BuilderProject::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Builders & Projects';
    protected static ?string $navigationLabel = 'Projects';
    protected static ?string $modelLabel = 'project';
    protected static ?int $navigationSort = 2;
    protected static ?string $recordTitleAttribute = 'name';

    /** Shared with the Projects tab on a builder's page. */
    public static function fields(bool $withBuilder = true): array
    {
        return [
            Forms\Components\Section::make('Project')->columns(3)->schema([
                Forms\Components\Select::make('builder_id')
                    ->label('Builder')
                    ->relationship('builder', 'name')
                    ->searchable()->preload()->required()
                    ->visible($withBuilder),
                Forms\Components\TextInput::make('name')->required()->maxLength(150)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Set $set, Forms\Get $get, ?string $state, string $operation) => $operation === 'create' && blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),
                Forms\Components\TextInput::make('slug')->label('Page address')->prefix('/projects/')->maxLength(160)
                    ->unique(ignoreRecord: true)->helperText('Leave empty to make one from the name.'),
                Forms\Components\TextInput::make('category')->label('Type')->datalist(BuilderProject::CATEGORIES)->maxLength(80)
                    ->placeholder('Plots, Villas, Apartments...'),
                Forms\Components\Select::make('status')->options(BuilderProject::STATUSES)->placeholder('Not set'),
                Forms\Components\TextInput::make('configurations')->maxLength(150)->placeholder('2, 3 BHK · 1000–2400 sq ft plots'),
                Forms\Components\TextInput::make('city')->maxLength(80)->datalist(fn () => BuilderProject::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city')->all()),
                Forms\Components\TextInput::make('location')->label('Location / address')->maxLength(200)->columnSpan(2),
                Forms\Components\TextInput::make('price_from')->label('Price from (₹)')->numeric()->minValue(0),
                Forms\Components\TextInput::make('price_to')->label('Price up to (₹)')->numeric()->minValue(0),
                Forms\Components\TextInput::make('rera_number')->label('RERA number')->maxLength(80),
                Forms\Components\RichEditor::make('description')->columnSpanFull()
                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'h2', 'h3', 'link', 'undo', 'redo']),
            ]),
            Forms\Components\Section::make('Photos, brochure and video')->columns(2)->collapsible()->schema([
                Forms\Components\FileUpload::make('cover_image')->label('Cover photo')->image()->imageEditor()
                    ->disk('public')->directory('projects')->maxSize(4096),
                Forms\Components\FileUpload::make('brochure')->label('Brochure (PDF)')->acceptedFileTypes(['application/pdf'])
                    ->disk('public')->directory('projects/brochures')->maxSize(15360)->downloadable(),
                Forms\Components\FileUpload::make('gallery')->label('Gallery')->image()->multiple()->reorderable()
                    ->disk('public')->directory('projects')->maxFiles(20)->maxSize(4096)->columnSpanFull(),
                Forms\Components\TextInput::make('video_url')->label('YouTube video link')->url()->maxLength(255)
                    ->regex(\App\Models\Property::YOUTUBE_PATTERN)
                    ->validationMessages(['regex' => 'Paste a YouTube link, e.g. https://www.youtube.com/watch?v=...']),
                Forms\Components\Grid::make(2)->schema([
                    Forms\Components\TextInput::make('latitude')->numeric()->helperText('Optional. Makes the map exact.'),
                    Forms\Components\TextInput::make('longitude')->numeric(),
                ]),
            ]),
            Forms\Components\Section::make('Visibility')->columns(3)->schema([
                Forms\Components\Toggle::make('is_published')->label('Show on website')->default(true),
                Forms\Components\Toggle::make('is_featured')->label('Featured'),
                Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers show first.'),
            ]),
        ];
    }

    public static function form(Form $form): Form
    {
        return $form->schema(static::fields());
    }

    public static function columns(bool $withBuilder = true): array
    {
        return array_values(array_filter([
            Tables\Columns\ImageColumn::make('cover_image')->label('')->disk('public')->height(36)->width(52)->defaultImageUrl(null),
            Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('medium')
                ->description(fn (BuilderProject $r) => $r->location),
            $withBuilder ? Tables\Columns\TextColumn::make('builder.name')->label('Builder')->searchable()->sortable() : null,
            Tables\Columns\TextColumn::make('category')->label('Type')->badge()->color('gray')->placeholder('—'),
            Tables\Columns\TextColumn::make('status')->formatStateUsing(fn ($state) => BuilderProject::STATUSES[$state] ?? $state)->badge()
                ->color(fn ($state) => match ($state) { 'ready_to_move' => 'success', 'under_construction' => 'warning', 'coming_soon' => 'info', default => 'gray' })->placeholder('—'),
            Tables\Columns\TextColumn::make('city')->sortable()->toggleable(),
            Tables\Columns\TextColumn::make('properties_count')->counts('properties')->label('Units')->sortable()->toggleable(),
            Tables\Columns\ToggleColumn::make('is_published')->label('Shown'),
        ]));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('builder_id')
            ->columns(static::columns())
            ->filters([
                Tables\Filters\SelectFilter::make('builder_id')->label('Builder')->relationship('builder', 'name')->searchable()->preload(),
                Tables\Filters\SelectFilter::make('status')->options(BuilderProject::STATUSES),
                Tables\Filters\SelectFilter::make('city')->options(fn () => BuilderProject::query()->whereNotNull('city')->distinct()->orderBy('city')->pluck('city', 'city')->all()),
                Tables\Filters\TernaryFilter::make('is_published')->label('Shown on website'),
            ])
            ->actions([
                Tables\Actions\Action::make('view')->label('View')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (BuilderProject $r) => route('projects.show', $r->slug), true),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('publish')->label('Show on website')->icon('heroicon-o-eye')
                        ->action(fn ($records) => $records->each->update(['is_published' => true]))->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('hide')->label('Hide from website')->icon('heroicon-o-eye-slash')
                        ->action(fn ($records) => $records->each->update(['is_published' => false]))->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'location'];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBuilderProjects::route('/'),
            'create' => Pages\CreateBuilderProject::route('/create'),
            'edit' => Pages\EditBuilderProject::route('/{record}/edit'),
        ];
    }
}
