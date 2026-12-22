<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Pages\Dashboard as BaseDashboard;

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
        return match ($this->role()) {
            UserRole::Admin => 'As compras por validar e o que precisa da tua atenção, num só lugar.',
            UserRole::Developer => 'Fila, processamento de PDFs e armazenamento, sem dados de leitoras.',
            default => null,
        };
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
