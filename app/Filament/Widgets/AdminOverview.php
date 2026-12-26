<?php

namespace App\Filament\Widgets;

use App\Enums\EbookStatus;
use App\Enums\PurchaseStatus;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Filament\Resources\Reviews\ReviewResource;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\User;
use Filament\Widgets\Widget;

/**
 * Quatro contadores reais do topo do painel de administração, como nos
 * artboards da ronda 1. Não expõe métricas técnicas nem dados de leitoras.
 */
final class AdminOverview extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function isLazyLoaded(): bool
    {
        return false;
    }

    protected string $view = 'filament.widgets.admin-overview';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    /**
     * @return array{cards: array<int, array{label: string, value: int, tone: string, icon: string, url: string}>}
     */
    protected function getViewData(): array
    {
        return [
            'cards' => [
                [
                    'label' => 'Compras por validar',
                    'value' => Purchase::query()->where('status', PurchaseStatus::EmValidacao)->count(),
                    'tone' => 'peach',
                    'icon' => 'heroicon-o-shopping-bag',
                    'url' => PurchaseResource::getUrl('index'),
                ],
                [
                    'label' => 'Ebooks publicados',
                    'value' => Ebook::query()->where('status', EbookStatus::Publicado)->count(),
                    'tone' => 'rubor',
                    'icon' => 'heroicon-o-book-open',
                    'url' => EbookResource::getUrl('index'),
                ],
                [
                    'label' => 'Com falha',
                    'value' => Ebook::query()->where('status', EbookStatus::Falhou)->count(),
                    'tone' => 'rosa',
                    'icon' => 'heroicon-o-no-symbol',
                    'url' => EbookResource::getUrl('index'),
                ],
                [
                    'label' => 'Avaliações',
                    'value' => Review::query()->count(),
                    'tone' => 'white',
                    'icon' => 'heroicon-o-star',
                    'url' => ReviewResource::getUrl('index'),
                ],
            ],
        ];
    }
}
