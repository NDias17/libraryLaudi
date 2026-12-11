<?php

namespace App\Support\Backups;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Process\Process;
use Throwable;

final class BackupManager
{
    public function create(): string
    {
        $work = null;
        try {
            $this->assertConfigured();

            $localPath = $this->path('local_path');
            $offsitePath = $this->path('offsite_path');
            if ($localPath === null) {
                throw new RuntimeException('Configure BACKUP_LOCAL_PATH antes de criar backups.');
            }
            if ($offsitePath === null) {
                throw new RuntimeException('Configure BACKUP_OFFSITE_PATH antes de criar backups.');
            }
            $this->assertDistinctDestinations($localPath, $offsitePath);

            $filename = 'librarylaudi-'.now()->utc()->format('Ymd-His').'.tar.gz.gpg';
            $work = $this->temporaryDirectory();
            $archive = $work.'/backup.tar.gz';

            $this->writeDatabaseDump($work);
            $this->copyPrivateStorage($work.'/private');
            $this->writeManifest($work);
            $this->run([
                config('backups.tar_binary'), '-czf', $archive, '-C', $work,
                'database', 'private', 'manifest.json',
            ]);

            $localFile = $localPath.'/'.$filename;
            $this->encrypt($archive, $localFile);

            $offsiteFile = $offsitePath.'/'.$filename;
            if (! copy($localFile, $offsiteFile)) {
                throw new RuntimeException('Não foi possível copiar o backup para o destino offsite.');
            }
            chmod($offsiteFile, 0600);
            $this->pruneExpiredBackups($localPath);
            $this->pruneExpiredBackups($offsitePath);

            Log::info('Backup concluído.', [
                'file' => $filename,
                'offsite' => true,
            ]);

            return $localFile;
        } catch (Throwable $exception) {
            $this->alertFailure($exception);
            throw $exception;
        } finally {
            if (is_string($work)) {
                $this->removeDirectory($work);
            }
        }
    }

    /** Restore into a new, empty directory; never into the running application. */
    /** @return array<string, mixed> */
    public function restore(string $encryptedFile, string $targetDirectory): array
    {
        $this->assertConfigured();
        $encryptedFile = realpath($encryptedFile) ?: throw new RuntimeException('Backup não encontrado.');
        $targetDirectory = rtrim($targetDirectory, DIRECTORY_SEPARATOR);

        if ($targetDirectory === '' || file_exists($targetDirectory)) {
            throw new RuntimeException('O destino de restauro tem de ser novo e ainda não existir.');
        }

        $work = $this->temporaryDirectory();
        $archive = $work.'/backup.tar.gz';

        try {
            $this->decrypt($encryptedFile, $archive);
            $this->assertSafeArchive($archive);
            $this->run([
                config('backups.tar_binary'), '--extract', '--gzip', '--file', $archive,
                '--directory', $work, '--no-same-owner', '--no-same-permissions',
            ]);

            $manifestPath = $work.'/manifest.json';
            $manifest = json_decode((string) file_get_contents($manifestPath), true, flags: JSON_THROW_ON_ERROR);
            $this->verifyManifest($work, $manifest);

            if (! mkdir($targetDirectory, 0700, true)) {
                throw new RuntimeException('Não foi possível criar o destino de restauro.');
            }

            if (! rename($work.'/database', $targetDirectory.'/database')) {
                throw new RuntimeException('Não foi possível instalar a cópia da base de dados no destino.');
            }
            if (! rename($work.'/private', $targetDirectory.'/private')) {
                throw new RuntimeException('Não foi possível instalar os ficheiros privados no destino.');
            }

            return $manifest;
        } catch (Throwable $exception) {
            $this->removeDirectory($targetDirectory);
            throw $exception;
        } finally {
            $this->removeDirectory($work);
        }
    }

    private function writeDatabaseDump(string $work): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $databaseDirectory = $work.'/database';
        mkdir($databaseDirectory, 0700, true);

