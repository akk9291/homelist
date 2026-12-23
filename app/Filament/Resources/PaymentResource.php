<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentResource\Pages;
use App\Models\Payment;
use App\Models\UserSubscription;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-rupee';
    protected static ?string $navigationGroup = 'Subscription Management';
    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->required(),

                Forms\Components\Select::make('subscription_plan_id')
                    ->relationship('subscriptionPlan', 'name')
                    ->required(),

                Forms\Components\TextInput::make('amount')
                    ->required()
                    ->numeric(),

                Forms\Components\TextInput::make('gst_amount')
                    ->numeric()
                    ->default(0.00),

                Forms\Components\TextInput::make('total_amount')
                    ->required()
                    ->numeric(),

                Forms\Components\Select::make('payment_gateway')
                    ->options([
                        'razorpay' => 'Razorpay',
                        'phonepe' => 'PhonePe',
                        'bank_transfer' => 'Bank Transfer',
                        'offline' => 'Offline Cash',
                    ])
                    ->required(),

                Forms\Components\Select::make('payment_status')
                    ->options([
                        'pending' => 'Pending',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                        'refunded' => 'Refunded',
                    ])
                    ->default('pending')
                    ->required(),

                Forms\Components\TextInput::make('transaction_id')
                    ->unique(ignoreRecord: true),

                Forms\Components\TextInput::make('invoice_number')
                    ->unique(ignoreRecord: true),

                Forms\Components\TextInput::make('utr_number')
                    ->label('UTR / Reference Number')
                    ->unique(ignoreRecord: true),

                Forms\Components\Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('invoice_number')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('user.name')->label('User')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('subscriptionPlan.name')->label('Plan')->sortable(),
                Tables\Columns\TextColumn::make('total_amount')->money('INR')->sortable(),
                Tables\Columns\TextColumn::make('payment_gateway')->label('Gateway')->sortable(),
                Tables\Columns\TextColumn::make('payment_status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'completed' => 'success',
                        'failed' => 'danger',
                        'refunded' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('transaction_id')->label('Payment / UTR ID')->searchable()->toggleable()->placeholder('—'),
                Tables\Columns\TextColumn::make('gateway_order_id')->label('Razorpay order')->searchable()->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
                Tables\Columns\TextColumn::make('paid_at')->dateTime('d M Y, h:i A')->sortable()->toggleable()->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('payment_status')
                    ->options([
                        'pending' => 'Pending',
                        'completed' => 'Completed',
                        'failed' => 'Failed',
                        'refunded' => 'Refunded',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                // Bank transfer / offline: an admin checks the money arrived, then approves
                Tables\Actions\Action::make('approve')
                    ->label('Approve payment')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Payment $record) => $record->payment_status === 'pending' && in_array($record->payment_gateway, ['bank_transfer', 'offline'], true))
                    ->requiresConfirmation()
                    ->modalDescription(fn (Payment $record) => 'Only approve after you see ₹' . number_format((float) $record->total_amount, 2) . ($record->utr_number ? ' with UTR ' . $record->utr_number : '') . ' in your bank account. The buyer\'s plan starts now.')
                    ->action(function (Payment $record) {
                        app(\App\Services\PaymentService::class)->markPaid($record, $record->utr_number, auth()->id());
                        \Filament\Notifications\Notification::make()->title('Payment approved and plan activated')->success()->send();
                    }),
                // Razorpay: ask Razorpay whether a pending order was paid (if the buyer closed the page early)
                Tables\Actions\Action::make('checkRazorpay')
                    ->label('Check with Razorpay')
                    ->icon('heroicon-o-arrow-path')
                    ->color('gray')
                    ->visible(fn (Payment $record) => $record->payment_gateway === 'razorpay' && $record->payment_status !== 'completed' && $record->gateway_order_id)
                    ->action(function (Payment $record) {
                        try {
                            $paid = collect((new \App\Services\Razorpay())->orderPayments($record->gateway_order_id))
                                ->first(fn ($p) => in_array($p['status'] ?? '', ['captured', 'authorized'], true));
                            if (!$paid) {
                                \Filament\Notifications\Notification::make()->title('Razorpay has no successful payment for this order')->warning()->send();
                                return;
                            }
                            app(\App\Services\PaymentService::class)->confirmRazorpay($record->gateway_order_id, $paid['id']);
                            \Filament\Notifications\Notification::make()->title('Paid on Razorpay: payment completed and plan activated')->success()->send();
                        } catch (\Throwable $e) {
                            \Filament\Notifications\Notification::make()->title('Could not check')->body($e->getMessage())->danger()->send();
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayments::route('/'),
            'create' => Pages\CreatePayment::route('/create'),
            'edit' => Pages\EditPayment::route('/{record}/edit'),
        ];
    }
}
