<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TestimonialResource\Pages;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Customer reviews. Visitors submit them from /agents; they appear on the
 * website only after an admin approves them. Admins can also add their own.
 */
class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';
    protected static ?string $navigationGroup = 'CMS & Blog';
    protected static ?string $navigationLabel = 'Testimonials';
    protected static ?int $navigationSort = 20;

    public static function getNavigationBadge(): ?string
    {
        $pending = Testimonial::where('is_approved', false)->count();

        return $pending ? (string) $pending : null;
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
            Forms\Components\Section::make('Review')->columns(2)->schema([
                Forms\Components\TextInput::make('name')->required()->maxLength(120),
                Forms\Components\TextInput::make('context')
                    ->label('Who they are')
                    ->placeholder('Bought a 3 BHK in Vijay Nagar')
                    ->maxLength(160),
                Forms\Components\Select::make('rating')
                    ->options([5 => '★★★★★ 5', 4 => '★★★★ 4', 3 => '★★★ 3', 2 => '★★ 2', 1 => '★ 1'])
                    ->default(5)
                    ->required(),
                Forms\Components\Select::make('agent_id')
                    ->label('Agent who helped')
                    ->options(fn () => User::whereHas('agent')->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->helperText('Counts towards that agent\'s "best agent this month" score.'),
                Forms\Components\Textarea::make('message')->required()->rows(5)->maxLength(1500)->columnSpanFull(),
                Forms\Components\FileUpload::make('photo')
                    ->image()->avatar()->imageEditor()
                    ->disk('public')->directory('testimonials'),
            ]),
            Forms\Components\Section::make('Publishing')->columns(3)->schema([
                Forms\Components\Toggle::make('is_approved')->label('Approved (show on website)')->default(true),
                Forms\Components\Toggle::make('is_featured')->label('Featured on home page'),
                Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
            ]),
            Forms\Components\Section::make('Contact (never shown publicly)')->columns(3)->collapsed()->schema([
                Forms\Components\TextInput::make('email')->email(),
                Forms\Components\TextInput::make('phone')->tel(),
                Forms\Components\Select::make('source')
                    ->options(['admin' => 'Added by admin', 'visitor' => 'Submitted on website'])
                    ->default('admin')
                    ->disabled()
                    ->dehydrated(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('photo')->disk('public')->circular()->label(''),
                Tables\Columns\TextColumn::make('name')->searchable()->description(fn (Testimonial $r) => $r->context),
                Tables\Columns\TextColumn::make('rating')->formatStateUsing(fn ($state) => str_repeat('★', (int) $state))->color('warning'),
                Tables\Columns\TextColumn::make('message')->limit(70)->wrap()->searchable(),
                Tables\Columns\TextColumn::make('agent.name')->label('Agent')->placeholder('—'),
                Tables\Columns\TextColumn::make('source')->badge()
                    ->formatStateUsing(fn ($state) => $state === 'visitor' ? 'Website' : 'Admin')
                    ->color(fn ($state) => $state === 'visitor' ? 'info' : 'gray'),
                Tables\Columns\ToggleColumn::make('is_approved')->label('Approved'),
                Tables\Columns\ToggleColumn::make('is_featured')->label('Featured'),
                Tables\Columns\TextColumn::make('created_at')->label('Received')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_approved')->label('Approved'),
                Tables\Filters\SelectFilter::make('source')->options(['admin' => 'Admin', 'visitor' => 'Website']),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->icon('heroicon-o-check-circle')->color('success')
                    ->visible(fn (Testimonial $r) => ! $r->is_approved)
                    ->action(function (Testimonial $r) {
                        $r->update(['is_approved' => true]);
                        Notification::make()->title('Approved, now live on the website')->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('approve')
                        ->icon('heroicon-o-check-circle')->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['is_approved' => true]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('unapprove')->label('Hide from website')
                        ->icon('heroicon-o-eye-slash')
                        ->action(fn (Collection $records) => $records->each->update(['is_approved' => false]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTestimonials::route('/'),
            'create' => Pages\CreateTestimonial::route('/create'),
            'edit' => Pages\EditTestimonial::route('/{record}/edit'),
        ];
    }
}