        if ($driver === 'sqlite') {
            $databasePath = $connection->getDatabaseName();
            if ($databasePath === ':memory:' || ! is_file($databasePath)) {
                throw new RuntimeException('O backup SQLite requer uma base persistente em ficheiro.');
            }
            $pdo = $connection->getPdo();
            $pdo->exec('PRAGMA wal_checkpoint(FULL)');
            $quotedPath = $pdo->quote($databaseDirectory.'/database.sqlite');
            $pdo->exec('VACUUM INTO '.$quotedPath);

            return;
        }

        if ($driver !== 'mysql') {
            throw new RuntimeException("Driver de base de dados não suportado para backup: {$driver}.");
        }

        $config = $connection->getConfig();
        $dumpPath = $databaseDirectory.'/database.sql';
        $command = [
            config('backups.mysqldump_binary'), '--single-transaction', '--quick',
            '--routines', '--triggers', '--no-tablespaces',
            '--host='.$config['host'], '--port='.$config['port'],
            '--user='.$config['username'], '--databases', $config['database'],
            '--result-file='.$dumpPath,
        ];
        $this->run($command, $config['password'] === '' ? [] : ['MYSQL_PWD' => $config['password']]);
        chmod($dumpPath, 0600);
    }

    private function copyPrivateStorage(string $destination): void
    {
        $source = storage_path('app/private');
        if (! is_dir($source)) {
            throw new RuntimeException('O armazenamento privado não existe.');
        }

        mkdir($destination, 0700, true);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($iterator as $item) {
            $relative = substr($item->getPathname(), strlen($source) + 1);
            $target = $destination.'/'.$relative;
            if ($item->isLink()) {
                throw new RuntimeException("Link simbólico recusado no storage privado: {$relative}.");
            }
            if ($item->isDir()) {
                mkdir($target, 0700, true);
            } elseif (! copy($item->getPathname(), $target)) {
                throw new RuntimeException("Não foi possível copiar o ficheiro privado: {$relative}.");
            }
        }
    }

    private function writeManifest(string $work): void
    {
        $database = DB::connection();
        $driver = $database->getDriverName();
        $counts = [];
        if ($driver === 'sqlite') {
            $snapshot = new \PDO('sqlite:'.$work.'/database/database.sqlite', options: [\PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]);
            $tables = $snapshot->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
            foreach ($tables->fetchAll() as $row) {
                $table = (string) $row['name'];
                $identifier = '"'.str_replace('"', '""', $table).'"';
                $counts[$table] = (int) $snapshot->query("SELECT COUNT(*) FROM {$identifier}")->fetchColumn();
            }
        } else {
            foreach ($database->select('SHOW TABLES') as $row) {
                $table = (string) array_values((array) $row)[0];
                $identifier = '`'.str_replace('`', '``', $table).'`';
                $counts[$table] = (int) $database->selectOne("SELECT COUNT(*) AS aggregate FROM {$identifier}")->aggregate;
            }
        }

        $files = [];
        foreach ($this->files($work.'/private') as $file) {
            $files[substr($file, strlen($work.'/private') + 1)] = hash_file('sha256', $file);
        }

        $manifest = [
            'format' => 1,
            'created_at' => now()->utc()->toIso8601String(),
            'database_driver' => $driver,
            'database_dump' => [
                'file' => $driver === 'sqlite' ? 'database/database.sqlite' : 'database/database.sql',
                'sha256' => hash_file('sha256', $driver === 'sqlite'
                    ? $work.'/database/database.sqlite'
                    : $work.'/database/database.sql'),
            ],
            'database_tables' => $counts,
            'private_files' => $files,
        ];
        file_put_contents($work.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        chmod($work.'/manifest.json', 0600);
    }

    /** @param array<string, mixed> $manifest */
    private function verifyManifest(string $work, array $manifest): void
    {
        if (($manifest['format'] ?? null) !== 1
            || ! is_array($manifest['private_files'] ?? null)
            || ! is_array($manifest['database_dump'] ?? null)
            || ! is_array($manifest['database_tables'] ?? null)
            || ! in_array($manifest['database_driver'] ?? null, ['sqlite', 'mysql'], true)) {
            throw new RuntimeException('Manifest do backup inválido ou incompatível.');
        }

        $expectedDump = $manifest['database_driver'] === 'sqlite' ? 'database/database.sqlite' : 'database/database.sql';
        if (($manifest['database_dump']['file'] ?? null) !== $expectedDump) {
            throw new RuntimeException('O manifesto aponta para um dump de base inválido.');
        }

        $databaseDump = $work.'/'.$expectedDump;
        if (! is_file($databaseDump)
            || ! hash_equals((string) $manifest['database_dump']['sha256'], (string) hash_file('sha256', $databaseDump))) {
            throw new RuntimeException('Verificação de integridade falhou para a cópia da base de dados.');
        }

        if ($manifest['database_driver'] === 'sqlite') {
            $this->verifySqliteCounts($databaseDump, $manifest['database_tables']);
        }

        foreach ($manifest['private_files'] as $relative => $hash) {
            if (! is_string($relative) || $relative === '' || str_starts_with($relative, '/') || preg_match('~(^|/)\.\.(/|$)~', $relative)) {
                throw new RuntimeException('O manifesto contém um caminho de ficheiro privado inseguro.');
            }
            $file = $work.'/private/'.$relative;
            if (! is_file($file) || ! hash_equals((string) $hash, (string) hash_file('sha256', $file))) {
                throw new RuntimeException("Verificação de integridade falhou para o ficheiro: {$relative}.");
            }
        }
        if (count($manifest['private_files']) !== count($this->files($work.'/private'))) {
            throw new RuntimeException('A lista de ficheiros privados não corresponde ao conteúdo restaurado.');
        }
    }

    /** @param array<string, int> $expectedCounts */
    private function verifySqliteCounts(string $databasePath, array $expectedCounts): void
    {
        $database = new \PDO('sqlite:'.$databasePath, options: [\PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]);
        $result = $database->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        $actualCounts = [];
        foreach ($result->fetchAll() as $row) {
            $table = (string) $row['name'];
            $identifier = '"'.str_replace('"', '""', $table).'"';
            $actualCounts[$table] = (int) $database->query("SELECT COUNT(*) FROM {$identifier}")->fetchColumn();
        }

        ksort($actualCounts);
        ksort($expectedCounts);
        if ($actualCounts !== $expectedCounts) {
            throw new RuntimeException('As contagens das tabelas SQLite restauradas não correspondem ao manifesto.');
        }
    }

    private function assertSafeArchive(string $archive): void
    {
        $tar = config('backups.tar_binary');
        $listing = $this->run([$tar, '--list', '--gzip', '--file', $archive, '--quoting-style=literal'])->getOutput();
        $entries = preg_split('/\R/', rtrim($listing, "\r\n")) ?: [];
        $seen = [];

        foreach ($entries as $entry) {
            $path = $entry;
            while (str_starts_with($path, './')) {
                $path = substr($path, 2);
            }
            $path = rtrim($path, '/');
            $parts = explode('/', $path);
            if ($path === ''
                || str_starts_with($path, '/')
                || str_contains($path, '\\')
                || preg_match('/^[A-Za-z]:/', $path)
                || in_array('..', $parts, true)
                || in_array('.', $parts, true)
                || in_array('', $parts, true)
                || ! in_array($parts[0], ['database', 'private', 'manifest.json'], true)
                || ($parts[0] === 'manifest.json' && count($parts) !== 1)
                || ($parts[0] === 'database' && (count($parts) > 2 || (count($parts) === 2 && ! in_array($parts[1], ['database.sqlite', 'database.sql'], true))))
                || isset($seen[$path])) {
                throw new RuntimeException('O backup contém um caminho de extração inseguro.');
            }
            $seen[$path] = true;
        }

        $verboseListing = $this->run([$tar, '--list', '--verbose', '--gzip', '--file', $archive, '--quoting-style=literal'])->getOutput();
        foreach (preg_split('/\R/', trim($verboseListing)) ?: [] as $entry) {
            if (! in_array($entry[0] ?? '', ['-', 'd'], true)) {
                throw new RuntimeException('O backup contém um link ou tipo de ficheiro não permitido.');
            }
        }
    }

    private function encrypt(string $archive, string $destination): void
    {
        $this->run([
            config('backups.gpg_binary'), '--batch', '--yes', '--pinentry-mode', 'loopback',
            '--passphrase-fd', '0', '--symmetric', '--cipher-algo', 'AES256',
            '--output', $destination, $archive,
        ], input: (string) config('backups.passphrase')."\n");
        chmod($destination, 0600);
    }

    private function decrypt(string $encryptedFile, string $destination): void
    {
        $this->run([
            config('backups.gpg_binary'), '--batch', '--yes', '--pinentry-mode', 'loopback',
            '--passphrase-fd', '0', '--decrypt', '--output', $destination, $encryptedFile,
        ], input: (string) config('backups.passphrase')."\n");
    }

    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $environment
     */
    private function run(array $command, array $environment = [], ?string $input = null): Process
    {
        $process = new Process($command, null, $environment, $input, 600);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'Falha ao executar ferramenta de backup.');
        }

        return $process;
    }

    private function assertConfigured(): void
    {
        if (! is_string(config('backups.passphrase')) || strlen((string) config('backups.passphrase')) < 16) {
            throw new RuntimeException('Configure BACKUP_ENCRYPTION_PASSPHRASE com pelo menos 16 caracteres.');
        }
        if (app()->environment('production') && (! is_string(config('backups.alert_email')) || config('backups.alert_email') === '')) {
            throw new RuntimeException('Configure BACKUP_ALERT_EMAIL em produção para receber alertas de falha.');
        }
    }

    private function path(string $key): ?string
    {
        $path = config('backups.'.$key);
        if (! is_string($path) || trim($path) === '') {
            return null;
        }
        if (! is_dir($path) && ! mkdir($path, 0700, true) && ! is_dir($path)) {
            throw new RuntimeException("Não foi possível criar o diretório de backup: {$path}.");
        }

        return rtrim($path, DIRECTORY_SEPARATOR);
    }

    private function assertDistinctDestinations(string $local, ?string $offsite): void
    {
        if ($offsite === null) {
            return;
        }
        $localReal = realpath($local);
        $offsiteReal = realpath($offsite);
        if ($localReal === $offsiteReal || str_starts_with((string) $offsiteReal, $localReal.DIRECTORY_SEPARATOR) || str_starts_with($localReal, (string) $offsiteReal.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Os destinos local e offsite têm de ser diretórios separados e não sobrepostos.');
        }
    }

    private function pruneExpiredBackups(string $directory): void
    {
        $retentionMonths = max(1, (int) config('backups.retention_months', 6));
        $cutoff = now()->subMonths($retentionMonths)->getTimestamp();
        foreach (glob($directory.'/librarylaudi-*.tar.gz.gpg') ?: [] as $file) {
            $modifiedAt = is_file($file) && ! is_link($file) ? filemtime($file) : false;
            if ($modifiedAt !== false && $modifiedAt < $cutoff && ! unlink($file)) {
                throw new RuntimeException('Não foi possível remover um backup cifrado expirado.');
            }
        }
    }

    private function temporaryDirectory(): string
    {
        $directory = sys_get_temp_dir().'/laudi-backup-'.bin2hex(random_bytes(12));
        if (! mkdir($directory, 0700)) {
            throw new RuntimeException('Não foi possível criar diretório temporário de backup.');
        }

        return $directory;
    }

    /** @return list<string> */
    private function files(string $directory): array
    {
        $files = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $item) {
            if ($item->isFile()) {
                $files[] = $item->getPathname();
            }
        }

        return $files;
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            $item->isDir() && ! $item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }

    private function alertFailure(Throwable $exception): void
    {
        Log::error('Falha no backup.', ['error' => $exception->getMessage()]);
        $recipient = config('backups.alert_email');
        if (! is_string($recipient) || $recipient === '') {
            return;
        }
        try {
            Mail::raw(
                'A tarefa de backup falhou: '.$exception->getMessage(),
                fn ($message) => $message->to($recipient)->subject('[LibraryLaudi] Falha no backup'),
            );
        } catch (Throwable $mailException) {
            Log::error('Também falhou o alerta por email do backup.', ['error' => $mailException->getMessage()]);
        }
    }
}
