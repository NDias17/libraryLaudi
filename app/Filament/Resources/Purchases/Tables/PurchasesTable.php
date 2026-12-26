<?php

namespace App\Filament\Resources\Purchases\Tables;

use App\Enums\PurchaseStatus;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PurchasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'user',
                'ebook',
                'coupon',
            ]))
            ->columns([
                TextColumn::make('reference_code')
                    ->label('Código')
                    ->searchable()
                    ->weight('bold')
                    ->url(fn (Purchase $record): string => PurchaseResource::getUrl('view', ['record' => $record])),
                TextColumn::make('user.name')
                    ->label('Leitora')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user.email')
                    ->label('Email')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('ebook.title')
                    ->label('Ebook')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('final_price_kz')
                    ->label('Preço final')
                    ->formatStateUsing(fn (int $state): string => number_format($state, 0, ',', '.').' Kz')
                    ->sortable(),
                TextColumn::make('discount_kz')
                    ->label('Desconto')
                    ->formatStateUsing(fn (int $state): string => $state > 0
                        ? '−'.number_format($state, 0, ',', '.').' Kz'
                        : '—')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('coupon.percentage')
                    ->label('Cupão')
                    ->formatStateUsing(fn (?int $state, Purchase $record): string => match (true) {
                        $state === null => '—',
                        $record->status === PurchaseStatus::Rejeitada,
                        $record->status === PurchaseStatus::Cancelada => $state.'% (libertado)',
                        default => $state.'%',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (PurchaseStatus $state): string => $state->label())
                    ->color(fn (PurchaseStatus $state): string => $state->color()),
                TextColumn::make('created_at')
                    ->label('Criada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                TextColumn::make('reviewed_at')
                    ->label('Revista em')
                    ->dateTime('d/m/Y H:i')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options(PurchaseStatus::options()),
            ], layout: FiltersLayout::Modal)
            ->filtersTriggerAction(fn (Action $action): Action => $action
                ->button()
                ->label('Filtros')
                ->icon('heroicon-o-funnel'))
            ->columnManager(false)
            ->header(fn (object $livewire) => view('filament.tables.tabs', [
                'tabs' => $livewire->getCachedTabs(),
                'activeTab' => $livewire->activeTab,
            ]))
            ->extraAttributes(['class' => 'laudi-stacked-table'])
            ->defaultSort('created_at', 'desc')
            ->stackedOnMobile()
            ->searchPlaceholder('Pesquisar')
            ->emptyStateHeading('Ainda sem compras')
            ->emptyStateDescription('As compras criadas pelas leitoras aparecem aqui para validação.')
            ->emptyStateIcon('heroicon-o-shopping-bag');
    }
}
