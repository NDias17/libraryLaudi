<?php

namespace App\Console\Commands;

use App\Support\Backups\BackupManager;
use Illuminate\Console\Command;
use Throwable;

final class RestoreBackup extends Command
{
    protected $signature = 'backup:restore {archive : Caminho para o ficheiro .tar.gz.gpg} {target : Diretório novo para o restauro}';

    protected $description = 'Verifica e restaura um backup cifrado para um diretório limpo e isolado.';

    public function handle(BackupManager $backups): int
    {
        try {
            $manifest = $backups->restore((string) $this->argument('archive'), (string) $this->argument('target'));
            $this->info('Restauro íntegro em ambiente isolado.');
            $this->line('Criado em: '.$manifest['created_at']);
            $this->line('Tabelas verificadas: '.count($manifest['database_tables']));
            $this->line('Ficheiros privados verificados: '.count($manifest['private_files']));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Restauro falhou: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
