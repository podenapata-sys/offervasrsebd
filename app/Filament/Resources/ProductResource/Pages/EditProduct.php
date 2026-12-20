<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Resources\ProductResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('view')->label('View in store')->icon('heroicon-o-eye')->color('gray')
                ->url(fn () => route('product.show', $this->record), shouldOpenInNewTab: true),
            Actions\Action::make('landing')->label('Landing page')->icon('heroicon-o-megaphone')->color('gray')
                ->url(fn () => route('landing.show', $this->record), shouldOpenInNewTab: true),
            Actions\DeleteAction::make(),
        ];
    }
}
