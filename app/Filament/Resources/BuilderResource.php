<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BuilderResource\Pages;
use App\Filament\Resources\BuilderResource\RelationManagers\ProjectsRelationManager;
use App\Models\Builder;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** Builders / developers. Self-registered builders wait here for approval. */
class BuilderResource extends Resource
{
    protected static ?string $model = Builder::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-library';
    protected static ?string $navigationGroup = 'Builders & Projects';
    protected static ?string $navigationLabel = 'Builders';
    protected static ?int $navigationSort = 1;
    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        $n = Builder::where('status', 'pending')->count();
        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Company')->columns(3)->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(150)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Set $set, Forms\Get $get, ?string $state, string $operation) => $operation === 'create' && blank($get('slug')) ? $set('slug', Str::slug((string) $state)) : null),
                Forms\Components\TextInput::make('slug')->label('Page address')->prefix('/builders/')->maxLength(160)
                    ->unique(ignoreRecord: true)->helperText('Leave empty to make one from the name.'),
                Forms\Components\Select::make('status')->options(Builder::STATUSES)->default('approved')->required()->native(false),
                Forms\Components\TextInput::make('city')->maxLength(80),
                Forms\Components\TextInput::make('since_year')->label('In business since')->numeric()->minValue(1900)->maxValue((int) date('Y')),
                Forms\Components\TextInput::make('rera_number')->label('RERA number')->maxLength(80),
                Forms\Components\Textarea::make('about')->rows(4)->maxLength(3000)->columnSpanFull()
                    ->helperText('Shown on the builder\'s page. The first line also shows on the builders list.'),
                Forms\Components\FileUpload::make('logo')->image()->imageEditor()->disk('public')->directory('builders')->maxSize(2048)
                    ->helperText('Square or wide logo on a white or transparent background.'),
                Forms\Components\Grid::make(1)->columnSpan(2)->schema([
                    Forms\Components\Toggle::make('is_featured')->label('Featured (shows first)'),
                    Forms\Components\TextInput::make('sort_order')->numeric()->default(0)->helperText('Lower numbers show first.'),
                ]),
            ]),
            Forms\Components\Section::make('Contact')->description('Kept for your team. Visitors\' enquiries come to Homelist, not to the builder directly.')
                ->columns(3)->collapsible()->schema([
                    Forms\Components\TextInput::make('contact_person')->maxLength(100),
                    Forms\Components\TextInput::make('phone')->tel()->maxLength(20)
                        ->suffixIcon(fn (?Builder $record) => $record?->phone_verified_at ? 'heroicon-m-check-badge' : null)
                        ->suffixIconColor('success')
                        ->helperText(fn (?Builder $record) => $record?->phone_verified_at ? 'Verified by OTP' : null),
                    Forms\Components\TextInput::make('email')->email()->maxLength(150),
                    Forms\Components\TextInput::make('website')->url()->maxLength(200)->placeholder('https://'),
                    Forms\Components\TextInput::make('address')->maxLength(250)->columnSpan(2),
                    Forms\Components\Textarea::make('notes')->label('Notes (admin only)')->rows(4)->columnSpanFull()
                        ->helperText('What the builder wrote when registering (projects, message) is saved here.'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('logo')->disk('public')->height(36)->circular(false),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->weight('medium')
                    ->description(fn (Builder $r) => $r->contact_person ? $r->contact_person . ($r->phone ? ' · ' . $r->phone : '') : null),
                Tables\Columns\TextColumn::make('city')->sortable()->placeholder('—'),
                Tables\Columns\TextColumn::make('projects_count')->counts('projects')->label('Projects')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => ['pending' => 'Pending', 'approved' => 'Live', 'rejected' => 'Rejected'][$state] ?? $state)
                    ->color(fn ($state) => match ($state) { 'approved' => 'success', 'pending' => 'warning', default => 'danger' }),
                Tables\Columns\TextColumn::make('source')->label('Added by')->toggleable()
                    ->formatStateUsing(fn ($state) => ['self' => 'Builder (sign-up)', 'wordpress' => 'Old website', 'admin' => 'Admin'][$state] ?? $state),
                Tables\Columns\IconColumn::make('is_featured')->label('Featured')->boolean()->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->label('Added')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(Builder::STATUSES),
                Tables\Filters\SelectFilter::make('source')->label('Added by')->options(['self' => 'Builder (sign-up)', 'wordpress' => 'Old website', 'admin' => 'Admin']),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')->label('Approve')->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Builder $r) => $r->status !== 'approved')
                    ->requiresConfirmation()
                    ->modalDescription('The builder\'s page and its shown projects go live on the website.')
                    ->action(function (Builder $r) {
                        $r->update(['status' => 'approved']);
                        Notification::make()->title($r->name . ' is live')->success()->send();
                    }),
                Tables\Actions\Action::make('reject')->label('Reject')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Builder $r) => $r->status === 'pending')
                    ->requiresConfirmation()
                    ->action(fn (Builder $r) => $r->update(['status' => 'rejected'])),
                Tables\Actions\Action::make('view')->label('View')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->visible(fn (Builder $r) => $r->status === 'approved')
                    ->url(fn (Builder $r) => route('builders.show', $r->slug), true),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('approve')->label('Approve')->icon('heroicon-o-check-circle')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'approved']))->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [ProjectsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBuilders::route('/'),
            'create' => Pages\CreateBuilder::route('/create'),
            'edit' => Pages\EditBuilder::route('/{record}/edit'),
        ];
    }
}
