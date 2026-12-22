<?php

namespace App\Filament\Resources\Ebooks\Tables;

use App\Enums\EbookStatus;
use App\Enums\LegacyPublicationStatus;
use App\Filament\Resources\Ebooks\Actions\EbookActions;
use App\Models\Ebook;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EbooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_path')
                    ->label('Capa')
                    ->disk(Ebook::COVER_DISK)
                    ->height(60),
                TextColumn::make('title')
                    ->label('Título')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EbookStatus $state): string => $state->label())
                    ->color(fn (EbookStatus $state): string => $state->color()),
                TextColumn::make('legacy_publication_status')
                    ->label('Cupões')
                    ->badge()
                    ->formatStateUsing(fn (LegacyPublicationStatus $state): string => $state->label())
                    ->color(fn (LegacyPublicationStatus $state): string => match ($state) {
                        LegacyPublicationStatus::Unclassified => 'warning',
                        LegacyPublicationStatus::PreviouslyPublished => 'gray',
                        LegacyPublicationStatus::NeverPublished => 'success',
                    })
                    ->toggleable(),
                TextColumn::make('price_kz')
                    ->label('Preço')
                    ->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', '.').' Kz')
                    ->sortable(),
                TextColumn::make('page_count')
                    ->label('Páginas')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('preview_pages')
                    ->label('Degustação')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label('Actualizado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(EbookStatus::options()),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                ...EbookActions::all(),
            ])
            ->poll('10s');
    }
}
