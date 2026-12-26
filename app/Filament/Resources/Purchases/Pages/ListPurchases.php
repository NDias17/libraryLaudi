<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Enums\PurchaseStatus;
use App\Filament\Resources\Purchases\PurchaseResource;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

class ListPurchases extends ListRecords
{
    protected static string $resource = PurchaseResource::class;

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'em-validacao' => Tab::make('Em validação')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PurchaseStatus::EmValidacao)),
            'aguarda-comprovativo' => Tab::make('Aguarda comprovativo')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PurchaseStatus::AguardaComprovativo)),
            'aprovadas' => Tab::make('Aprovadas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PurchaseStatus::Aprovada)),
            'rejeitadas' => Tab::make('Rejeitadas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', PurchaseStatus::Rejeitada)),
            'todas' => Tab::make('Todas'),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }
}
