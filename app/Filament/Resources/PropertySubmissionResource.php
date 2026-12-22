<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertySubmissionResource\Pages;
use App\Models\City;
use App\Models\Property;
use App\Models\PropertySubmission;
use App\Models\PropertyType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/** Properties posted from the public "Post your Property" form. */
class PropertySubmissionResource extends Resource
{
    protected static ?string $model = PropertySubmission::class;

    protected static ?string $navigationIcon = 'heroicon-o-home-modern';
    protected static ?string $navigationGroup = 'Property Management';
    protected static ?string $navigationLabel = 'Posted properties';
    protected static ?string $modelLabel = 'posted property';
    protected static ?int $navigationSort = 5;

    public static function getNavigationBadge(): ?string
    {
        $n = PropertySubmission::where('status', 'new')->count();
        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Contact')->columns(4)->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(100),
                Forms\Components\TextInput::make('phone')->label('Mobile')->tel()->required()
                    ->suffixAction(Forms\Components\Actions\Action::make('call')->icon('heroicon-o-phone')
                        ->url(fn ($state) => $state ? 'tel:' . preg_replace('/[^0-9+]/', '', $state) : null)),
                Forms\Components\TextInput::make('email')->email(),
                Forms\Components\Select::make('user_type')->label('Posted by')->options(PropertySubmission::USER_TYPES)->required(),
            ]),
            Forms\Components\Section::make('Property')->columns(4)->schema([
                Forms\Components\Select::make('purpose')->options(PropertySubmission::PURPOSES)->required(),
                Forms\Components\Select::make('category')->options(PropertySubmission::CATEGORIES)->required(),
                Forms\Components\Select::make('property_type_id')->label('Type')->options(fn () => PropertyType::orderBy('name')->pluck('name', 'id'))->searchable(),
                Forms\Components\Select::make('city_id')->label('City')->options(fn () => City::orderBy('name')->pluck('name', 'id'))->searchable(),
                Forms\Components\TextInput::make('locality')->required()->columnSpan(2),
                Forms\Components\TextInput::make('address')->label('Project / building')->columnSpan(2),
                Forms\Components\TextInput::make('expected_price')->label('Expected price / rent (₹)')->numeric(),
                Forms\Components\TextInput::make('area_sqft')->label('Area (sq ft)')->numeric(),
                Forms\Components\TextInput::make('bedrooms')->label('BHK')->numeric(),
                Forms\Components\Textarea::make('description')->rows(4)->columnSpanFull(),
                Forms\Components\FileUpload::make('photos')->image()->multiple()->maxFiles(8)->reorderable()
                    ->disk('public')->directory('submissions')->openable()->downloadable()->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Follow-up')->columns(3)->schema([
                Forms\Components\Select::make('status')->options(PropertySubmission::STATUSES)->required()->default('new'),
                Forms\Components\Select::make('property_id')->label('Live listing')
                    ->relationship('property', 'title')->searchable()
                    ->helperText('After creating the listing under Properties, link it here.'),
                Forms\Components\Placeholder::make('created_at')->label('Received')
                    ->content(fn (?PropertySubmission $r) => $r?->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A')),
                Forms\Components\Textarea::make('admin_notes')->label('Notes (only admins see these)')->rows(3)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Received')->since()->sortable()
                    ->tooltip(fn ($record) => $record->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A')),
                Tables\Columns\TextColumn::make('name')->searchable()
                    ->description(fn (PropertySubmission $r) => PropertySubmission::USER_TYPES[$r->user_type] ?? $r->user_type),
                Tables\Columns\TextColumn::make('phone')->label('Mobile')->searchable()->copyable()
                    ->url(fn ($state) => 'tel:' . preg_replace('/[^0-9+]/', '', $state))
                    ->icon(fn ($record) => $record->phone_verified_at ? 'heroicon-m-check-badge' : null)->iconColor('success')
                    ->tooltip(fn ($record) => $record->phone_verified_at ? 'Verified by OTP' : 'Not verified'),
                Tables\Columns\TextColumn::make('purpose')->badge()
                    ->formatStateUsing(fn ($state) => PropertySubmission::PURPOSES[$state] ?? $state)
                    ->color(fn ($state) => $state === 'sell' ? 'success' : 'info'),
                Tables\Columns\TextColumn::make('category')->formatStateUsing(fn ($state) => PropertySubmission::CATEGORIES[$state] ?? $state)
                    ->description(fn (PropertySubmission $r) => $r->propertyType?->name)->toggleable(),
                Tables\Columns\TextColumn::make('locality')->label('Location')->searchable()->wrap()
                    ->description(fn (PropertySubmission $r) => $r->city?->name),
                Tables\Columns\TextColumn::make('expected_price')->label('Price')->sortable()
                    ->formatStateUsing(fn ($state) => $state ? Property::shortInr($state) : '—'),
                Tables\Columns\TextColumn::make('photos')->label('Photos')
                    ->state(fn (PropertySubmission $r) => count($r->photos ?? []))->alignCenter()->toggleable(),
                Tables\Columns\SelectColumn::make('status')->options(PropertySubmission::STATUSES)->selectablePlaceholder(false),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('phone_verified_at')->label('Mobile verified')->nullable(),
                Tables\Filters\SelectFilter::make('status')->options(PropertySubmission::STATUSES),
                Tables\Filters\SelectFilter::make('purpose')->options(PropertySubmission::PURPOSES),
                Tables\Filters\SelectFilter::make('city_id')->label('City')->relationship('city', 'name')->searchable()->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('whatsapp')->label('WhatsApp')->icon('heroicon-o-chat-bubble-oval-left')->color('success')
                    ->url(fn (PropertySubmission $r) => 'https://wa.me/' . self::waNumber($r->phone), true),
                Tables\Actions\EditAction::make()->label('Open'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('contacted')->label('Mark contacted')->icon('heroicon-o-phone')
                        ->action(fn (Collection $records) => $records->each->update(['status' => 'contacted']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function waNumber(?string $phone): string
    {
        $d = preg_replace('/[^0-9]/', '', (string) $phone);
        return strlen($d) === 10 ? '91' . $d : $d;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPropertySubmissions::route('/'),
            'edit' => Pages\EditPropertySubmission::route('/{record}/edit'),
        ];
    }
}
