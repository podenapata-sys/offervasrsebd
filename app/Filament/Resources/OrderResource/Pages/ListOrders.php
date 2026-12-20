<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('New phone order')];
    }

    public function getTabs(): array
    {
        $counts = Order::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $tabs = ['all' => Tab::make('All')];
        foreach (Order::STATUSES as $key => $label) {
            $tabs[$key] = Tab::make($label)
                ->badge($counts[$key] ?? null)
                ->modifyQueryUsing(fn ($query) => $query->where('status', $key));
        }

        return $tabs;
    }
}
