<?php

namespace App\Filament\Resources\Ebooks\Pages;

use App\Filament\Resources\Ebooks\Actions\EbookActions;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Ebooks\Pages\Concerns\HandlesEbookUploads;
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
}
