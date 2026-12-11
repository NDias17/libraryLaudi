<?php

namespace App\Console\Commands;

use App\Support\Backups\BackupManager;
use Illuminate\Console\Command;
use Throwable;

final class CreateBackup extends Command
{
    protected $signature = 'backup:create';

    protected $description = 'Cria backup cifrado da base de dados e do armazenamento privado.';

    public function handle(BackupManager $backups): int
    {
        try {
            $file = $backups->create();
            $this->info('Backup cifrado criado: '.$file);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            report($exception);
            $this->error('Backup falhou: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
