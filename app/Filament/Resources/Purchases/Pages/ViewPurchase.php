<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Filament\Resources\Purchases\Actions\PurchaseActions;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewPurchase extends ViewRecord
{
    protected static string $resource = PurchaseResource::class;

    public function getTitle(): string|Htmlable
    {
        $record = $this->getRecord();

        return $record instanceof Purchase ? $record->reference_code : 'Compra';
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return PurchaseActions::all();
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        $record = $this->getRecord();

        return [
            PurchaseResource::getUrl('index') => 'Compras',
            $record instanceof Purchase ? $record->reference_code : 'Compra',
        ];
    }
}
