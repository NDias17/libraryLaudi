<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ReadingRulesSettings;
use App\Filament\Pages\SiteContentSettings;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * Atalhos para as tarefas reais da administração. Não aponta para recursos que
 * ainda não existem no painel.
 */
final class AdminShortcuts extends Widget
{
    protected static ?int $sort = 4;

    public static function isLazyLoaded(): bool
    {
        return false;
    }

    protected string $view = 'filament.widgets.shortcuts';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    /**
     * @return array{title: string, description: string, links: array<int, array{label: string, description: string, url: string, icon: Heroicon}>}
     */
    protected function getViewData(): array
    {
        return [
            'title' => 'Atalhos',
            'description' => 'O que costumas abrir durante o dia.',
            'links' => [
                [
                    'label' => 'Ebooks',
                    'description' => 'Carregar, publicar e corrigir PDFs.',
                    'url' => EbookResource::getUrl('index'),
                    'icon' => Heroicon::OutlinedBookOpen,
                ],
                [
                    'label' => 'Compras',
                    'description' => 'Validar comprovativos e rever compras.',
                    'url' => PurchaseResource::getUrl('index'),
                    'icon' => Heroicon::OutlinedShoppingBag,
                ],
                [
                    'label' => 'Conteúdo do site',
                    'description' => 'Landing, páginas legais e textos.',
                    'url' => SiteContentSettings::getUrl(),
                    'icon' => Heroicon::OutlinedDocumentText,
                ],
                [
                    'label' => 'Regras de leitura',
                    'description' => 'Páginas por dia, folga e medalhas.',
                    'url' => ReadingRulesSettings::getUrl(),
                    'icon' => Heroicon::OutlinedAdjustmentsHorizontal,
                ],
            ],
        ];
    }
}
