<?php

namespace App\Services\Purchases;

use App\Enums\UserRole;
use App\Exceptions\Purchases\PurchaseException;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class SubmitPaymentProof
{
    /**
     * @var array<string, string>
     */
    private const EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/jpg' => 'jpg',
        'image/png' => 'png',
    ];

    public function handle(Purchase $purchase, UploadedFile $file): PaymentProof
    {
        if (! $purchase->status->canSubmitProof()) {
            throw PurchaseException::notAwaitingProof();
        }

        if (! $file->isValid()) {
            throw PurchaseException::proofUploadFailed();
        }

        $mimeType = $file->getMimeType();
        $allowedMimeTypes = (array) config('purchases.proof_mime_types', []);

        if (! is_string($mimeType) || ! in_array($mimeType, $allowedMimeTypes, true)) {
            throw PurchaseException::proofTypeNotAllowed();
        }

        $maxKb = (int) config('purchases.proof_max_kb');

        if ($maxKb > 0 && $file->getSize() > $maxKb * 1024) {
            throw PurchaseException::proofTooLarge($maxKb);
        }

        $extension = self::EXTENSIONS[$mimeType] ?? null;

        if ($extension === null) {
            throw PurchaseException::proofTypeNotAllowed();
        }

        $path = 'purchases/'.$purchase->id.'/'.Str::uuid().'.'.$extension;
        $disk = Storage::disk(PaymentProof::DISK);

        if (! $disk->put($path, $file->getContent())) {
            throw PurchaseException::proofUploadFailed();
        }

        try {
            $proof = DB::transaction(function () use ($purchase, $file, $path, $mimeType): PaymentProof {
                // Revalidar depois de bloquear a linha: duas submissões
                // simultâneas não podem ambas observar `aguarda_comprovativo`.
                $lockedPurchase = Purchase::query()
                    ->whereKey($purchase->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedPurchase->status->canSubmitProof()) {
                    throw PurchaseException::notAwaitingProof();
                }

                $proof = $lockedPurchase->proofs()->create([
                    'file_path' => $path,
                    'mime_type' => $mimeType,
                    'size_bytes' => $file->getSize(),
                ]);

                $lockedPurchase->submitProof($proof);

                return $proof;
            }, 3);
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        $purchase->refresh();

        // A notificação é acessória: uma falha não pode invalidar uma
        // submissão já gravada nem devolver 500 ao leitor.
        try {
            $this->notifyReviewers($purchase);
        } catch (Throwable $exception) {
            report($exception);
        }

        return $proof;
    }

    /**
     * Avisa admins e developers no painel; emails ficam para a issue #61.
     */
    private function notifyReviewers(Purchase $purchase): void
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
