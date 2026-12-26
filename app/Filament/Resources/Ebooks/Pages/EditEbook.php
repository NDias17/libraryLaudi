<?php

namespace App\Filament\Resources\Ebooks\Pages;

use App\Enums\EbookStatus;
use App\Filament\Resources\Ebooks\Actions\EbookActions;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Ebooks\Pages\Concerns\HandlesEbookUploads;
use App\Models\Ebook;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditEbook extends EditRecord
{
    use HandlesEbookUploads;

    protected static string $resource = EbookResource::class;

    public function getTitle(): string|Htmlable
    {
        $record = $this->getRecord();

        return $record instanceof Ebook ? $record->title : 'Editar Ebook';
    }

    protected function getHeaderActions(): array
    {
        $record = $this->getRecord();

        if ($record instanceof Ebook && $record->status === EbookStatus::AProcessar) {
            return [];
        }

        return [
            ViewAction::make()
                ->label('Visualizar')
                ->icon('heroicon-m-eye'),
            ...EbookActions::all(),
        ];
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()
            ->label('Guardar alterações')
            ->icon('heroicon-m-check');
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()
            ->label('Cancelar')
            ->color('rubor');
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
