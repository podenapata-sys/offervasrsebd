<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Services\OrderService;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    use RecalculatesTotals;

    protected static string $resource = OrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['phone'] = OrderService::normalisePhone($data['phone']);
        $data['source'] = 'phone';

        return $data + ['subtotal' => 0, 'total' => 0];
    }

    protected function afterCreate(): void
    {
        $this->recalculate($this->record);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}
