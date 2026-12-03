<?php

namespace App\Services\Purchases;

use App\Contracts\PurchaseReviewNotifier;
use App\Enums\UserRole;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

final class FilamentPurchaseReviewNotifier implements PurchaseReviewNotifier
{
    public function notify(Purchase $purchase): void
    {
        $reviewers = User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Developer->value])
            ->get();

        if ($reviewers->isEmpty()) {
            return;
        }

        Notification::make()
            ->title('Novo comprovativo para revisão')
            ->body('Compra '.$purchase->reference_code.' aguarda aprovação.')
            ->actions([
                Action::make('review')
                    ->label('Rever compra')
                    ->url(PurchaseResource::getUrl('view', ['record' => $purchase])),
            ])
            ->sendToDatabase($reviewers);
    }
}
