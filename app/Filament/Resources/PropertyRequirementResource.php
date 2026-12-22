<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PropertyRequirementResource\Pages;
use App\Models\City;
use App\Models\PropertyRequirement;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/** Buyer and tenant requirements from the public "Post your Requirement" form. */
class PropertyRequirementResource extends Resource
{
    protected static ?string $model = PropertyRequirement::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationGroup = 'Property Management';
    protected static ?string $navigationLabel = 'Requirements';
    protected static ?string $modelLabel = 'requirement';
    protected static ?int $navigationSort = 6;

    public static function getNavigationBadge(): ?string
    {
        $n = PropertyRequirement::where('status', 'new')->count();
        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        $budgets = collect(PropertyRequirement::budgetOptions())->collapse()->all();

        return $form->schema([
            Forms\Components\Section::make('Contact')->columns(3)->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(100),
                Forms\Components\TextInput::make('phone')->label('Mobile')->tel()->required()
                    ->suffixAction(Forms\Components\Actions\Action::make('call')->icon('heroicon-o-phone')
                        ->url(fn ($state) => $state ? 'tel:' . preg_replace('/[^0-9+]/', '', $state) : null)),
                Forms\Components\TextInput::make('email')->email(),
            ]),
            Forms\Components\Section::make('Requirement')->columns(3)->schema([
                Forms\Components\Select::make('looking_to')->options(PropertyRequirement::LOOKING_TO)->required(),
                Forms\Components\Select::make('property_kind')->label('Property')->options(PropertyRequirement::KINDS)->required(),
                Forms\Components\Select::make('city_id')->label('City')->options(fn () => City::orderBy('name')->pluck('name', 'id'))->searchable(),
                Forms\Components\TextInput::make('locality')->label('Preferred areas')->columnSpan(2),
                Forms\Components\Select::make('budget')->options($budgets),
                Forms\Components\Select::make('timeline')->label('Planning to move')->options(PropertyRequirement::TIMELINES),
                Forms\Components\Textarea::make('details')->rows(3)->columnSpanFull(),
            ]),
            Forms\Components\Section::make('Follow-up')->columns(2)->schema([
                Forms\Components\Select::make('status')->options(PropertyRequirement::STATUSES)->required()->default('new'),
                Forms\Components\Placeholder::make('created_at')->label('Received')
                    ->content(fn (?PropertyRequirement $r) => $r?->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A')),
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
                Tables\Columns\TextColumn::make('name')->searchable(),
                Tables\Columns\TextColumn::make('phone')->label('Mobile')->searchable()->copyable()
                    ->url(fn ($state) => 'tel:' . preg_replace('/[^0-9+]/', '', $state))
                    ->icon(fn ($record) => $record->phone_verified_at ? 'heroicon-m-check-badge' : null)->iconColor('success')
                    ->tooltip(fn ($record) => $record->phone_verified_at ? 'Verified by OTP' : 'Not verified'),
                Tables\Columns\TextColumn::make('looking_to')->label('Wants to')->badge()
                    ->formatStateUsing(fn ($state) => PropertyRequirement::LOOKING_TO[$state] ?? $state)
                    ->color(fn ($state) => in_array($state, ['buy', 'invest']) ? 'success' : 'info'),
                Tables\Columns\TextColumn::make('property_kind')->label('Property')
                    ->formatStateUsing(fn ($state) => PropertyRequirement::KINDS[$state] ?? $state),
                Tables\Columns\TextColumn::make('city.name')->label('City')->description(fn (PropertyRequirement $r) => $r->locality)->wrap(),
                Tables\Columns\TextColumn::make('budget')->formatStateUsing(fn ($state) => PropertyRequirement::budgetLabel($state))->placeholder('—'),
                Tables\Columns\TextColumn::make('timeline')->label('When')
                    ->formatStateUsing(fn ($state) => PropertyRequirement::TIMELINES[$state] ?? $state)->placeholder('—')->toggleable(),
                Tables\Columns\SelectColumn::make('status')->options(PropertyRequirement::STATUSES)->selectablePlaceholder(false),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('phone_verified_at')->label('Mobile verified')->nullable(),
                Tables\Filters\SelectFilter::make('status')->options(PropertyRequirement::STATUSES),
                Tables\Filters\SelectFilter::make('looking_to')->label('Wants to')->options(PropertyRequirement::LOOKING_TO),
                Tables\Filters\SelectFilter::make('city_id')->label('City')->relationship('city', 'name')->searchable()->preload(),
            ])
            ->actions([
                Tables\Actions\Action::make('whatsapp')->label('WhatsApp')->icon('heroicon-o-chat-bubble-oval-left')->color('success')
                    ->url(fn (PropertyRequirement $r) => 'https://wa.me/' . PropertySubmissionResource::waNumber($r->phone), true),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPropertyRequirements::route('/'),
            'edit' => Pages\EditPropertyRequirement::route('/{record}/edit'),
        ];
    }
}
