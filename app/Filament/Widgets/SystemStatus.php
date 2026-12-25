<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\DB;

/**
 * Estado técnico do sistema para o developer: fila, falhas, armazenamento e
 * versões. Nenhuma query toca em dados de leitoras.
 */
final class SystemStatus extends Widget
{
    protected static ?int $sort = 0;

    protected int|string|array $columnSpan = 'full';

    public static function isLazyLoaded(): bool
    {
        return false;
    }

    protected string $view = 'filament.widgets.system-status';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isDeveloper();
    }

    /**
     * @return array{cards: array<int, array{label: string, value: string, description: string}>}
     */
    protected function getViewData(): array
    {
        $pending = $this->count('jobs');
        $failed = $this->count('failed_jobs');
        $free = $this->freeDisk();

        return [
            'cards' => [
                [
                    'label' => 'Fila',
                    'value' => $pending === null ? 'Indisponível' : (string) $pending,
                    'description' => $this->queueDescription($pending),
                ],
                [
                    'label' => 'Falhas na fila',
                    'value' => $failed === null ? 'Indisponível' : (string) $failed,
                    'description' => $this->failedDescription($failed),
                ],
                [
                    'label' => 'Armazenamento',
                    'value' => $free === null ? 'Indisponível' : $free.' GB',
                    'description' => $free === null ? 'Não foi possível ler o disco' : 'Livres no disco',
                ],
                [
                    'label' => 'Versões',
                    'value' => 'PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION,
                    'description' => 'Laravel '.app()->version(),
                ],
            ],
        ];
    }

    /**
     * Devolve `null` quando a consulta falha, para o widget distinguir
     * «indisponível» de «zero».
     */
    private function count(string $table): ?int
    {
        try {
            return DB::table($table)->count();
        } catch (\Throwable) {
            return null;
        }
    }

    private function queueDescription(?int $pending): string
    {
        return $pending === null
            ? 'Não foi possível consultar a fila'
            : 'Trabalhos à espera';
    }

    private function failedDescription(?int $failed): string
    {
        return $failed === null
            ? 'Não foi possível consultar as falhas'
            : 'Falhas registadas';
    }

    private function freeDisk(): ?string
    {
        $bytes = @disk_free_space(storage_path());

        if ($bytes === false) {
            return null;
        }

        return number_format($bytes / 1024 / 1024 / 1024, 1, ',', '.');
    }
}
