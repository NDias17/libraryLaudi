<?php

namespace App\Filament\Resources\Ebooks\Pages;

use App\Filament\Resources\Ebooks\Actions\EbookActions;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Models\Ebook;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;

class ViewEbook extends ViewRecord
{
    protected static string $resource = EbookResource::class;

    public function getTitle(): string|Htmlable
    {
        $record = $this->getRecord();

        return $record instanceof Ebook ? $record->title : 'Visualizar Ebook';
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()
                ->label('Editar')
                ->icon('heroicon-m-pencil-square'),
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
            EbookResource::getUrl('index') => 'Ebooks',
            $record instanceof Ebook ? $record->title : 'Ebook',
        ];
    }
}
