<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\ReadingRulesSettings;
use App\Filament\Pages\SiteContentSettings;
use App\Filament\Resources\Ebooks\EbookResource;
use App\Models\User;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

/**
 * Atalhos técnicos. Não inclui Compras, para o developer não abrir dados de
 * leitoras por esta via.
 */
final class DeveloperShortcuts extends Widget
{
    protected static ?int $sort = 2;

    public static function isLazyLoaded(): bool
    {
        return false;
    }

    protected string $view = 'filament.widgets.shortcuts';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isDeveloper();
    }

    /**
     * @return array{title: string, description: string, links: array<int, array{label: string, description: string, url: string, icon: Heroicon}>}
     */
    protected function getViewData(): array
    {
        return [
            'title' => 'Atalhos técnicos',
            'description' => 'Processamento, conteúdo e regras globais.',
            'links' => [
                [
                    'label' => 'Ebooks e PDFs',
                    'description' => 'Processamento, falhas e republicação.',
                    'url' => EbookResource::getUrl('index'),
                    'icon' => Heroicon::OutlinedBookOpen,
                ],
                [
                    'label' => 'Conteúdo do site',
                    'description' => 'Textos e páginas públicas.',
                    'url' => SiteContentSettings::getUrl(),
                    'icon' => Heroicon::OutlinedDocumentText,
                ],
                [
                    'label' => 'Regras de leitura',
                    'description' => 'Limiares e configuração global.',
                    'url' => ReadingRulesSettings::getUrl(),
                    'icon' => Heroicon::OutlinedAdjustmentsHorizontal,
                ],
            ],
        ];
    }
}
