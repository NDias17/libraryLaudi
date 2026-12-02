<?php

namespace App\Filament\Resources\Ebooks\Schemas;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class EbookInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                ImageEntry::make('cover_path')
                    ->label('Capa')
                    ->disk(Ebook::COVER_DISK)
                    ->height(160),
                TextEntry::make('title')
                    ->label('Título'),
                TextEntry::make('slug')
                    ->label('Slug'),
                TextEntry::make('description')
                    ->label('Descrição')
                    ->placeholder('—')
                    ->columnSpanFull(),
                TextEntry::make('price_kz')
                    ->label('Preço')
                    ->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', '.').' Kz'),
                TextEntry::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EbookStatus $state): string => $state->label())
                    ->color(fn (EbookStatus $state): string => $state->color()),
                TextEntry::make('page_count')
                    ->label('Páginas')
                    ->numeric(),
                TextEntry::make('preview_pages')
                    ->label('Páginas de degustação')
                    ->numeric(),
                TextEntry::make('published_at')
                    ->label('Publicado em')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Ainda não publicado'),
                TextEntry::make('updated_at')
                    ->label('Actualizado em')
                    ->dateTime('d/m/Y H:i'),
            ]);
    }
}
