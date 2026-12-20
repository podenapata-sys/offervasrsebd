<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\ChartWidget;

class OrdersChart extends ChartWidget
{
    protected static ?string $heading = 'Orders – last 30 days';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $days = collect(range(29, 0))->map(fn ($d) => today()->subDays($d));
        $rows = Order::where('created_at', '>=', today()->subDays(29))
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->get(['created_at', 'total'])
            ->groupBy(fn ($o) => $o->created_at->toDateString());

        return [
            'datasets' => [[
                'label' => 'Orders',
                'data' => $days->map(fn ($d) => isset($rows[$d->toDateString()]) ? $rows[$d->toDateString()]->count() : 0)->all(),
                'borderColor' => '#1597d1',
                'backgroundColor' => 'rgba(40,198,239,.15)',
                'fill' => true,
                'tension' => 0.3,
            ]],
            'labels' => $days->map(fn ($d) => $d->format('d M'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
