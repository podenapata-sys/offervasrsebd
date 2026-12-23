<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make()->columnSpanFull()->persistTabInQueryString()->tabs([
                Forms\Components\Tabs\Tab::make('Product')->icon('heroicon-o-tag')->schema([
                    Forms\Components\Grid::make(3)->schema([
                        Forms\Components\Group::make([
                            Forms\Components\Section::make([
                                Forms\Components\TextInput::make('name')->required()->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn ($state, Forms\Set $set, ?Product $record) => $record?->exists ? null : $set('slug', Str::slug($state))),
                                Forms\Components\TextInput::make('slug')->helperText('URL: /lp/{slug}. Leave empty to generate.')
                                    ->unique(ignoreRecord: true)->maxLength(255),
                                Forms\Components\Textarea::make('short_description')->rows(2)
                                    ->helperText('One or two lines shown under the price.'),
                                Forms\Components\RichEditor::make('description')
                                    ->fileAttachmentsDirectory('products/content')
                                    ->columnSpanFull(),
                            ]),
                            Forms\Components\Section::make('Images')->schema([
                                Forms\Components\FileUpload::make('image')->label('Main image')
                                    ->image()->imageEditor()->directory('products')->maxSize(3072)
                                    ->helperText('Square, at least 800×800 px.'),
                                Forms\Components\FileUpload::make('gallery')->multiple()->reorderable()
                                    ->image()->directory('products')->maxSize(3072)->maxFiles(8),
                                Forms\Components\TextInput::make('video_url')->label('YouTube / Facebook video URL')->url(),
                            ])->columns(1),
                        ])->columnSpan(2),
                        Forms\Components\Group::make([
                            Forms\Components\Section::make('Pricing & stock')->schema([
                                Forms\Components\TextInput::make('price')->label('Sale price (৳)')->numeric()->minValue(0)->required(),
                                Forms\Components\TextInput::make('old_price')->label('Regular price (৳)')->numeric()->minValue(0)
                                    ->helperText('Shown struck through. Leave empty for no discount.'),
                                Forms\Components\TextInput::make('stock')->numeric()
                                    ->helperText('Leave empty if you do not track stock.'),
                                Forms\Components\TextInput::make('sku')->label('SKU')->unique(ignoreRecord: true),
                            ]),
                            Forms\Components\Section::make('Organise')->schema([
                                Forms\Components\Select::make('category_id')->relationship('category', 'name')
                                    ->searchable()->preload()->createOptionForm([
                                        Forms\Components\TextInput::make('name')->required(),
                                        Forms\Components\TextInput::make('slug')->required(),
                                    ]),
                                Forms\Components\Toggle::make('is_active')->label('Visible in store')->default(true),
                                Forms\Components\Toggle::make('is_featured')->label('Featured on home page'),
                                Forms\Components\Toggle::make('is_hot_deal')->label('Hot deal'),
                                Forms\Components\Toggle::make('free_delivery')->label('Free delivery'),
                                Forms\Components\TextInput::make('sort_order')->numeric()->default(0)
                                    ->helperText('Higher shows first.'),
                            ]),
                        ])->columnSpan(1),
                    ]),
                ]),

                Forms\Components\Tabs\Tab::make('Bundle offers')->icon('heroicon-o-gift')->schema([
                    Forms\Components\Placeholder::make('offers_help')->hiddenLabel()
                        ->content('Sell 1 pc / 2 pcs / 3 pcs as one product. Customers pick an offer on the product and landing page. With no offers, the product sells at its normal price.'),
                    Forms\Components\Repeater::make('offers')->relationship()->hiddenLabel()
                        ->orderColumn('sort_order')->reorderable()->collapsible()
                        ->itemLabel(fn (array $state) => ($state['label'] ?? 'Offer').(isset($state['price']) ? ' — ৳'.$state['price'] : ''))
                        ->schema([
                            Forms\Components\TextInput::make('label')->required()->placeholder('২ পিস (ফ্রি ডেলিভারি)'),
                            Forms\Components\TextInput::make('quantity')->label('Pieces in bundle')->numeric()->minValue(1)->default(1)->required(),
                            Forms\Components\TextInput::make('price')->label('Bundle price (৳)')->numeric()->required(),
                            Forms\Components\TextInput::make('old_price')->label('Regular price (৳)')->numeric(),
                            Forms\Components\TextInput::make('badge')->placeholder('জনপ্রিয়'),
                            Forms\Components\Toggle::make('free_delivery')->inline(false),
                            Forms\Components\Toggle::make('is_default')->label('Pre-selected')->inline(false),
                        ])->columns(4)->addActionLabel('Add offer')->defaultItems(0),
                    Forms\Components\Repeater::make('colors')->label('Colours')
                        ->helperText('Buyers pick a colour for every piece on the landing page (e.g. 3-piece bundle: 2 pink + 1 yellow). Leave empty for no colour choice.')
                        ->schema([
                            Forms\Components\TextInput::make('name')->label('Colour name')->required()->placeholder('পিংক')->maxLength(30),
                            Forms\Components\ColorPicker::make('hex')->label('Swatch')->default('#22c4f0'),
                            Forms\Components\FileUpload::make('image')->label('Photo of this colour (optional)')
                                ->image()->directory('products')->maxSize(3072)->columnSpanFull()
                                ->helperText('Shown in front when a buyer picks this colour. Add it to the gallery too.'),
                        ])->columns(2)->defaultItems(0)->reorderable()->addActionLabel('Add colour'),
                ]),

                Forms\Components\Tabs\Tab::make('Landing page')->icon('heroicon-o-megaphone')->schema([
                    Forms\Components\Placeholder::make('lp_link')->label('Landing page URL (use this in Facebook ads)')
                        ->content(fn (?Product $record) => $record?->exists ? url('/lp/'.$record->slug) : 'Save the product first.'),
                    Forms\Components\FileUpload::make('lp_cover')->label('Cover banner (top of the landing page)')
                        ->image()->imageEditor()->directory('covers')->maxSize(3072)
                        ->helperText('Wide, 1600 × 600 px. Without one, a branded cover with the product name is shown.'),
                    Forms\Components\FileUpload::make('lp_cover_mobile')->label('Cover banner for phones (optional)')
                        ->image()->imageEditor()->directory('covers')->maxSize(3072)
                        ->helperText('1080 × 720 px. Phones use the wide cover when this is empty.'),
                    Forms\Components\FileUpload::make('lp_cover_float')->label('Floating layer on the cover (optional)')
                        ->image()->directory('covers')->maxSize(3072)
                        ->helperText('A transparent PNG/WebP the same size as the cover (e.g. just the products). It floats gently over the still cover.'),
                    Forms\Components\FileUpload::make('lp_cover_float_mobile')->label('Floating layer for phones (optional)')
                        ->image()->directory('covers')->maxSize(3072)
                        ->helperText('Same size as the phone cover. Phones use the wide layer when this is empty.'),
                    Forms\Components\Toggle::make('lp_cover_text')->label('Write the product name and offer on the cover')->default(true)
                        ->helperText('For covers with empty space on the left. Turn off if your cover image already has text.'),
                    Forms\Components\FileUpload::make('lp_spec_image')->label('Specification section photo (optional)')
                        ->image()->imageEditor()->directory('specs')->maxSize(3072)
                        ->helperText('Portrait, 1080 × 1350 px works best. Without one, the second gallery photo is shown.'),
                    Forms\Components\Toggle::make('lp_enabled')->label('Landing page ready')
                        ->helperText('Marks the product as ad-ready in the product list. The page works for every product either way.'),
                    Forms\Components\TextInput::make('lp_headline')->label('Headline')->placeholder('Defaults to the product name'),
                    Forms\Components\Textarea::make('lp_subheadline')->label('Intro text')->rows(3),
                    Forms\Components\Repeater::make('lp_bullets')->label('Hero bullet points')
                        ->simple(Forms\Components\TextInput::make('text')->required())
                        ->addActionLabel('Add bullet')->defaultItems(0),
                    Forms\Components\Repeater::make('lp_features')->label('"Why it is special" cards')
                        ->schema([
                            Forms\Components\TextInput::make('title')->required(),
                            Forms\Components\TextInput::make('icon')->placeholder('bi-heart-fill')
                                ->helperText('A Bootstrap Icons name, e.g. bi-star-fill.'),
                            Forms\Components\Textarea::make('text')->rows(2)->columnSpanFull(),
                        ])->columns(2)->collapsible()->defaultItems(0)->addActionLabel('Add card')
                        ->itemLabel(fn (array $state) => $state['title'] ?? null),
                    Forms\Components\Repeater::make('lp_specs')->label('Specifications')
                        ->schema([
                            Forms\Components\TextInput::make('label')->required(),
                            Forms\Components\TextInput::make('value')->required(),
                        ])->columns(2)->defaultItems(0)->addActionLabel('Add row'),
                    Forms\Components\Repeater::make('lp_faqs')->label('FAQ')
                        ->schema([
                            Forms\Components\TextInput::make('q')->label('Question')->required(),
                            Forms\Components\Textarea::make('a')->label('Answer')->rows(2)->required(),
                        ])->collapsible()->defaultItems(0)->addActionLabel('Add question')
                        ->itemLabel(fn (array $state) => $state['q'] ?? null),
                ]),

                Forms\Components\Tabs\Tab::make('SEO')->icon('heroicon-o-magnifying-glass')->schema([
                    Forms\Components\TextInput::make('meta_title')->maxLength(70),
                    Forms\Components\Textarea::make('meta_description')->rows(3)->maxLength(170),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('image')->label('')->square()->size(48)
                    ->defaultImageUrl(asset('images/placeholder.svg')),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable()->limit(50)->wrap()
                    ->description(fn (Product $r) => $r->category?->name),
                Tables\Columns\TextColumn::make('price')->money('BDT')->sortable()
                    ->description(fn (Product $r) => $r->old_price ? '৳'.number_format($r->old_price) : null),
                Tables\Columns\TextColumn::make('offers_count')->counts('offers')->label('Offers')->badge()->color('info')->toggleable(),
                Tables\Columns\TextColumn::make('stock')->placeholder('—')->sortable()
                    ->color(fn ($state) => $state !== null && $state <= 5 ? 'danger' : null),
                Tables\Columns\ToggleColumn::make('is_active')->label('Visible'),
                Tables\Columns\ToggleColumn::make('is_featured')->label('Featured')->toggleable(),
                Tables\Columns\ToggleColumn::make('is_hot_deal')->label('Hot')->toggleable(),
                Tables\Columns\IconColumn::make('lp_enabled')->label('Ad page')->boolean()->toggleable(),
                Tables\Columns\TextColumn::make('views')->numeric()->sortable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')->since()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')->relationship('category', 'name')->searchable()->preload(),
                Tables\Filters\TernaryFilter::make('is_active')->label('Visible'),
                Tables\Filters\TernaryFilter::make('is_hot_deal')->label('Hot deal'),
                Tables\Filters\TernaryFilter::make('free_delivery'),
                Tables\Filters\Filter::make('low_stock')->label('Low stock (≤ 5)')
                    ->query(fn (Builder $query) => $query->whereNotNull('stock')->where('stock', '<=', 5)),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('view')->label('View in store')->icon('heroicon-o-eye')
                        ->url(fn (Product $r) => route('landing.show', $r), shouldOpenInNewTab: true),
                    Tables\Actions\Action::make('landing')->label('Landing page')->icon('heroicon-o-megaphone')
                        ->url(fn (Product $r) => route('landing.show', $r), shouldOpenInNewTab: true),
                    Tables\Actions\ReplicateAction::make()
                        ->excludeAttributes(['slug', 'sku', 'views', 'offers_count'])
                        ->beforeReplicaSaved(fn (Product $replica) => $replica->name .= ' (copy)'),
                    Tables\Actions\DeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('hide')->label('Hide from store')->icon('heroicon-o-eye-slash')
                        ->action(fn ($records) => $records->each->update(['is_active' => false]))->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('show')->label('Show in store')->icon('heroicon-o-eye')
                        ->action(fn ($records) => $records->each->update(['is_active' => true]))->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sku'];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }
}
