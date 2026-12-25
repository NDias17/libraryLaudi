<?php

namespace App\Filament\Resources\Ebooks\Schemas;

use App\Enums\EbookStatus;
use App\Models\Ebook;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class EbookInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Identidade editorial')
                    ->description('Dados públicos do Ebook no catálogo.')
                    ->schema([
                        ImageEntry::make('cover_path')
                            ->label('Capa')
                            ->disk(Ebook::COVER_DISK)
                            ->height(160)
                            ->columnSpanFull(),
                        TextEntry::make('title')
                            ->label('Título'),
                        TextEntry::make('slug')
                            ->label('Slug'),
                        TextEntry::make('description')
                            ->label('Descrição')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),

                Section::make('Publicação e processamento')
                    ->description('Estado editorial, preço, páginas e último erro de processamento.')
                    ->schema([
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
                        TextEntry::make('publication_readiness')
                            ->label('Estado e próximo passo')
                            ->state(fn (Ebook $record): string => $record->refresh()->publicationStatusMessage())
                            ->columnSpanFull(),
                        TextEntry::make('processing_error')
                            ->label('Erro de processamento')
                            ->placeholder('—')
                            ->formatStateUsing(fn (?string $state): ?string => $state === null ? null : Str::limit($state, 500))
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
            ]);
    }
}
