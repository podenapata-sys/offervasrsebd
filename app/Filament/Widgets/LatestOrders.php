<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestOrders extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(Order::query()->latest()->limit(8))
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->weight('bold'),
                Tables\Columns\TextColumn::make('customer_name')->description(fn (Order $o) => $o->phone),
                Tables\Columns\TextColumn::make('total')->money('BDT'),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->formatStateUsing(fn ($state) => Order::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => OrderResource::statusColor($state)),
                Tables\Columns\TextColumn::make('created_at')->since(),
            ])
            ->recordUrl(fn (Order $o) => OrderResource::getUrl('view', ['record' => $o]));
    }
}
