<?php

namespace App\Http\Controllers\Purchases;

use App\Http\Controllers\Controller;
use App\Models\PaymentProof;
use App\Models\Purchase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PaymentProofController extends Controller
{
    public function show(Purchase $purchase, PaymentProof $proof): StreamedResponse
    {
        abort_unless($proof->purchase_id === $purchase->id, 404);

        Gate::authorize('view', $proof);

        $disk = Storage::disk(PaymentProof::DISK);

        abort_unless($disk->exists($proof->file_path), 404);

        $response = $disk->response($proof->file_path);
        $response->headers->set('Content-Type', $proof->mime_type);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        return $response;
    }
}
