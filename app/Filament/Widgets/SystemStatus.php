<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

/**
 * Estado técnico do sistema para o developer: fila, falhas, armazenamento e
 * versões. Nenhuma query toca em dados de leitoras.
 */
final class SystemStatus extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function isLazyLoaded(): bool
    {
        return false;
    }

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isDeveloper();
    }

    protected function getStats(): array
    {
        $pending = $this->count('jobs');
        $failed = $this->count('failed_jobs');
        $free = $this->freeDisk();

        return [
            Stat::make('Fila', $pending === null ? 'Indisponível' : (string) $pending)
                ->description($this->queueDescription($pending))
                ->descriptionIcon($pending === null ? 'heroicon-m-exclamation-triangle' : 'heroicon-m-queue-list')
                ->color($this->queueColor($pending)),
            Stat::make('Falhas na fila', $failed === null ? 'Indisponível' : (string) $failed)
                ->description($this->failedDescription($failed))
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($this->failedColor($failed)),
            Stat::make('Armazenamento', $free === null ? 'Indisponível' : $free.' GB livres')
                ->description($free === null ? 'Não foi possível ler o disco' : 'Disco do storage')
                ->descriptionIcon('heroicon-m-server-stack')
                ->color('gray'),
            Stat::make('Versões', 'PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION)
                ->description('Laravel '.app()->version())
                ->descriptionIcon('heroicon-m-cpu-chip')
                ->color('gray'),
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
        return match (true) {
            $pending === null => 'Não foi possível consultar a fila',
            $pending === 0 => 'Sem trabalhos à espera',
            default => 'Trabalhos à espera',
        };
    }

    private function queueColor(?int $pending): string
    {
        return match (true) {
            $pending === null => 'gray',
            $pending === 0 => 'success',
            default => 'warning',
        };
    }

    private function failedDescription(?int $failed): string
    {
        return match (true) {
            $failed === null => 'Não foi possível consultar as falhas',
            $failed === 0 => 'Nenhuma falha registada',
            default => 'Trabalhos por rever',
        };
    }

    private function failedColor(?int $failed): string
    {
        return match (true) {
            $failed === null => 'gray',
            $failed === 0 => 'success',
            default => 'danger',
        };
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
