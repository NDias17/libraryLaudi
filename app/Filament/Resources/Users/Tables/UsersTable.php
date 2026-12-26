<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\UserRole;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

final class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nome')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                TextColumn::make('role')
                    ->label('Papel')
                    ->badge()
                    ->formatStateUsing(fn (UserRole $state): string => $state->label())
                    ->color(fn (UserRole $state): string => $state->color()),
                TextColumn::make('created_at')
                    ->label('Criada em')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('role')
                    ->label('Papel')
                    ->options(UserRole::options()),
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
            ->defaultSort('name')
            ->stackedOnMobile()
            ->searchPlaceholder('Pesquisar')
            ->emptyStateHeading('Ainda sem utilizadores')
            ->emptyStateDescription('As contas criadas no registo ou no painel aparecem aqui.')
            ->emptyStateIcon('heroicon-o-users')
            ->recordActionsColumnLabel('Acções')
            ->recordActions([
                EditAction::make()
                    ->label('Editar')
                    ->icon('heroicon-m-pencil-square')
                    ->iconButton()
                    ->tooltip('Editar'),
            ]);
    }
}
