<?php

namespace App\Filament\Resources\Ebooks\Pages;

use App\Enums\EbookStatus;
use App\Filament\Resources\Ebooks\EbookResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

class ListEbooks extends ListRecords
{
    protected static string $resource = EbookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Criar Ebook')
                ->icon('heroicon-m-plus'),
        ];
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'todos' => Tab::make('Todos'),
            'publicados' => Tab::make('Publicados')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', EbookStatus::Publicado)),
            'rascunhos' => Tab::make('Rascunhos')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', EbookStatus::Rascunho)),
            'com-falha' => Tab::make('Com falha')
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', EbookStatus::Falhou)),
        ];
    }

    /**
     * As listas são o topo da secção e não precisam de breadcrumbs.
     *
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [];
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
