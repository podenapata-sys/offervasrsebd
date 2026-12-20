<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Models\Order;

trait RecalculatesTotals
{
    protected function recalculate(Order $order): void
    {
        $order->load('items');
        $subtotal = (int) $order->items->sum('line_total');
        $order->update([
            'subtotal' => $subtotal,
            'total' => max(0, $subtotal + (int) $order->shipping_charge - (int) $order->discount),
        ]);
    }
}
