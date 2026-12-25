<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Filament\Widgets\StaffOnboarding;
use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Widgets\Widget;
use Filament\Widgets\WidgetConfiguration;

/**
 * Ponto de entrada do painel. O conteúdo muda com o papel: a administração vê
 * tarefas editoriais e compras por validar; o developer vê o estado técnico. A
 * seleção de widgets é feita por `canView()` em cada widget.
 */
final class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Painel';

    protected static ?string $navigationLabel = 'Painel';

    public function getHeading(): string
    {
        return match ($this->role()) {
            UserRole::Admin => 'Olá, '.$this->firstName(),
            UserRole::Developer => 'Estado do sistema',
            default => 'Painel',
        };
    }

    public function getSubheading(): ?string
    {
        return null;
    }

    /**
     * O painel segue os artboards da ronda 1; o bloco de primeiros passos
     * mantém-se como widget autónomo, mas não ocupa o topo do dashboard.
     *
     * @return array<class-string<Widget>|WidgetConfiguration>
     */
    public function getWidgets(): array
    {
        return array_values(array_filter(
            parent::getWidgets(),
            static fn (mixed $widget): bool => $widget !== StaffOnboarding::class,
        ));
    }

    /**
     * Duas colunas só quando há largura para tabelas legíveis; abaixo disso,
     * uma coluna evita texto cortado.
     *
     * @return array<string, int>
     */
    public function getColumns(): array
    {
        return ['default' => 1, 'xl' => 2];
    }

    private function role(): ?UserRole
    {
        return $this->user()?->role;
    }

    private function firstName(): string
    {
        $name = trim($this->user()->name ?? '');

        return $name === '' ? 'equipa' : (explode(' ', $name)[0] ?? 'equipa');
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
