<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\User;
use Filament\Widgets\Widget;

/**
 * Orientação curta para quem entra no painel pela primeira vez. Os passos
 * apontam apenas para páginas reais e respeitam o papel: o developer não vê
 * atalhos nem texto sobre compras.
 */
final class StaffOnboarding extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function isLazyLoaded(): bool
    {
        return false;
    }

    protected string $view = 'filament.widgets.staff-onboarding';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->role->canAccessPanel()
            && ! $user->hasDismissedOnboarding(User::ONBOARDING_STAFF_PANEL);
    }

    public function dismiss(): void
    {
        $user = auth()->user();

        if (! $user instanceof User || ! $user->role->canAccessPanel()) {
            return;
        }

        $user->dismissOnboarding(User::ONBOARDING_STAFF_PANEL);
    }

    /**
     * @return array{
     *     title: string,
     *     description: string,
     *     steps: array<int, array{title: string, description: string, url: string}>,
     *     action: array{label: string, url: string},
     *     dismissed: bool,
     * }
     */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $isAdmin = $user instanceof User && $user->isAdmin();
        $dismissed = $user instanceof User
            && $user->hasDismissedOnboarding(User::ONBOARDING_STAFF_PANEL);

        if ($isAdmin) {
            return [
                'dismissed' => $dismissed,
                'title' => 'Primeiros passos no painel',
                'description' => 'Do upload à validação de compras, sem sair do painel.',
                'steps' => [
                    [
                        'title' => 'Carregar um Ebook',
                        'description' => 'Cria o Ebook e envia o PDF para processamento.',
                        'url' => EbookResource::getUrl('create'),
                    ],
                    [
                        'title' => 'Publicar',
                        'description' => 'Acompanha o processamento e publica quando o PDF estiver pronto.',
                        'url' => EbookResource::getUrl('index'),
                    ],
                    [
                        'title' => 'Validar compras',
                        'description' => 'Confere o comprovativo e aprova ou rejeita a compra.',
                        'url' => PurchaseResource::getUrl('index'),
                    ],
                ],
                'action' => [
                    'label' => 'Abrir Ebooks',
                    'url' => EbookResource::getUrl('index'),
                ],
            ];
        }

        return [
            'dismissed' => $dismissed,
            'title' => 'Primeiros passos técnicos',
            'description' => 'Processamento de PDFs e publicação, sem dados de leitoras.',
            'steps' => [
                [
                    'title' => 'Carregar um PDF',
                    'description' => 'Cria o Ebook e envia o ficheiro para processamento.',
                    'url' => EbookResource::getUrl('create'),
                ],
                [
                    'title' => 'Rever o processamento',
                    'description' => 'Consulta o estado da fila e corrige PDFs com falha.',
                    'url' => EbookResource::getUrl('index'),
                ],
                [
                    'title' => 'Publicar',
                    'description' => 'Publica o Ebook quando o processamento terminar.',
                    'url' => EbookResource::getUrl('index'),
                ],
            ],
            'action' => [
                'label' => 'Abrir Ebooks',
                'url' => EbookResource::getUrl('index'),
            ],
        ];
    }
}
