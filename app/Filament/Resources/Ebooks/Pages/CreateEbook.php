<?php

namespace App\Filament\Resources\Ebooks\Pages;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Ebooks\Pages\Concerns\HandlesEbookUploads;
use Filament\Resources\Pages\CreateRecord;

class CreateEbook extends CreateRecord
{
    use HandlesEbookUploads;

    protected static string $resource = EbookResource::class;

    /**
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            Dashboard::getUrl() => 'Painel',
            EbookResource::getUrl('index') => 'Ebooks',
            'Novo Ebook',
        ];
    }
}
