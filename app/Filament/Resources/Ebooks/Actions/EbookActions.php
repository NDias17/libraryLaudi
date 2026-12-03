<?php

namespace App\Filament\Resources\Ebooks\Actions;

use App\Enums\EbookStatus;
use App\Jobs\ProcessEbookPdf;
use App\Models\Ebook;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

final class EbookActions
{
    public static function reprocess(): Action
    {
        return Action::make('reprocess')
            ->label('Reprocessar')
            ->icon('heroicon-o-arrow-path')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Reprocessar o PDF?')
            ->modalDescription('As páginas antigas só são substituídas depois de o novo conjunto estar pronto.')
            ->visible(fn (Ebook $record): bool => filled($record->original_path)
                && in_array($record->status, [EbookStatus::Rascunho, EbookStatus::Falhou], true))
            ->action(function (Ebook $record): void {
                ProcessEbookPdf::dispatch($record);

                Notification::make()
                    ->title('Processamento em fila')
                    ->success()
                    ->send();
            });
    }

    public static function publish(): Action
    {
        return Action::make('publish')
            ->label('Publicar')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Publicar este Ebook?')
            ->visible(fn (Ebook $record): bool => ! $record->isPublished())
            ->disabled(fn (Ebook $record): bool => ! $record->canBePublished())
            ->tooltip(fn (Ebook $record): ?string => $record->canBePublished()
                ? null
                : 'É necessário ter páginas processadas e páginas de degustação válidas.')
            ->action(function (Ebook $record): void {
                if (! $record->canBePublished()) {
                    Notification::make()
                        ->title('Não é possível publicar este Ebook')
                        ->danger()
                        ->send();

                    return;
                }

                $record->publish();

                Notification::make()
                    ->title('Ebook publicado')
                    ->success()
                    ->send();
            });
    }

    public static function unpublish(): Action
    {
        return Action::make('unpublish')
            ->label('Despublicar')
            ->icon('heroicon-o-x-circle')
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Despublicar este Ebook?')
            ->visible(fn (Ebook $record): bool => $record->isPublished())
            ->action(function (Ebook $record): void {
                $record->unpublish();

                Notification::make()
                    ->title('Ebook despublicado')
                    ->success()
                    ->send();
            });
    }

    /**
     * @return array<int, Action>
     */
    public static function all(): array
    {
        return [
            self::reprocess(),
            self::publish(),
            self::unpublish(),
        ];
    }
}
