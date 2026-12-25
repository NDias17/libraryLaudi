<?php

namespace App\Filament\Resources\Ebooks\Pages;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Ebooks\Actions\EbookActions;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Ebooks\Pages\Concerns\HandlesEbookUploads;
use App\Models\Ebook;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditEbook extends EditRecord
{
    use HandlesEbookUploads;

    protected static string $resource = EbookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            ...EbookActions::all(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        $record = $this->getRecord();
        $title = $record instanceof Ebook ? $record->title : 'Ver Ebook';

        return [
            Dashboard::getUrl() => 'Painel',
            EbookResource::getUrl('index') => 'Ebooks',
            EbookResource::getUrl('view', ['record' => $record]) => $title,
            'Editar Ebook',
        ];
    }
}
