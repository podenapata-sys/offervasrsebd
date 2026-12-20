<?php

namespace App\Filament\Widgets;

use App\Models\OrderItem;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class TopProducts extends BaseWidget
{
    protected static ?int $sort = 4;

    protected static ?string $heading = 'Best sellers – last 30 days';

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                OrderItem::query()
                    ->select('product_id', DB::raw('MIN(order_items.id) as id'), DB::raw('MIN(order_items.name) as name'),
                        DB::raw('SUM(quantity) as qty'), DB::raw('SUM(line_total) as revenue'))
                    ->whereHas('order', fn ($q) => $q->where('created_at', '>=', now()->subDays(30))->whereNotIn('status', ['cancelled', 'returned']))
                    ->groupBy('product_id')
                    ->orderByDesc('revenue')
                    ->limit(5)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('name')->limit(60),
                Tables\Columns\TextColumn::make('qty')->label('Sold'),
                Tables\Columns\TextColumn::make('revenue')->money('BDT'),
            ]);
    }
}
