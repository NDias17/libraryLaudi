<?php

namespace App\Filament\Resources\Ebooks\Pages;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Ebooks\Actions\EbookActions;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Models\Ebook;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewEbook extends ViewRecord
{
    protected static string $resource = EbookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            ...EbookActions::all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        $record = $this->getRecord();

        return [
            Dashboard::getUrl() => 'Painel',
            EbookResource::getUrl('index') => 'Ebooks',
            $record instanceof Ebook ? $record->title : 'Ver Ebook',
        ];
    }
}
