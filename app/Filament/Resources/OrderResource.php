<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\Product;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'order_number';

    public static function statusColor(string $status): string
    {
        return match ($status) {
            'pending' => 'warning',
            'confirmed', 'processing' => 'info',
            'shipped' => 'primary',
            'delivered' => 'success',
            'cancelled', 'returned' => 'danger',
            default => 'gray',
        };
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Group::make([
                Forms\Components\Section::make('Customer')->schema([
                    Forms\Components\TextInput::make('customer_name')->required(),
                    Forms\Components\TextInput::make('phone')->tel()->required(),
                    Forms\Components\Textarea::make('address')->required()->rows(2)->columnSpanFull(),
                    Forms\Components\Select::make('shipping_zone')->options(Order::ZONES)->required()->default('inside_dhaka'),
                    Forms\Components\Textarea::make('customer_note')->rows(2),
                ])->columns(2),
                Forms\Components\Section::make('Items')->schema([
                    Forms\Components\Repeater::make('items')->relationship()->hiddenLabel()
                        ->schema([
                            Forms\Components\Select::make('product_id')->label('Product')
                                ->options(fn () => Product::orderBy('name')->pluck('name', 'id'))->searchable()
                                ->live()->afterStateUpdated(function ($state, Forms\Set $set) {
                                    if ($p = Product::find($state)) {
                                        $set('name', $p->name);
                                        $set('unit_price', $p->price);
                                        $set('image', $p->image);
                                    }
                                })->columnSpan(3),
                            Forms\Components\TextInput::make('name')->required()->columnSpan(3),
                            Forms\Components\TextInput::make('quantity')->numeric()->minValue(1)->default(1)->required(),
                            Forms\Components\TextInput::make('unit_price')->label('Price (৳)')->numeric()->required(),
                            Forms\Components\Hidden::make('image'),
                            Forms\Components\Hidden::make('line_total')->default(0),
                        ])->columns(8)->defaultItems(1)->addActionLabel('Add item')
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data) => $data + ['line_total' => (int) $data['quantity'] * (int) $data['unit_price']])
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data) => array_merge($data, ['line_total' => (int) $data['quantity'] * (int) $data['unit_price']])),
                ]),
            ])->columnSpan(['lg' => 2]),
            Forms\Components\Group::make([
                Forms\Components\Section::make('Status')->schema([
                    Forms\Components\Select::make('status')->options(Order::STATUSES)->required()->default('confirmed')->native(false),
                    Forms\Components\Select::make('payment_method')->options(Order::PAYMENT_METHODS)->default('cod')->required(),
                    Forms\Components\TextInput::make('transaction_id')->label('Payment TrxID'),
                    Forms\Components\TextInput::make('courier')->datalist(['Steadfast', 'Pathao', 'RedX', 'Sundarban', 'SA Paribahan']),
                    Forms\Components\TextInput::make('tracking_code')->label('Courier tracking / consignment ID'),
                    Forms\Components\Textarea::make('admin_note')->label('Internal note')->rows(3),
                ]),
                Forms\Components\Section::make('Totals')->schema([
                    Forms\Components\TextInput::make('shipping_charge')->numeric()->default(0)->prefix('৳'),
                    Forms\Components\TextInput::make('discount')->numeric()->default(0)->prefix('৳'),
                    Forms\Components\Placeholder::make('total_display')->label('Total')
                        ->content(fn (?Order $record) => $record ? '৳'.number_format($record->total) : 'Calculated on save'),
                ]),
            ])->columnSpan(['lg' => 1]),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->label('Order')->searchable()->weight('bold')
                    ->description(fn (Order $o) => $o->created_at->format('d M, h:i A')),
                Tables\Columns\TextColumn::make('customer_name')->label('Customer')->searchable()
                    ->description(fn (Order $o) => $o->phone),
                Tables\Columns\TextColumn::make('phone')->searchable()->copyable()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('items.name')->label('Items')->listWithLineBreaks()->limitList(2)->limit(40)->toggleable(),
                Tables\Columns\TextColumn::make('total')->money('BDT')->sortable(),
                Tables\Columns\SelectColumn::make('status')->options(Order::STATUSES)->selectablePlaceholder(false),
                Tables\Columns\TextColumn::make('shipping_zone')->label('Zone')
                    ->formatStateUsing(fn ($state) => $state === 'inside_dhaka' ? 'Dhaka' : 'Outside')->badge()->color('gray')->toggleable(),
                Tables\Columns\TextColumn::make('source')->badge()->color(fn ($state) => $state === 'landing' ? 'success' : 'gray')->toggleable(),
                Tables\Columns\TextColumn::make('payment_method')->label('Payment')->badge()->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('courier')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(Order::STATUSES)->multiple(),
                Tables\Filters\SelectFilter::make('source')->options(['store' => 'Store', 'landing' => 'Landing page']),
                Tables\Filters\Filter::make('created_at')->form([
                    Forms\Components\DatePicker::make('from'),
                    Forms\Components\DatePicker::make('until'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '>=', $v))
                    ->when($data['until'] ?? null, fn ($q, $v) => $q->whereDate('created_at', '<=', $v))),
            ])
            ->actions([
                Tables\Actions\Action::make('call')->icon('heroicon-o-phone')->iconButton()->color('success')
                    ->url(fn (Order $o) => 'tel:'.$o->phone),
                Tables\Actions\ViewAction::make()->iconButton(),
                Tables\Actions\EditAction::make()->iconButton(),
                Tables\Actions\Action::make('invoice')->icon('heroicon-o-printer')->iconButton()->color('gray')
                    ->url(fn (Order $o) => route('admin.invoices', ['ids' => $o->id]), shouldOpenInNewTab: true),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    ...collect(['confirmed', 'shipped', 'delivered', 'cancelled'])->map(fn ($status) => Tables\Actions\BulkAction::make('mark_'.$status)
                        ->label('Mark as '.Order::STATUSES[$status])->icon('heroicon-o-arrow-path')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => $status]))
                        ->deselectRecordsAfterCompletion())->all(),
                    Tables\Actions\BulkAction::make('invoices')->label('Print invoices')->icon('heroicon-o-printer')
                        ->action(fn (Collection $records) => redirect()->route('admin.invoices', ['ids' => $records->pluck('id')->join(',')])),
                    Tables\Actions\BulkAction::make('courier_csv')->label('Export for courier (CSV)')->icon('heroicon-o-truck')
                        ->action(fn (Collection $records) => static::courierCsv($records)),
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** CSV in Steadfast bulk-upload column order (works for most BD couriers with minor edits). */
    public static function courierCsv(Collection $orders): StreamedResponse
    {
        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Bangla correctly
            fputcsv($out, ['Invoice', 'Name', 'Address', 'Phone', 'Amount', 'Note']);
            foreach ($orders->load('items') as $o) {
                $cod = $o->payment_method === 'cod' ? $o->total : 0;
                fputcsv($out, [$o->order_number, $o->customer_name, $o->address, $o->phone, $cod,
                    $o->items->map(fn ($i) => $i->name.' x'.$i->quantity)->join(', ')]);
            }
            fclose($out);
        }, 'courier-'.now()->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    public static function infolist(Infolists\Infolist $infolist): Infolists\Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make()->schema([
                Infolists\Components\TextEntry::make('order_number')->weight('bold'),
                Infolists\Components\TextEntry::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => static::statusColor($state)),
                Infolists\Components\TextEntry::make('created_at')->dateTime('d M Y, h:i A'),
                Infolists\Components\TextEntry::make('source')->badge(),
            ])->columns(4),
            Infolists\Components\Section::make('Customer')->schema([
                Infolists\Components\TextEntry::make('customer_name'),
                Infolists\Components\TextEntry::make('phone')->copyable()->url(fn (Order $o) => 'tel:'.$o->phone),
                Infolists\Components\TextEntry::make('shipping_zone')->formatStateUsing(fn ($state) => Order::ZONES[$state] ?? $state),
                Infolists\Components\TextEntry::make('address')->columnSpanFull(),
                Infolists\Components\TextEntry::make('customer_note')->placeholder('—')->columnSpanFull(),
            ])->columns(3),
            Infolists\Components\Section::make('Items')->schema([
                Infolists\Components\RepeatableEntry::make('items')->hiddenLabel()->schema([
                    Infolists\Components\ImageEntry::make('image')->hiddenLabel()->height(48)->disk('public')
                        ->defaultImageUrl(asset('images/placeholder.svg')),
                    Infolists\Components\TextEntry::make('name')->hiddenLabel()->columnSpan(3),
                    Infolists\Components\TextEntry::make('quantity')->hiddenLabel()->prefix('× '),
                    Infolists\Components\TextEntry::make('line_total')->hiddenLabel()->money('BDT'),
                ])->columns(6),
                Infolists\Components\Grid::make(4)->schema([
                    Infolists\Components\TextEntry::make('subtotal')->money('BDT'),
                    Infolists\Components\TextEntry::make('shipping_charge')->money('BDT'),
                    Infolists\Components\TextEntry::make('discount')->money('BDT'),
                    Infolists\Components\TextEntry::make('total')->money('BDT')->weight('bold')->size('lg'),
                ]),
            ]),
            Infolists\Components\Section::make('Payment & delivery')->schema([
                Infolists\Components\TextEntry::make('payment_method')->formatStateUsing(fn ($state) => Order::PAYMENT_METHODS[$state] ?? $state),
                Infolists\Components\TextEntry::make('transaction_id')->placeholder('—'),
                Infolists\Components\TextEntry::make('courier')->placeholder('—'),
                Infolists\Components\TextEntry::make('tracking_code')->placeholder('—'),
                Infolists\Components\TextEntry::make('admin_note')->placeholder('—')->columnSpanFull(),
                Infolists\Components\TextEntry::make('ip_address')->label('IP')->placeholder('—'),
            ])->columns(4),
        ]);
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['order_number', 'phone', 'customer_name'];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
