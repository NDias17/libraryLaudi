<?php

namespace App\Http\Controllers\Purchases;

use App\Enums\PurchaseStatus;
use App\Exceptions\Purchases\PurchaseException;
use App\Http\Controllers\Controller;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\SiteContent;
use App\Models\User;
use App\Services\Purchases\CreatePurchase;
use App\Services\Purchases\SubmitPaymentProof;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class PurchaseController extends Controller
{
    public function store(
        Request $request,
        Ebook $ebook,
        CreatePurchase $createPurchase,
    ): RedirectResponse {
        abort_unless($ebook->isPublished(), 404);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $validated = $request->validate([
            'coupon_id' => ['nullable', 'integer'],
        ]);

        try {
            $purchase = $createPurchase->handle(
                $user,
                $ebook,
                isset($validated['coupon_id']) ? (int) $validated['coupon_id'] : null,
            );
        } catch (PurchaseException $exception) {
            return $this->redirectAfterPurchaseConflict($user, $ebook, $exception);
        }

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Compra criada. Submete o comprovativo para validação.');
    }

    public function show(Purchase $purchase): Response
    {
        Gate::authorize('view', $purchase);

        $purchase->load(['ebook', 'proofs', 'coupon']);
        $ebook = $purchase->ebook;

        abort_unless($ebook instanceof Ebook, 404);

        $proof = $purchase->proofs->first();

        return Inertia::render('Purchases/Show', [
            'purchase' => [
                'reference_code' => $purchase->reference_code,
                'status' => $purchase->status->value,
                'status_label' => $purchase->status->label(),
                'rejection_reason' => $purchase->rejection_reason,
                'original_price_kz' => $purchase->original_price_kz,
                'discount_kz' => $purchase->discount_kz,
                'final_price_kz' => $purchase->final_price_kz,
                'coupon' => $purchase->coupon === null
                    ? null
                    : [
                        'percentage' => $purchase->coupon->percentage,
                        'code' => $purchase->coupon->code,
                    ],
                'created_at' => $purchase->created_at?->toIso8601String(),
                'expires_at' => $purchase->expires_at?->toIso8601String(),
                'can_submit_proof' => $purchase->status->canSubmitProof(),
                'is_approved' => $purchase->isApproved(),
            ],
            'ebook' => [
                'slug' => $ebook->slug,
                'title' => $ebook->title,
                'cover_url' => $this->coverUrl($ebook),
                'page_count' => $ebook->page_count,
                'preview_pages' => $ebook->preview_pages,
            ],
            'proof' => $proof === null
                ? null
                : [
                    'url' => route('purchases.proof', [$purchase, $proof]),
                    'created_at' => $proof->created_at?->toIso8601String(),
                ],
            'payment' => $this->paymentConfig(),
            'prices_validated' => (bool) SiteContent::get(
                'landing.books.prices_validated',
                false,
            ),
            'price_note' => (string) SiteContent::get(
                'landing.books.price_note',
                'Preço a confirmar',
            ),
            'proof_max_kb' => (int) config('purchases.proof_max_kb'),
            'store_proof_url' => route('purchases.proofs.store', $purchase),
            'cancel_url' => $purchase->status->canBeCancelled()
                ? route('purchases.cancel', $purchase)
                : null,
            'book_url' => route('biblioteca.show', $ebook),
            'library_url' => route('biblioteca.index'),
            'reader_url' => $purchase->isApproved()
                ? route('leitor.show', [$ebook, 1])
                : null,
        ]);
    }

    public function storeProof(
        Request $request,
        Purchase $purchase,
        SubmitPaymentProof $submitPaymentProof,
    ): RedirectResponse {
        Gate::authorize('submitProof', $purchase);

        $maxKb = (int) config('purchases.proof_max_kb');

        $request->validate([
            'proof' => [
                'required',
                'file',
                'max:'.$maxKb,
                'mimetypes:application/pdf,image/jpeg,image/png',
            ],
        ], [
            'proof.required' => 'Selecciona o comprovativo.',
            'proof.file' => 'O comprovativo tem de ser um ficheiro.',
            'proof.max' => 'O comprovativo não pode ter mais de '.$maxKb.' KB.',
            'proof.mimetypes' => 'O comprovativo tem de ser PDF, JPG ou PNG.',
        ], [
            'proof' => 'comprovativo',
        ]);

        $file = $request->file('proof');

        if (! $file instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'proof' => 'Selecciona o comprovativo.',
            ]);
        }

        try {
            $submitPaymentProof->handle($purchase, $file);
        } catch (PurchaseException $exception) {
            throw ValidationException::withMessages([
                'proof' => $exception->getMessage(),
            ]);
        }

        return redirect()
            ->route('purchases.show', $purchase)
            ->with('success', 'Comprovativo submetido. A compra está em validação.');
    }

    public function cancel(Purchase $purchase): RedirectResponse
    {
        Gate::authorize('cancel', $purchase);

        $ebook = $purchase->ebook;

        try {
            $purchase->cancel();
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('biblioteca.show', $ebook)
            ->with('success', 'Compra cancelada. Podes iniciar uma nova compra sem o cupão.');
    }

    private function redirectAfterPurchaseConflict(
        User $user,
        Ebook $ebook,
        PurchaseException $exception,
    ): RedirectResponse {
        $existing = Purchase::query()
            ->where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->latest('id')
            ->first();

        if ($existing?->isApproved()) {
            return redirect()->route('leitor.show', [$ebook, 1]);
        }

        if (
            $existing instanceof Purchase
            && ($existing->isActive() || $existing->status === PurchaseStatus::Rejeitada)
        ) {
            return redirect()->route('purchases.show', $existing);
        }

        return back()->with('error', $exception->getMessage());
    }

    /**
     * @return array<string, mixed>
     */
    private function paymentConfig(): array
    {
        $payment = config('purchases.payment', []);

        if (! is_array($payment)) {
            $payment = [];
        }

        $whatsapp = preg_replace('/\D+/', '', (string) ($payment['whatsapp'] ?? ''))
            ?? '';

        $payment['whatsapp_url'] = $whatsapp !== ''
            ? 'https://wa.me/'.$whatsapp
            : null;

        return $payment;
    }

    private function coverUrl(Ebook $ebook): ?string
    {
        $path = $ebook->cover_path;

        if ($path === null || trim($path) === '') {
            return null;
        }

        return Storage::disk(Ebook::COVER_DISK)->url($path);
    }
}
