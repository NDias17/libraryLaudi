<?php

namespace App\Filament\Resources\Purchases\Actions;

use App\Models\Purchase;
use App\Models\User;
use App\Notifications\Purchases\PurchaseApproved;
use App\Notifications\Purchases\PurchaseRejected;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Alignment;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class PurchaseActions
{
    public static function approve(): Action
    {
        return Action::make('approve')
            ->label('Aprovar')
            ->icon('heroicon-o-check')
            ->color('framboesa')
            ->requiresConfirmation()
            ->modalHeading('Aprovar esta compra?')
            ->modalDescription('A leitora passa a ter acesso vitalício ao livro.')
            ->modalSubmitActionLabel('Aprovar')
            ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-check'))
            ->modalCancelAction(fn (Action $action): Action => $action->label('Cancelar')->color('rubor'))
            ->visible(fn (Purchase $record): bool => $record->status->canBeReviewed())
            ->action(function (Purchase $record): void {
                $reviewer = Auth::user();

                if (! $reviewer instanceof User) {
                    return;
                }

                Gate::authorize('review', $record);

                try {
                    $record->approve($reviewer);
                } catch (DomainException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                }

                DB::afterCommit(fn () => $record->user->notify(new PurchaseApproved($record)));

                Notification::make()
                    ->title('Compra aprovada')
                    ->success()
                    ->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label('Rejeitar')
            ->icon('heroicon-o-x-mark')
            ->color('ameixa')
            ->visible(fn (Purchase $record): bool => $record->status->canBeReviewed())
            ->form([
                Textarea::make('reason')
                    ->label('Motivo da rejeição')
                    ->required()
                    ->rows(3)
                    ->validationMessages([
                        'required' => 'É necessário indicar o motivo da rejeição.',
                    ]),
            ])
            ->modalHeading('Rejeitar esta compra?')
            ->modalDescription('A leitora vê o motivo.')
            ->modalSubmitActionLabel('Rejeitar')
            ->modalSubmitAction(fn (Action $action): Action => $action->icon('heroicon-o-x-mark'))
            ->modalFooterActionsAlignment(Alignment::Center)
            ->modalCancelAction(fn (Action $action): Action => $action->label('Cancelar')->color('rubor'))
            ->action(function (Purchase $record, array $data): void {
                $reviewer = Auth::user();

                if (! $reviewer instanceof User) {
                    return;
                }

                Gate::authorize('review', $record);

                try {
                    $record->reject($reviewer, (string) ($data['reason'] ?? ''));
                } catch (DomainException $exception) {
                    Notification::make()->title($exception->getMessage())->danger()->send();

                    return;
                }

                DB::afterCommit(fn () => $record->user->notify(new PurchaseRejected($record)));

                Notification::make()
                    ->title('Compra rejeitada')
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
            self::approve(),
            self::reject(),
        ];

        if (! $iconOnly) {
            return $actions;
        }

        return array_map(static function (Action $action): Action {
            return $action
                ->iconButton()
                ->tooltip($action->getLabel());
        }, $actions);
    }
}
