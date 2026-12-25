<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Purchases\Actions\PurchaseActions;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewPurchase extends ViewRecord
{
    protected static string $resource = PurchaseResource::class;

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
            Dashboard::getUrl() => 'Painel',
            PurchaseResource::getUrl('index') => 'Compras',
            $record instanceof Purchase ? $record->reference_code : 'Compra',
        ];
    }
}
