<?php

namespace App\Filament\Resources\Ebooks\Tables;

use App\Enums\EbookStatus;
use App\Enums\LegacyPublicationStatus;
use App\Filament\Resources\Ebooks\Actions\EbookActions;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Models\Ebook;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class EbooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('cover_path')
                    ->label('Capa')
                    ->disk(Ebook::COVER_DISK)
                    ->height(60)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('title')
                    ->label('Título')
                    ->formatStateUsing(fn (string $state, Ebook $record): HtmlString => new HtmlString(
                        view('filament.columns.ebook-title', ['ebook' => $record])->render(),
                    ))
                    ->html()
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EbookStatus $state): string => $state->label())
                    ->color(fn (EbookStatus $state): string => $state->color()),
                TextColumn::make('price_kz')
                    ->label('Preço')
                    ->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', '.').' Kz')
                    ->sortable(),
                TextColumn::make('page_count')
                    ->label('Páginas')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('legacy_publication_status')
                    ->label('Cupões')
                    ->formatStateUsing(fn (LegacyPublicationStatus $state): string => $state->label())
                    ->color(fn (LegacyPublicationStatus $state): string => match ($state) {
                        LegacyPublicationStatus::Unclassified => 'warning',
                        LegacyPublicationStatus::PreviouslyPublished => 'gray',
                        LegacyPublicationStatus::NeverPublished => 'success',
                    }),
                TextColumn::make('preview_pages')
                    ->label('Degustação')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Actualizado em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(EbookStatus::options()),
            ], layout: FiltersLayout::Modal)
            ->filtersTriggerAction(fn (Action $action): Action => $action
                ->button()
                ->label('Filtros')
                ->icon('heroicon-o-funnel'))
            ->columnManager(false)
            ->recordActions([
                ViewAction::make()
                    ->label('Visualizar')
                    ->icon('heroicon-m-eye')
                    ->iconButton()
                    ->tooltip('Visualizar')
                    ->url(fn (Ebook $record): string => EbookResource::getUrl('view', ['record' => $record]))
                    ->hidden(fn (Ebook $record): bool => $record->status !== EbookStatus::AProcessar),
                EditAction::make()
                    ->label('Editar')
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->tooltip('Editar')
                    ->hidden(fn (Ebook $record): bool => $record->status === EbookStatus::AProcessar),
                EbookActions::publish()
                    ->iconButton()
                    ->tooltip('Publicar')
                    ->visible(fn (Ebook $record): bool => $record->status === EbookStatus::Rascunho),
                EbookActions::unpublish()
                    ->iconButton()
                    ->tooltip('Despublicar'),
                EbookActions::reprocess()
                    ->iconButton()
                    ->tooltip('Reprocessar')
                    ->visible(fn (Ebook $record): bool => filled($record->original_path)
                        && ($record->status === EbookStatus::Falhou
                            || ($record->isPublished() && filled($record->processing_error)))),
                EbookActions::classifyLegacy()
                    ->iconButton()
                    ->tooltip('Classificar para cupões'),
            ])
            ->recordActionsColumnLabel('Acções')
            ->header(fn (object $livewire) => view('filament.tables.tabs', [
                'tabs' => $livewire->getCachedTabs(),
                'activeTab' => $livewire->activeTab,
            ]))
            ->extraAttributes(['class' => 'laudi-stacked-table'])
            ->defaultSort('updated_at', 'desc')
            ->stackedOnMobile()
            ->searchPlaceholder('Pesquisar')
            ->emptyStateHeading('Ainda sem Ebooks')
            ->emptyStateDescription('Cria o primeiro Ebook e envia o PDF para começar o catálogo.')
            ->emptyStateIcon('heroicon-o-book-open')
            ->poll('10s');
    }
}
