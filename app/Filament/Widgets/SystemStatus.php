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
            Stat::make('Fila', (string) $pending)
                ->description($pending === 0 ? 'Sem trabalhos à espera' : 'Trabalhos à espera')
                ->descriptionIcon('heroicon-m-queue-list')
                ->color($pending === 0 ? 'success' : 'warning'),
            Stat::make('Falhas na fila', (string) $failed)
                ->description($failed === 0 ? 'Nenhuma falha registada' : 'Trabalhos por rever')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color($failed === 0 ? 'success' : 'danger'),
            Stat::make('Armazenamento', $free === null ? 'Indisponível' : $free.' GB livres')
                ->description('Disco do storage')
                ->descriptionIcon('heroicon-m-server-stack')
                ->color('gray'),
            Stat::make('Versões', 'PHP '.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION)
                ->description('Laravel '.app()->version())
                ->descriptionIcon('heroicon-m-cpu-chip')
                ->color('gray'),
        ];
    }

    private function count(string $table): int
    {
        try {
            return DB::table($table)->count();
        } catch (\Throwable) {
            return 0;
        }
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
