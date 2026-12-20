<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected static ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $valid = fn ($q) => $q->whereNotIn('status', ['cancelled', 'returned']);
        $today = Order::whereDate('created_at', today())->tap($valid);
        $month = Order::where('created_at', '>=', now()->startOfMonth())->tap($valid);
        $trend = collect(range(6, 0))->map(fn ($d) => Order::whereDate('created_at', today()->subDays($d))->count())->all();
        $delivered = Order::where('status', 'delivered')->count();
        $closed = Order::whereIn('status', ['delivered', 'returned', 'cancelled'])->count();

        return [
            Stat::make("Today's orders", $today->count())
                ->description('৳'.number_format((clone $today)->sum('total')).' value')
                ->chart($trend)->color('primary'),
            Stat::make('Pending confirmation', Order::where('status', 'pending')->count())
                ->description('Call these customers first')->color('warning')
                ->url(route('filament.admin.resources.orders.index', ['activeTab' => 'pending'])),
            Stat::make('This month', '৳'.number_format((clone $month)->sum('total')))
                ->description($month->count().' orders (excl. cancelled)'),
            Stat::make('Delivery success', $closed ? round($delivered / $closed * 100).'%' : '—')
                ->description('Delivered vs cancelled + returned'),
        ];
    }
}
