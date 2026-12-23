<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyResource\Pages;
use App\Models\City;
use App\Models\Property;
use App\Models\State;
use App\Models\User;
use App\Models\PropertyType;
use App\Models\PropertyStatus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

class PropertyResource extends Resource
{
    protected static ?string $model = Property::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';
    protected static ?string $navigationGroup = 'Property Management';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Property Details')
                    ->tabs([
                        // Tab 1: Basic Info
                        Forms\Components\Tabs\Tab::make('Basic Info')
                            ->schema([
                                Forms\Components\TextInput::make('title')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),
                                
                                Forms\Components\TextInput::make('slug')
                                    ->required()
                                    ->unique(ignoreRecord: true),

                                Forms\Components\RichEditor::make('description')
                                    ->columnSpanFull(),

                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\TextInput::make('price')
                                            ->numeric()
                                            ->prefix('₹')
                                            ->required(),

                                        Forms\Components\Select::make('property_type_id')
                                            ->label('Property Type')
                                            ->options(PropertyType::pluck('name', 'id'))
                                            ->searchable()
                                            ->required(),

                                        Forms\Components\Select::make('property_status_id')
                                            ->label('Property Status')
                                            ->options(PropertyStatus::pluck('name', 'id'))
                                            ->searchable()
                                            ->required(),
                                    ]),

                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\Select::make('agent_id')
                                            ->label('Agent')
                                            ->options(User::where('role', 'agent')->pluck('name', 'id'))
                                            ->searchable(),

                                        Forms\Components\Toggle::make('featured')
                                            ->label('Featured Property')
                                            ->inline(false),

                                        Forms\Components\Toggle::make('published')
                                            ->label('Published (Visible to public)')
                                            ->default(true)
                                            ->inline(false),
                                    ]),

                                Forms\Components\Select::make('builder_project_id')
                                    ->label('Builder project')
                                    ->relationship('builderProject', 'name', fn ($query) => $query->with('builder')->orderBy('name'))
                                    ->getOptionLabelFromRecordUsing(fn (\App\Models\BuilderProject $record) => $record->name . ' — ' . ($record->builder?->name ?? ''))
                                    ->searchable(['name'])
                                    ->preload()
                                    ->helperText('Optional. Link this unit to a builder project, and it shows on that project\'s page.'),
                            ]),

                        // Tab 2: Location
                        Forms\Components\Tabs\Tab::make('Location')
                            ->schema([
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\Select::make('state_id')
                                            ->label('State')
                                            ->options(State::pluck('name', 'id'))
                                            ->live()
                                            ->afterStateUpdated(fn (Set $set) => $set('city_id', null))
                                            ->required(),

                                        Forms\Components\Select::make('city_id')
                                            ->label('City')
                                            ->options(fn (Get $get) => City::where('state_id', $get('state_id'))->pluck('name', 'id'))
                                            ->required(),
                                    ]),

                                Forms\Components\TextInput::make('address')
                                    ->required()
                                    ->columnSpanFull(),

                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('latitude')
                                            ->numeric()
                                            ->helperText('Google Maps Latitude'),

                                        Forms\Components\TextInput::make('longitude')
                                            ->numeric()
                                            ->helperText('Google Maps Longitude'),
                                    ]),
                            ]),

                        // Tab 3: Amenities & Specifications
                        Forms\Components\Tabs\Tab::make('Amenities & Details')
                            ->schema([
                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\TextInput::make('bedrooms')
                                            ->numeric()
                                            ->integer(),

                                        Forms\Components\TextInput::make('bathrooms')
                                            ->numeric()
                                            ->integer(),

                                        Forms\Components\TextInput::make('area')
                                            ->label('Area (Sq. Ft.)')
                                            ->numeric(),
                                    ]),

                                Forms\Components\Grid::make(3)
                                    ->schema([
                                        Forms\Components\Select::make('facing')
                                            ->options([
                                                'East' => 'East',
                                                'West' => 'West',
                                                'North' => 'North',
                                                'South' => 'South',
                                                'North-East' => 'North-East',
                                                'North-West' => 'North-West',
                                                'South-East' => 'South-East',
                                                'South-West' => 'South-West',
                                            ]),

                                        Forms\Components\Select::make('ownership')
                                            ->options([
                                                'Freehold' => 'Freehold',
                                                'Leasehold' => 'Leasehold',
                                                'Co-operative Society' => 'Co-operative Society',
                                                'Power of Attorney' => 'Power of Attorney',
                                            ]),

                                        Forms\Components\Select::make('furnishing')
                                            ->options([
                                                'Furnished' => 'Furnished',
                                                'Unfurnished' => 'Unfurnished',
                                                'Semi-Furnished' => 'Semi-Furnished',
                                            ]),
                                    ]),

                                Forms\Components\CheckboxList::make('amenities')
                                    ->relationship('amenities', 'name')
                                    ->columns(3)
                                    ->gridDirection('column')
                                    ->columnSpanFull(),
                            ]),

                        // Tab 4: Media & Floor Plans
                        Forms\Components\Tabs\Tab::make('Media & Floor Plans')
                            ->schema([
                                Forms\Components\Section::make('Property Gallery')
                                    ->schema([
                                        SpatieMediaLibraryFileUpload::make('featured_image')
                                            ->collection('featured')
                                            ->label('Featured Image')
                                            ->responsiveImages(),

                                        SpatieMediaLibraryFileUpload::make('gallery')
                                            ->collection('gallery')
                                            ->multiple()
                                            ->reorderable()
                                            ->label('Gallery Images')
                                            ->responsiveImages(),
                                    ]),

                                Forms\Components\Section::make('Video tour')
                                    ->schema([
                                        Forms\Components\TextInput::make('video_url')
                                            ->label('YouTube video link')
                                            ->placeholder('https://www.youtube.com/watch?v=… or https://youtu.be/…')
                                            ->url()
                                            ->maxLength(255)
                                            ->regex(\App\Models\Property::YOUTUBE_PATTERN)
                                            ->validationMessages(['regex' => 'Paste a YouTube link (watch, youtu.be or Shorts).'])
                                            ->helperText('Shown as a video on the property page. Leave empty if there is no video.')
                                            ->suffixAction(
                                                Forms\Components\Actions\Action::make('openVideo')
                                                    ->icon('heroicon-o-play-circle')
                                                    ->url(fn ($state) => $state ?: null, shouldOpenInNewTab: true)
                                            ),
                                    ]),

                                Forms\Components\Section::make('Floor Plans')
                                    ->schema([
                                        Forms\Components\Repeater::make('floorPlans')
                                            ->relationship()
                                            ->schema([
                                                Forms\Components\TextInput::make('name')
                                                    ->required(),
                                                Forms\Components\TextInput::make('price')
                                                    ->numeric()
                                                    ->prefix('₹'),
                                                Forms\Components\TextInput::make('size')
                                                    ->numeric()
                                                    ->label('Size (Sq. Ft.)'),
                                                Forms\Components\TextInput::make('bedrooms')
                                                    ->numeric()
                                                    ->integer(),
                                                Forms\Components\TextInput::make('bathrooms')
                                                    ->numeric()
                                                    ->integer(),
                                                Forms\Components\FileUpload::make('image')
                                                    ->image()
                                                    ->directory('floor_plans'),
                                                Forms\Components\Textarea::make('description')
                                                    ->columnSpanFull(),
                                            ])
                                            ->columns(2)
                                            ->columnSpanFull()
                                            ->defaultItems(0),
                                    ]),
                            ]),

                        // Tab 5: SEO
                        Forms\Components\Tabs\Tab::make('SEO Settings')
                            ->schema([
                                Forms\Components\Section::make('Search engine listing')
                                    ->description('Leave these blank to use the automatic title and description, which are built from the title, price, BHK, type, location and area. Fill them in only to write your own.')
                                    ->relationship('seo')
                                    ->schema([
                                        Forms\Components\TextInput::make('meta_title')
                                            ->label('Custom title')
                                            ->placeholder('e.g. 3 BHK flat for sale in Vijay Nagar, Indore - ₹85 L')
                                            ->helperText('Best under 60 characters. Put the BHK, property type and locality first.')
                                            ->maxLength(70),
                                        Forms\Components\Textarea::make('meta_description')
                                            ->label('Custom description')
                                            ->placeholder('e.g. Spacious 3 BHK, 1,450 sq ft, east facing, covered parking, near Bombay Hospital. Call the agent to book a visit.')
                                            ->helperText('120–160 characters. Shown under the title in Google results.')
                                            ->rows(3)
                                            ->maxLength(160),
                                        Forms\Components\TextInput::make('keywords')
                                            ->label('Keywords')
                                            ->helperText('Optional, comma separated. Google ignores this; other search engines may use it.'),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['media', 'images', 'type', 'status', 'city']))
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('wp_property_id')
                    ->label('WP ID')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                // Imported properties keep their photo URL in `featured_image`, newer
                // ones in the media library; coverUrl() handles both.
                Tables\Columns\ImageColumn::make('photo')
                    ->label('Photo')
                    ->state(fn (Property $record) => $record->coverUrl('thumb'))
                    ->height(44)
                    ->width(60)
                    ->extraImgAttributes(['class' => 'rounded-md object-cover', 'loading' => 'lazy']),

                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('price')
                    ->money('INR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('type.name')
                    ->label('Type')
                    ->placeholder('Not set')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status.name')
                    ->label('Status')
                    ->sortable(),

                Tables\Columns\TextColumn::make('city.name')
                    ->label('City')
                    ->placeholder('Not set')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\ToggleColumn::make('featured')
                    ->label('Featured')
                    ->sortable(),

                Tables\Columns\ToggleColumn::make('published')
                    ->label('Published')
                    ->sortable(),

                Tables\Columns\TextColumn::make('views')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                
                Tables\Filters\SelectFilter::make('property_type_id')
                    ->label('Property Type')
                    ->relationship('type', 'name'),

                Tables\Filters\SelectFilter::make('property_status_id')
                    ->label('Property Status')
                    ->relationship('status', 'name'),

                Tables\Filters\SelectFilter::make('state_id')
                    ->label('State')
                    ->relationship('state', 'name'),

                Tables\Filters\SelectFilter::make('city_id')
                    ->label('City')
                    ->relationship('city', 'name')
                    ->searchable(),

                // Helps clean up imported listings that are missing a type or city
                Tables\Filters\Filter::make('missing_details')
                    ->label('Missing type or city')
                    ->query(fn (Builder $query) => $query->where(fn ($q) => $q->whereNull('property_type_id')->orWhereNull('city_id'))),
            ])
            ->actions([
                Tables\Actions\Action::make('view_on_site')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Property $record) => route('properties.show', $record->slug))
                    ->openUrlInNewTab()
                    ->visible(fn (Property $record) => $record->published && !$record->trashed()),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProperties::route('/'),
            'create' => Pages\CreateProperty::route('/create'),
            'edit' => Pages\EditProperty::route('/{record}/edit'),
        ];
    }
}
