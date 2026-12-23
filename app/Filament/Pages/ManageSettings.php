<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Tabs;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class ManageSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';
    protected static ?string $navigationLabel = 'Site Settings';
    protected static ?string $title = 'Site Settings';
    protected static ?string $navigationGroup = 'Settings';
    
    protected static string $view = 'filament.pages.manage-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $setting = Setting::current();
        $this->form->fill($setting->toArray());
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Tabs::make('Settings')
                    ->tabs([
                        Tabs\Tab::make('General')
                            ->icon('heroicon-o-computer-desktop')
                            ->schema([
                                TextInput::make('site_name')
                                    ->required()
                                    ->label('Site Name'),
                                TextInput::make('site_title')
                                    ->required()
                                    ->label('Site Title'),
                                Textarea::make('site_description')
                                    ->rows(3)
                                    ->label('Site Description'),
                                Textarea::make('footer_text')
                                    ->rows(3)
                                    ->label('Footer About Text'),
                                FileUpload::make('site_logo')
                                    ->image()
                                    ->directory('settings')
                                    ->label('Site Logo')
                                    ->disk('public'),
                                FileUpload::make('site_favicon')
                                    ->image()
                                    ->directory('settings')
                                    ->label('Site Favicon')
                                    ->disk('public'),
                            ]),
                        
                        Tabs\Tab::make('Contact Info')
                            ->icon('heroicon-o-envelope')
                            ->schema([
                                TextInput::make('contact_email')
                                    ->email()
                                    ->required()
                                    ->label('Contact Email'),
                                TextInput::make('contact_phone')
                                    ->required()
                                    ->label('Contact Phone'),
                                TextInput::make('contact_whatsapp')
                                    ->label('WhatsApp Number'),
                                TextInput::make('contact_address')
                                    ->required()
                                    ->label('HQ Address (Indore)'),
                                TextInput::make('contact_address_nagpur')
                                    ->label('Branch Address (Nagpur)'),
                                Textarea::make('map_embed_code')
                                    ->rows(4)
                                    ->label('Google Map Embed Code'),
                            ]),
                        
                        Tabs\Tab::make('Social Links')
                            ->icon('heroicon-o-share')
                            ->schema([
                                TextInput::make('social_facebook')
                                    ->url()
                                    ->label('Facebook URL'),
                                TextInput::make('social_twitter')
                                    ->url()
                                    ->label('Twitter/X URL'),
                                TextInput::make('social_instagram')
                                    ->url()
                                    ->label('Instagram URL'),
                                TextInput::make('social_youtube')
                                    ->url()
                                    ->label('YouTube URL'),
                                TextInput::make('social_linkedin')
                                    ->url()
                                    ->label('LinkedIn URL'),
                            ]),

                        Tabs\Tab::make('SMS / OTP')
                            ->icon('heroicon-o-device-phone-mobile')
                            ->schema([
                                \Filament\Forms\Components\Toggle::make('sms_enabled')
                                    ->label('Verify mobile numbers by OTP')
                                    ->helperText('When on, Registration, Post your Property, Post your Requirement and both enquiry forms ask for a one-time code sent by SMS. It only works once every field below is filled in.'),
                                \Filament\Forms\Components\Grid::make(2)->schema([
                                    TextInput::make('sms_username')->label('SMS panel username'),
                                    TextInput::make('sms_api_key')
                                        ->label('API key')
                                        ->password()
                                        ->revealable()
                                        ->autocomplete('new-password')
                                        ->dehydrated(fn ($state) => filled($state))
                                        ->placeholder(fn () => Setting::current()?->sms_api_key ? 'Saved. Leave empty to keep it' : 'Paste the API key from the SMS panel')
                                        ->helperText('Stored encrypted. Never shown again after saving.'),
                                    TextInput::make('sms_sender_id')->label('Sender ID (DLT, 6 letters)')->maxLength(6),
                                    TextInput::make('sms_route')->label('Route')->helperText('As shown under "Inquire route" in the SMS panel, e.g. TRANS.'),
                                    TextInput::make('sms_template_id')->label('DLT template ID'),
                                    TextInput::make('sms_api_url')->label('API address')->url()->placeholder(\App\Services\SmsGateway::DEFAULT_URL),
                                ]),
                                Textarea::make('sms_otp_template')
                                    ->label('OTP message (exactly as approved on DLT)')
                                    ->rows(2)
                                    ->helperText('Keep {#var#} where the code goes. Any other difference from the DLT template and the SMS will be blocked.'),
                                \Filament\Forms\Components\Actions::make([
                                    \Filament\Forms\Components\Actions\Action::make('testSms')
                                        ->label('Send test SMS')
                                        ->icon('heroicon-o-paper-airplane')
                                        ->form([
                                            TextInput::make('mobile')->label('Send a test OTP to')->tel()->required()->placeholder('98XXX XXXXX'),
                                        ])
                                        ->modalDescription('Sends one OTP SMS using the settings on this screen (saved or not) and shows the SMS panel\'s reply.')
                                        ->action(function (array $data, \Filament\Forms\Get $get) {
                                            $phone = \App\Services\PhoneOtp::normalize($data['mobile']);
                                            if (!$phone) {
                                                Notification::make()->title('Enter a valid 10-digit mobile number')->danger()->send();
                                                return;
                                            }
                                            // Use what is on screen now (saved or not); an empty key box means "use the saved key"
                                            $s = (clone Setting::current())->fill(array_filter([
                                                'sms_username' => $get('sms_username'),
                                                'sms_sender_id' => $get('sms_sender_id'),
                                                'sms_route' => $get('sms_route'),
                                                'sms_template_id' => $get('sms_template_id'),
                                                'sms_api_url' => $get('sms_api_url'),
                                                'sms_otp_template' => $get('sms_otp_template'),
                                                'sms_api_key' => $get('sms_api_key'),
                                            ], fn ($v) => filled($v)));
                                            if (!\App\Services\SmsGateway::configured($s)) {
                                                $missing = collect(['sms_username' => 'username', 'sms_api_key' => 'API key', 'sms_sender_id' => 'sender ID', 'sms_route' => 'route', 'sms_template_id' => 'template ID', 'sms_otp_template' => 'OTP message'])
                                                    ->filter(fn ($label, $key) => blank($s->{$key}))->implode(', ');
                                                Notification::make()->title('Missing: ' . $missing)->warning()->send();
                                                return;
                                            }
                                            $res = app(\App\Services\SmsGateway::class)->send($phone, \App\Services\SmsGateway::otpMessage((string) random_int(100000, 999999), $s), $s);
                                            Notification::make()
                                                ->title($res['ok'] ? 'Test SMS sent. Now press Save at the bottom.' : 'The SMS panel did not accept the message')
                                                ->body('Panel reply: ' . \Illuminate\Support\Str::limit($res['response'], 300))
                                                ->{$res['ok'] ? 'success' : 'danger'}()
                                                ->persistent()
                                                ->send();
                                        }),
                                ]),
                            ]),

                        Tabs\Tab::make('Payments')
                            ->icon('heroicon-o-credit-card')
                            ->schema([
                                \Filament\Forms\Components\Section::make('Razorpay')
                                    ->description('Online payment for subscription plans (UPI, cards, netbanking, wallets). Get the keys from the Razorpay Dashboard → Account & Settings → API Keys. Use test keys (rzp_test_…) first, then live keys (rzp_live_…).')
                                    ->schema([
                                        \Filament\Forms\Components\Toggle::make('razorpay_enabled')
                                            ->label('Accept online payments with Razorpay')
                                            ->helperText('Works once the key ID and key secret are saved.'),
                                        \Filament\Forms\Components\Grid::make(2)->schema([
                                            TextInput::make('razorpay_key_id')
                                                ->label('Key ID')
                                                ->placeholder('rzp_test_… or rzp_live_…')
                                                ->regex('/^rzp_(test|live)_[A-Za-z0-9]+$/')
                                                ->validationMessages(['regex' => 'A Razorpay key ID starts with rzp_test_ or rzp_live_.'])
                                                ->helperText(fn ($state) => str_starts_with((string) $state, 'rzp_test_') ? 'Test mode: no real money is charged.' : (str_starts_with((string) $state, 'rzp_live_') ? 'Live mode: real payments.' : null)),
                                            TextInput::make('razorpay_key_secret')
                                                ->label('Key secret')
                                                ->password()->revealable()->autocomplete('new-password')
                                                ->dehydrated(fn ($state) => filled($state))
                                                ->placeholder(fn () => Setting::current()?->razorpay_key_secret ? 'Saved. Leave empty to keep it' : 'Paste the key secret')
                                                ->helperText('Stored encrypted. Never shown again after saving.'),
                                            TextInput::make('razorpay_webhook_secret')
                                                ->label('Webhook secret')
                                                ->password()->revealable()->autocomplete('new-password')
                                                ->dehydrated(fn ($state) => filled($state))
                                                ->placeholder(fn () => Setting::current()?->razorpay_webhook_secret ? 'Saved. Leave empty to keep it' : 'The secret you type when creating the webhook')
                                                ->helperText('Recommended: confirms payments even if the buyer closes the page early.'),
                                            \Filament\Forms\Components\Placeholder::make('razorpay_webhook_url')
                                                ->label('Webhook URL (paste in Razorpay → Webhooks)')
                                                ->content(fn () => new \Illuminate\Support\HtmlString('<code class="text-sm break-all">' . e(route('payments.razorpay.webhook')) . '</code><br><span class="text-xs text-gray-500">Events: payment.captured, payment.failed, order.paid</span>')),
                                        ]),
                                        \Filament\Forms\Components\Actions::make([
                                            \Filament\Forms\Components\Actions\Action::make('testRazorpay')
                                                ->label('Test connection')
                                                ->icon('heroicon-o-signal')
                                                ->action(function (\Filament\Forms\Get $get) {
                                                    $saved = Setting::current();
                                                    $id = trim((string) ($get('razorpay_key_id') ?: $saved?->razorpay_key_id));
                                                    $secret = trim((string) ($get('razorpay_key_secret') ?: $saved?->razorpay_key_secret));
                                                    if (!$id || !$secret) {
                                                        Notification::make()->title('Enter the key ID and key secret first')->warning()->send();
                                                        return;
                                                    }
                                                    $res = (new \App\Services\Razorpay($id, $secret))->testConnection();
                                                    Notification::make()
                                                        ->title($res === true ? 'Connected to Razorpay (' . (str_starts_with($id, 'rzp_live_') ? 'live' : 'test') . ' mode). Now press Save.' : 'Razorpay did not accept these keys')
                                                        ->body($res === true ? null : $res)
                                                        ->{$res === true ? 'success' : 'danger'}()
                                                        ->persistent()->send();
                                                }),
                                        ]),
                                    ]),
                                \Filament\Forms\Components\Section::make('Bank transfer')
                                    ->description('Buyers transfer the amount and enter the UTR; you approve it under Payments, which starts their plan.')
                                    ->schema([
                                        \Filament\Forms\Components\Toggle::make('bank_transfer_enabled')->label('Offer bank transfer'),
                                        Textarea::make('bank_details')
                                            ->label('Bank account details shown to buyers')
                                            ->rows(5)
                                            ->placeholder("Account name: …\nBank: …\nAccount number: …\nIFSC: …\nUPI ID: …")
                                            ->helperText('Shown on the checkout page exactly as typed. Bank transfer stays hidden while this is empty.'),
                                    ]),
                            ]),

                        Tabs\Tab::make('Visitor Counter')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                TextInput::make('visitor_base_total')
                                    ->label('Visitors counted before this website')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->helperText('Added to the "All time" number in the footer. Set to the old WordPress site\'s Total Users count (351,508 on 19 Dec 2026).'),
                                TextInput::make('visitor_base_views')
                                    ->label('Page views counted before this website')
                                    ->numeric()
                                    ->minValue(0)
                                    ->default(0)
                                    ->helperText('Added to the all-time page views on the admin dashboard. Leave 0 if unknown.'),
                            ]),

                        Tabs\Tab::make('Mail Settings')
                            ->icon('heroicon-o-envelope-open')
                            ->schema([
                                TextInput::make('mail_host')
                                    ->label('SMTP Host')
                                    ->placeholder('e.g. smtp.mailtrap.io'),
                                TextInput::make('mail_port')
                                    ->label('SMTP Port')
                                    ->placeholder('e.g. 2525'),
                                TextInput::make('mail_username')
                                    ->label('SMTP Username'),
                                TextInput::make('mail_password')
                                    ->password()
                                    ->revealable()
                                    ->label('SMTP Password'),
                                TextInput::make('mail_encryption')
                                    ->label('SMTP Encryption')
                                    ->placeholder('tls / ssl / null'),
                                TextInput::make('mail_from_address')
                                    ->email()
                                    ->label('Mail From Address')
                                    ->placeholder('e.g. info@homelist.co.in'),
                                TextInput::make('mail_from_name')
                                    ->label('Mail From Name')
                                    ->placeholder('e.g. Homelist Support'),
                            ]),
                    ])
                    ->columnSpanFull()
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $setting = Setting::current();
        $setting->update($this->form->getState());
        
        Setting::clearCache();
        \Illuminate\Support\Facades\Cache::forget('visitor_stats_summary');

        Notification::make()
            ->title('Settings saved successfully!')
            ->success()
            ->send();
    }
}
