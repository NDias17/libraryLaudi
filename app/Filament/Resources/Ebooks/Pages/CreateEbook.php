<?php

namespace App\Filament\Resources\Ebooks\Pages;

use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Ebooks\Pages\Concerns\HandlesEbookUploads;
use Filament\Resources\Pages\CreateRecord;

class CreateEbook extends CreateRecord
{
    use HandlesEbookUploads;

    protected static string $resource = EbookResource::class;
}
