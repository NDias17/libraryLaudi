<?php

namespace App\Services\Purchases;

use App\Contracts\PurchaseReviewNotifier;
use App\Exceptions\Purchases\PurchaseException;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use App\Notifications\Purchases\PurchaseProofSubmitted;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

final class SubmitPaymentProof
{
    public function __construct(private readonly PurchaseReviewNotifier $notifier) {}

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

        // Cada canal é independente: a notificação no painel e o email não
        // podem impedir um ao outro, nem invalidar a submissão gravada.
        try {
            $this->notifier->notify($purchase);
        } catch (Throwable $exception) {
            report($exception);
        }

        try {
            DB::afterCommit(function () use ($purchase): void {
                $roles = (array) config('purchases.review_roles', []);
                $reviewers = User::query()->whereIn('role', $roles)->get();

                Notification::send($reviewers, new PurchaseProofSubmitted($purchase));
            });
        } catch (Throwable $exception) {
            report($exception);
        }

        return $proof;
    }
}
