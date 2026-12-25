<?php

namespace App\Filament\Resources\Ebooks\Actions;

use App\Enums\EbookStatus;
use App\Enums\LegacyPublicationStatus;
use App\Jobs\ProcessEbookPdf;
use App\Models\Ebook;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Alignment;

final class EbookActions
{
    public static function reprocess(): Action
    {
        return Action::make('reprocess')
            ->label('Reprocessar')
            ->icon('heroicon-o-arrow-path')
            ->color('framboesa')
            ->requiresConfirmation()
            ->modalHeading('Reprocessar o PDF?')
            ->modalDescription('As páginas antigas só são substituídas depois de o novo conjunto estar pronto.')
            ->modalSubmitActionLabel('Reprocessar')
            ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-arrow-path'))
            ->modalCancelAction(fn (Action $action): Action => $action->label('Cancelar')->color('rubor'))
            ->visible(fn (Ebook $record): bool => filled($record->original_path)
                && (in_array($record->status, [EbookStatus::Rascunho, EbookStatus::Falhou], true)
                    || ($record->isPublished() && filled($record->processing_error))))
            ->action(function (Ebook $record): void {
                ProcessEbookPdf::dispatch($record);

                Notification::make()
                    ->title('Processamento em fila')
                    ->success()
                    ->send();
            });
    }

    public static function classifyLegacy(): Action
    {
        return Action::make('classify_legacy')
            ->label('Classificar para cupões')
            ->icon('heroicon-o-ticket')
            ->color('warning')
            ->modalHeading('Classificar Ebook legado')
            ->modalDescription('Sem histórico não é possível distinguir um rascunho nunca publicado de um Ebook publicado e depois despublicado antes da M6.')
            ->modalSubmitActionLabel('Classificar')
            ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-ticket'))
            ->modalFooterActionsAlignment(Alignment::Center)
            ->modalCancelAction(fn (Action $action): Action => $action->label('Cancelar')->color('rubor'))
            ->visible(fn (Ebook $record): bool => $record->legacy_publication_status === LegacyPublicationStatus::Unclassified)
            ->form([
                Select::make('legacy_publication_status')
                    ->label('Este Ebook já foi publicado antes da M6?')
                    ->options([
                        LegacyPublicationStatus::PreviouslyPublished->value => 'Já foi publicado antes da M6',
                        LegacyPublicationStatus::NeverPublished->value => 'Nunca foi publicado',
                    ])
                    ->required(),
            ])
            ->action(function (Ebook $record, array $data): void {
                $status = LegacyPublicationStatus::from($data['legacy_publication_status']);

                $record->forceFill([
                    'legacy_publication_status' => $status,
                    'coupons_issued_at' => $status === LegacyPublicationStatus::PreviouslyPublished
                        ? now()
                        : null,
                    'coupon_snapshot' => null,
                ])->save();

                Notification::make()
                    ->title('Ebook classificado')
                    ->body($status === LegacyPublicationStatus::PreviouslyPublished
                        ? 'Não serão emitidos cupões retroactivos.'
                        : 'O Ebook pode emitir cupões na primeira publicação.')
                    ->success()
                    ->send();
            });
    }

    public static function publish(): Action
    {
        return Action::make('publish')
            ->label('Publicar')
            ->icon('heroicon-o-arrow-up-tray')
            ->color('framboesa')
            ->requiresConfirmation()
            ->modalHeading('Publicar este Ebook?')
            ->visible(fn (Ebook $record): bool => ! $record->isPublished())
            ->disabled(fn (Ebook $record): bool => ! $record->canBePublished())
            ->tooltip(fn (Ebook $record): ?string => implode(' ', $record->publicationBlockers()) ?: null)
            ->modalDescription('Passa a aparecer no catálogo.')
            ->modalSubmitActionLabel('Publicar')
            ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-arrow-up-tray'))
            ->modalCancelAction(fn (Action $action): Action => $action->label('Cancelar')->color('rubor'))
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
            ->icon('heroicon-o-eye-slash')
            ->color('ameixa')
            ->requiresConfirmation()
            ->modalHeading('Despublicar este Ebook?')
            ->modalDescription('Deixa de aparecer no catálogo.')
            ->modalSubmitActionLabel('Despublicar')
            ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-eye-slash'))
            ->modalCancelAction(fn (Action $action): Action => $action->label('Cancelar')->color('rubor'))
            ->extraAttributes(['class' => 'laudi-action-soft'], merge: true)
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
    public static function all(bool $iconOnly = false): array
    {
        $actions = [
            self::reprocess(),
            self::classifyLegacy(),
            self::publish(),
            self::unpublish(),
        ];

        if (! $iconOnly) {
            return $actions;
        }

        return array_map(static function (Action $action): Action {
            $action->iconButton();

            if (! $action->hasTooltip()) {
                $action->tooltip($action->getLabel());
            }

            return $action;
        }, $actions);
    }
}
