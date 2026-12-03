<?php

namespace App\Services\Purchases;

use App\Exceptions\Purchases\PurchaseException;
use App\Models\PaymentProof;
use App\Models\Purchase;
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
            return DB::transaction(function () use ($purchase, $file, $path, $mimeType): PaymentProof {
                $proof = $purchase->proofs()->create([
                    'file_path' => $path,
                    'mime_type' => $mimeType,
                    'size_bytes' => $file->getSize(),
                ]);

                $purchase->submitProof($proof);

                return $proof;
            });
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }
    }
}
