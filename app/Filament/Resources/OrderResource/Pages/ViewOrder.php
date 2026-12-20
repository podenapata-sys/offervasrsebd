<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        $next = ['pending' => 'confirmed', 'confirmed' => 'shipped', 'processing' => 'shipped', 'shipped' => 'delivered'];

        return [
            Actions\Action::make('advance')
                ->label(fn () => isset($next[$this->record->status]) ? 'Mark '.Order::STATUSES[$next[$this->record->status]] : '')
                ->visible(fn () => isset($next[$this->record->status]))
                ->icon('heroicon-o-check-circle')->color('success')
                ->action(function () use ($next) {
                    $this->record->update(['status' => $next[$this->record->status]]);
                    $this->refreshFormData(['status']);
                }),
            Actions\Action::make('cancel')->label('Cancel order')->color('danger')->icon('heroicon-o-x-circle')
                ->visible(fn () => ! in_array($this->record->status, ['cancelled', 'delivered', 'returned']))
                ->requiresConfirmation()
                ->action(fn () => $this->record->update(['status' => 'cancelled'])),
            Actions\Action::make('whatsapp')->label('WhatsApp')->color('gray')->icon('heroicon-o-chat-bubble-left-right')
                ->url(fn () => 'https://wa.me/88'.ltrim($this->record->phone, '+').'?text='.rawurlencode(
                    "আসসালামু আলাইকুম {$this->record->customer_name}, Offer Verse BD থেকে বলছি। আপনার অর্ডার #{$this->record->order_number} (৳{$this->record->total}) কনফার্ম করতে মেসেজ দিচ্ছি।"
                ), shouldOpenInNewTab: true),
            Actions\Action::make('invoice')->label('Invoice')->color('gray')->icon('heroicon-o-printer')
                ->url(fn () => route('admin.invoices', ['ids' => $this->record->id]), shouldOpenInNewTab: true),
            Actions\EditAction::make(),
        ];
    }
}
