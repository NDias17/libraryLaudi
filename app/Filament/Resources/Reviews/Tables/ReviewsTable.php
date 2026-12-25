<?php

namespace App\Filament\Resources\Reviews\Tables;

use App\Models\Review;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

final class ReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query): Builder {
                $query->with(['ebook', 'user']);

                return auth()->user()?->isDeveloper() === true
                    ? $query->whereNull('hidden_at')
                    : $query;
            })
            ->columns([
                TextColumn::make('ebook.title')
                    ->label('Ebook')
                    ->searchable(),
                TextColumn::make('user.name')
                    ->label('Leitora')
                    ->searchable()
                    ->formatStateUsing(function (?string $state): string {
                        $name = trim($state ?? '');

                        if (auth()->user()?->isAdmin() === true) {
                            return $name === '' ? 'Leitora' : $name;
                        }

                        return self::publicName($name);
                    }),
                TextColumn::make('rating')
                    ->label('Estrelas')
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state)),
                TextColumn::make('comment')
                    ->label('Comentário')
                    ->limit(50)
                    ->toggleable(),
                TextColumn::make('status_label')
                    ->label('Estado')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() === true)
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Visível' ? 'success' : 'gray'),
                TextColumn::make('hidden_reason')
                    ->label('Motivo')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() === true)
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Data')
                    ->dateTime('d/m/Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('visibility')
                    ->label('Estado')
                    ->visible(fn (): bool => auth()->user()?->isAdmin() === true)
                    ->options(['visible' => 'Visível', 'hidden' => 'Oculta'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'visible' => $query->whereNull('hidden_at'),
                        'hidden' => $query->whereNotNull('hidden_at'),
                        default => $query,
                    }),
            ])
            ->extraAttributes(['class' => 'laudi-stacked-table'])
            ->defaultSort('created_at', 'desc')
            ->stackedOnMobile()
            ->searchPlaceholder('Pesquisar avaliações')
            ->emptyStateHeading('Ainda sem avaliações')
            ->emptyStateDescription('As avaliações deixadas pelas leitoras aparecem aqui para moderação.')
            ->emptyStateIcon('heroicon-o-star')
            ->recordActions([
                Action::make('hide')
                    ->label('Ocultar')
                    ->icon('heroicon-o-eye-slash')
                    ->iconButton()
                    ->tooltip('Ocultar avaliação')
                    ->color('ameixa')
                    ->visible(fn (Review $record): bool => Gate::allows('hide', $record))
                    ->modalHeading('Ocultar esta avaliação?')
                    ->modalDescription('O motivo fica visível para a autora.')
                    ->modalSubmitActionLabel('Ocultar')
                    ->modalCancelAction(fn (Action $action): Action => $action->label('Cancelar')->color('rubor'))
                    ->form([
                        Textarea::make('reason')
                            ->label('Motivo')
                            ->required()
                            ->rows(3)
                            ->maxLength(1000),
                    ])
                    ->action(function (Review $record, array $data): void {
                        Gate::authorize('hide', $record);

                        $record->forceFill([
                            'hidden_at' => now(),
                            'hidden_reason' => trim(strip_tags((string) $data['reason'])),
                        ])->save();

                        Notification::make()->title('Avaliação oculta')->success()->send();
                    }),
                Action::make('restore')
                    ->label('Repor')
                    ->icon('heroicon-o-eye')
                    ->iconButton()
                    ->tooltip('Repor avaliação')
                    ->visible(fn (Review $record): bool => Gate::allows('restore', $record))
                    ->action(function (Review $record): void {
                        Gate::authorize('restore', $record);

                        $record->forceFill(['hidden_at' => null, 'hidden_reason' => null])->save();

                        Notification::make()->title('Avaliação reposta')->success()->send();
                    }),
            ]);
    }

    private static function publicName(?string $name): string
    {
        $name = trim($name ?? '');

        return $name === '' ? 'Leitora' : explode(' ', $name)[0];
    }
}
