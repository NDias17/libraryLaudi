<?php

namespace App\Filament\Resources\Reviews\Pages;

use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\User;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

final class ListReviews extends ListRecords
{
    protected static string $resource = ReviewResource::class;

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            EbookResource::getUrl('index') => 'Ebooks',
            'Avaliações',
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $user = auth()->user();

        if ($user instanceof User && $user->isDeveloper()) {
            return [
                'todas' => Tab::make('Todas'),
            ];
        }

        return [
            'todas' => Tab::make('Todas'),
            'visiveis' => Tab::make('Visíveis')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNull('hidden_at')),
            'ocultas' => Tab::make('Ocultas')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereNotNull('hidden_at')),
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
