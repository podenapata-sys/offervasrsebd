<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

/**
 * @property Form $form
 */
class Settings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Store settings';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.settings';

    public ?array $data = [];

    public function mount(): void
    {
        $values = Setting::all_values();
        foreach (['enable_bkash', 'enable_nagad'] as $b) {
            $values[$b] = (bool) ($values[$b] ?? false);
        }
        $this->form->fill($values);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Tabs::make()->tabs([
                Forms\Components\Tabs\Tab::make('Store')->schema([
                    Forms\Components\TextInput::make('site_name')->required(),
                    Forms\Components\TextInput::make('tagline'),
                    Forms\Components\Textarea::make('announcement')->label('Top scrolling announcement')->rows(2)->columnSpanFull(),
                    Forms\Components\Textarea::make('footer_about')->label('Footer text')->rows(3)->columnSpanFull(),
                ])->columns(2),
                Forms\Components\Tabs\Tab::make('Contact')->schema([
                    Forms\Components\TextInput::make('phone')->label('Hotline')->tel()->required(),
                    Forms\Components\TextInput::make('phone_2')->label('Second phone')->tel(),
                    Forms\Components\TextInput::make('whatsapp')->label('WhatsApp number')->helperText('With country code, e.g. 8801632932249'),
                    Forms\Components\TextInput::make('email')->email(),
                    Forms\Components\TextInput::make('address'),
                    Forms\Components\TextInput::make('hours')->label('Opening hours'),
                    Forms\Components\TextInput::make('facebook_url')->url(),
                    Forms\Components\TextInput::make('messenger_url')->label('Messenger link')->url()->placeholder('https://m.me/yourpage'),
                    Forms\Components\TextInput::make('instagram_url')->url(),
                    Forms\Components\TextInput::make('youtube_url')->url(),
                ])->columns(2),
                Forms\Components\Tabs\Tab::make('Delivery & payment')->schema([
                    Forms\Components\TextInput::make('shipping_inside_dhaka')->label('Delivery inside Dhaka (৳)')->numeric()->required(),
                    Forms\Components\TextInput::make('shipping_outside_dhaka')->label('Delivery outside Dhaka (৳)')->numeric()->required(),
                    Forms\Components\TextInput::make('free_shipping_min')->label('Free delivery on orders over (৳)')->numeric()
                        ->helperText('0 to turn off.'),
                    Forms\Components\TextInput::make('free_shipping_min_qty')->label('Free delivery from this many items')->numeric()
                        ->helperText('Counts pieces in the order (a 2-piece bundle counts as 2). 0 to turn off.'),
                    Forms\Components\Placeholder::make('cod')->label('Cash on delivery')->content('Always on.'),
                    Forms\Components\Toggle::make('enable_bkash')->label('Accept bKash advance'),
                    Forms\Components\TextInput::make('bkash_number')->label('bKash number (Personal / Merchant)'),
                    Forms\Components\Toggle::make('enable_nagad')->label('Accept Nagad advance'),
                    Forms\Components\TextInput::make('nagad_number')->label('Nagad number'),
                ])->columns(2),
                Forms\Components\Tabs\Tab::make('Website (GitHub Pages)')->schema([
                    Forms\Components\TextInput::make('site_url')->label('Website address')->url()->required()
                        ->helperText('Where the exported site is published, without a slash at the end. E.g. https://yourname.github.io/offer-varsebd or https://offerversebd.com'),
                    Forms\Components\TextInput::make('order_api_url')->label('Order Apps Script URL')->url()
                        ->placeholder('https://script.google.com/macros/s/…/exec')
                        ->helperText('The Web app URL from your Google Apps Script deployment. Orders from the website go there and into your Google Sheet.'),
                    Forms\Components\Placeholder::make('export_help')->label('Publish changes')
                        ->content('After editing products or settings, run: php artisan site:export — then commit and push the docs folder.'),
                ])->columns(1),
                Forms\Components\Tabs\Tab::make('Tracking & alerts')->schema([
                    Forms\Components\TextInput::make('facebook_pixel_id')->label('Facebook Pixel ID(s)')
                        ->helperText('Fires PageView, ViewContent, AddToCart, InitiateCheckout and Purchase. Separate several IDs with commas.'),
                    Forms\Components\TextInput::make('facebook_domain_verification')->label('Facebook domain verification code')
                        ->helperText('Only the content="..." part of the meta tag Meta gives you.'),
                    Forms\Components\TextInput::make('gtm_id')->label('Google Tag Manager ID')->placeholder('GTM-XXXXXXX'),
                    Forms\Components\TextInput::make('order_notify_email')->label('Email me on every new order')->email()
                        ->helperText('Needs mail settings (MAIL_*) in .env.'),
                ])->columns(1),
            ])->columnSpanFull(),
        ]);
    }

    public function save(): void
    {
        Setting::setMany($this->form->getState());
        Notification::make()->title('Settings saved')->success()->send();
    }
}
