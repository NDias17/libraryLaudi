<?php

namespace App\Http\Controllers;

use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\SiteContent;
use App\Models\User;
use App\Services\Reading\ReadingProgressPresenter;
use App\Services\Reviews\ReviewPresenter;
use App\Support\PublicSiteData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

final class CatalogController extends Controller
{
    public function __construct(
        private readonly ReadingProgressPresenter $progressPresenter,
        private readonly ReviewPresenter $reviewPresenter,
    ) {}

    /**
     * Apresenta a biblioteca pública com os Ebooks publicados.
     *
     * Só são enviados os campos que o cartão precisa. Os caminhos privados
     * (`original_path`, páginas) e os detalhes de processamento ficam no
     * servidor.
     */
    public function index(Request $request): Response
    {
        $ebooks = Ebook::query()
            ->published()
            ->withMax('pages as pages_max_number', 'number')
            ->orderByDesc('published_at')
            ->orderBy('title')
            ->paginate(12);

        $summaries = $this->reviewPresenter->summariesFor(
            collect($ebooks->items()),
        );

        $ebooks = $ebooks->through(fn (Ebook $ebook): array => [
            'slug' => $ebook->slug,
            'title' => $ebook->title,
            'summary' => $this->summary($ebook->description),
            'cover_url' => $this->coverUrl($ebook),
            'price_kz' => $ebook->price_kz,
            'page_count' => $ebook->effectivePageCount(),
            // A página de detalhe é entregue pela #56; centralizar o URL
            // aqui evita repetir o caminho em cada cartão.
            'url' => url('/biblioteca/'.$ebook->slug),
            'rating' => $summaries[$ebook->id] ?? ['count' => 0, 'average' => null],
        ]);

        $content = SiteContent::values();

        return Inertia::render('Catalog/Index', [
            'site' => PublicSiteData::site($content),
            'content' => $content,
            'navigation' => PublicSiteData::navigation($request->user()),
            'provisional' => PublicSiteData::provisional(),
            'ebooks' => $ebooks,
        ]);
    }

    /**
     * Apresenta a página pública de um Ebook publicado.
     *
     * Um Ebook não publicado responde 404, tal como um slug inexistente.
     * O caminho do original e os detalhes de processamento nunca saem daqui.
     */
    public function show(Request $request, Ebook $ebook): Response
    {
        abort_unless($ebook->isPublished(), 404);

        $user = $request->user();
        $purchase = null;

        if ($user instanceof User) {
            $purchase = Purchase::query()
                ->where('user_id', $user->id)
                ->where('ebook_id', $ebook->id)
                ->latest('id')
                ->first();
        }

        $progress = $this->readingProgress($user, $ebook);
        $pageCount = $ebook->effectivePageCount();
        $content = SiteContent::values();
        $purchaseCta = $this->purchaseCta($purchase, $ebook, $user, $progress);

        $coupon = $user instanceof User && $purchaseCta['state'] === 'buy'
            ? $this->availableCoupon($user, $ebook)
            : null;

        return Inertia::render('Catalog/Show', [
            'site' => PublicSiteData::site($content),
            'content' => $content,
            'navigation' => PublicSiteData::navigation($user),
            'provisional' => PublicSiteData::provisional(),
            'ebook' => [
                'slug' => $ebook->slug,
                'title' => $ebook->title,
                'description' => $ebook->description,
                'cover_url' => $this->coverUrl($ebook),
                'price_kz' => $ebook->price_kz,
                'page_count' => $pageCount,
                'preview_pages' => $ebook->preview_pages,
                'sample_url' => route('leitor.show', [$ebook, 1]),
            ],
            'purchase' => $purchase === null
                ? null
                : [
                    'status' => $purchase->status->value,
                    'status_label' => $purchase->status->label(),
                    'url' => route('purchases.show', $purchase),
                ],
            'purchase_cta' => $purchaseCta,
            'coupon' => $coupon === null
                ? null
                : $this->couponPayload($coupon, $ebook),
            'favorite' => $this->favoriteState($user, $ebook),
            'reading_progress' => $progress === null
                ? null
                : $this->progressPresenter->present($progress, $ebook, $pageCount),
            'library_url' => route('biblioteca.index'),
            'reviews' => $this->reviewPresenter->forBook(
                $ebook,
                $user instanceof User ? $user : null,
                (int) $request->query('reviews_page', 1),
            ),
        ]);
    }

    /**
     * @return array{state: string, label: string, url: string, method: string}
     */
    private function purchaseCta(
        ?Purchase $purchase,
        Ebook $ebook,
        ?User $user,
        ?ReadingProgress $progress,
    ): array {
        if ($purchase?->isApproved()) {
            return [
                'state' => 'approved',
                'label' => $progress === null
                    ? 'Ler Ebook'
                    : ($progress->isCompleted() ? 'Reler' : 'Continuar a ler'),
                'url' => route('leitor.show', $ebook),
                'method' => 'get',
            ];
        }

        if (
            $purchase instanceof Purchase
            && ($purchase->isActive() || $purchase->status === PurchaseStatus::Rejeitada)
        ) {
            return [
                'state' => $purchase->status->value,
                'label' => $purchase->status === PurchaseStatus::Rejeitada
                    ? 'Completar'
                    : 'Ver estado',
                'url' => route('purchases.show', $purchase),
                'method' => 'get',
            ];
        }

        if ($user instanceof User) {
            return [
                'state' => 'buy',
                'label' => 'Comprar',
                'url' => route('purchases.store', $ebook),
                'method' => 'post',
            ];
        }

        return [
            'state' => 'guest',
            'label' => 'Comprar',
            'url' => route('login', [
                'redirect' => route('biblioteca.show', $ebook, false),
            ]),
            'method' => 'get',
        ];
    }

    private function availableCoupon(User $user, Ebook $ebook): ?Coupon
    {
        return Coupon::query()
            ->where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->whereNull('status')
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>', now())
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function couponPayload(Coupon $coupon, Ebook $ebook): array
    {
        $discount = $coupon->discountFor($ebook->price_kz);

        return [
            'id' => $coupon->id,
            'percentage' => $coupon->percentage,
            'discount_kz' => $discount,
            'final_price_kz' => max(0, $ebook->price_kz - $discount),
            'valid_until_label' => $coupon->valid_until
                ?->copy()
                ->timezone('Africa/Luanda')
                ->format('d/m/Y'),
        ];
    }

    private function readingProgress(?User $user, Ebook $ebook): ?ReadingProgress
    {
        if (! $user instanceof User || $user->role !== UserRole::Leitor) {
            return null;
        }

        return ReadingProgress::query()
            ->where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->first();
    }

    /**
     * @return array{is_favorite: bool, store_url: string, remove_url: string}|null
     */
    private function favoriteState(?User $user, Ebook $ebook): ?array
    {
        if (! $user instanceof User || $user->role !== UserRole::Leitor) {
            return null;
        }

        return [
            'is_favorite' => Favorite::query()
                ->where('user_id', $user->id)
                ->where('ebook_id', $ebook->id)
                ->exists(),
            'store_url' => route('favorites.store', $ebook),
            'remove_url' => route('favorites.destroy', $ebook),
        ];
    }

    private function summary(?string $description): ?string
    {
        if ($description === null || trim($description) === '') {
            return null;
        }

        return Str::limit(Str::squish(strip_tags($description)), 160);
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
