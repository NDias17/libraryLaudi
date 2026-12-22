<?php

namespace Tests\Feature\Backups;

use App\Models\User;
use App\Support\Backups\BackupManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class BackupRestoreTest extends TestCase
{
    private string $work;

    protected function setUp(): void
    {
        parent::setUp();

        $this->work = sys_get_temp_dir().'/laudi-backup-test-'.bin2hex(random_bytes(8));
        mkdir($this->work, 0700, true);
        $this->app->useStoragePath($this->work.'/storage');
        mkdir(storage_path('app/private/proofs'), 0700, true);
        mkdir(storage_path('app/private/ebooks'), 0700, true);
        mkdir($this->work.'/local', 0700, true);
        mkdir($this->work.'/offsite', 0700, true);

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => $this->work.'/server.sqlite',
            'backups.local_path' => $this->work.'/local',
            'backups.offsite_path' => $this->work.'/offsite',
            'backups.passphrase' => 'test-only-long-passphrase',
        ]);
        touch($this->work.'/server.sqlite');
        DB::purge('sqlite');
        $this->artisan('migrate:fresh', ['--force' => true]);
        User::factory()->create([
            'email' => 'qa@example.test',
            'password' => Hash::make('restore-test-password'),
        ]);

        file_put_contents(storage_path('app/private/proofs/receipt.pdf'), 'synthetic proof fixture');
        file_put_contents(storage_path('app/private/ebooks/page-1.jpg'), 'synthetic page fixture');
    }

    protected function tearDown(): void
    {
        DB::purge('sqlite');
        $this->remove($this->work);

        parent::tearDown();
    }

    public function test_it_creates_encrypted_local_and_offsite_copies_and_restores_intact_data(): void
    {
        $manager = app(BackupManager::class);
        $backup = $manager->create();

        $this->assertFileExists($backup);
        $this->assertSame(0600, fileperms($backup) & 0777);
        $offsite = $this->work.'/offsite/'.basename($backup);
        $this->assertFileExists($offsite);
        $this->assertSame(hash_file('sha256', $backup), hash_file('sha256', $offsite));

        $target = $this->work.'/restored';
        $manifest = $manager->restore($backup, $target);

        $this->assertSame(1, $manifest['database_tables']['users']);
        $this->assertSame(2, count($manifest['private_files']));
        $this->assertSame('synthetic proof fixture', file_get_contents($target.'/private/proofs/receipt.pdf'));
        $this->assertSame('synthetic page fixture', file_get_contents($target.'/private/ebooks/page-1.jpg'));

        $restored = new \SQLite3($target.'/database/database.sqlite', SQLITE3_OPEN_READONLY);
        $result = $restored->querySingle('SELECT email, password FROM users', true);
        $this->assertSame('qa@example.test', $result['email']);
        $this->assertTrue(Hash::check('restore-test-password', $result['password']));
        $restored->close();

        config(['database.connections.sqlite.database' => $target.'/database/database.sqlite']);
        DB::purge('sqlite');
        $this->assertTrue(Auth::guard('web')->validate([
            'email' => 'qa@example.test',
            'password' => 'restore-test-password',
        ]));
        DB::purge('sqlite');
    }

    public function test_restore_refuses_to_overwrite_an_existing_directory(): void
    {
        $backup = app(BackupManager::class)->create();
        $target = $this->work.'/existing';
        mkdir($target);

        $this->expectException(\RuntimeException::class);
        app(BackupManager::class)->restore($backup, $target);
    }

    public function test_it_expires_only_its_own_backups_older_than_the_retention_window(): void
    {
        $expiredLocal = $this->work.'/local/librarylaudi-old.tar.gz.gpg';
        $expiredOffsite = $this->work.'/offsite/librarylaudi-old.tar.gz.gpg';
        $unrelated = $this->work.'/local/unrelated.gpg';
        file_put_contents($expiredLocal, 'expired');
        file_put_contents($expiredOffsite, 'expired');
        file_put_contents($unrelated, 'keep');
        $expiredAt = now()->subMonths(6)->subDay()->getTimestamp();
        touch($expiredLocal, $expiredAt);
        touch($expiredOffsite, $expiredAt);
        touch($unrelated, $expiredAt);

        app(BackupManager::class)->create();

        $this->assertFileDoesNotExist($expiredLocal);
        $this->assertFileDoesNotExist($expiredOffsite);
        $this->assertFileExists($unrelated);
    }

    public function test_restore_rejects_parent_relative_archive_paths_before_extraction(): void
    {
        $escapeName = 'laudi-backup-escape-'.bin2hex(random_bytes(8));
        $outside = sys_get_temp_dir().'/'.$escapeName;
        $this->assertFileDoesNotExist($outside);

        $source = $this->work.'/traversal-source';
        mkdir($source);
        file_put_contents($source.'/payload', 'outside write attempt');
        $archive = $this->encryptedTar('traversal', $source, ['payload'], [
            '--absolute-names',
            '--transform=s|payload|./../../'.$escapeName.'|',
        ]);

        try {
            app(BackupManager::class)->restore($archive, $this->work.'/traversal-restore');
            $this->fail('O restauro deveria rejeitar um caminho relativo ao diretório pai.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('caminho de extração inseguro', $exception->getMessage());
            $this->assertFileDoesNotExist($outside);
        }
    }

    public function test_restore_rejects_absolute_archive_paths(): void
    {
        $outside = '/tmp/opencode/'.'laudi-absolute-'.bin2hex(random_bytes(8));
        $this->assertFileDoesNotExist($outside);

        $source = $this->work.'/absolute-source';
        mkdir($source);
        file_put_contents($source.'/payload', 'absolute write attempt');
        $archive = $this->encryptedTar('absolute', $source, ['payload'], [
            '--absolute-names',
            '--transform=s|payload|'.$outside.'|',
        ]);

        try {
            app(BackupManager::class)->restore($archive, $this->work.'/absolute-restore');
            $this->fail('O restauro deveria rejeitar um caminho absoluto.');
        } catch (\RuntimeException) {
            $this->assertFileDoesNotExist($outside);
        }
    }

    public function test_restore_rejects_symlink_followed_by_a_file_outside_the_staging_directory(): void
    {
        $outside = $this->work.'/symlink-target';
        $source = $this->work.'/symlink-source';
        mkdir($outside);
        mkdir($source.'/private', 0700, true);
        file_put_contents($outside.'/escape.txt', 'outside write attempt');
        symlink($outside, $source.'/private/link');
        $archive = $this->encryptedTar('symlink', $source, ['private/link', 'private/link/escape.txt']);
        unlink($outside.'/escape.txt');

        try {
            app(BackupManager::class)->restore($archive, $this->work.'/symlink-restore');
            $this->fail('O restauro deveria rejeitar links simbólicos.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('link ou tipo de ficheiro', $exception->getMessage());
            $this->assertFileDoesNotExist($outside.'/escape.txt');
        }
    }

    public function test_restore_rejects_hardlinks_in_an_archive(): void
    {
        $source = $this->work.'/hardlink-source';
        mkdir($source.'/private', 0700, true);
        file_put_contents($source.'/private/original', 'hardlink fixture');
        link($source.'/private/original', $source.'/private/linked');
        $archive = $this->encryptedTar('hardlink', $source, ['private/original', 'private/linked']);

        try {
            app(BackupManager::class)->restore($archive, $this->work.'/hardlink-restore');
            $this->fail('O restauro deveria rejeitar hardlinks.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('link ou tipo de ficheiro', $exception->getMessage());
            $this->assertDirectoryDoesNotExist($this->work.'/hardlink-restore');
        }
    }

    /** @param list<string> $members
     * @param  list<string>  $options
     */
    private function encryptedTar(string $name, string $source, array $members, array $options = []): string
    {
        $tarPath = $this->work.'/'.$name.'.tar.gz';
        $tar = new Process(array_merge([
            'tar', '--create', '--gzip', '--file', $tarPath, '--directory', $source,
        ], $options, $members));
        $tar->mustRun();

        $encrypted = $tarPath.'.gpg';
        $gpg = new Process([
            config('backups.gpg_binary'), '--batch', '--yes', '--pinentry-mode', 'loopback',
            '--passphrase-fd', '0', '--symmetric', '--cipher-algo', 'AES256',
            '--output', $encrypted, $tarPath,
        ], null, null, config('backups.passphrase')."\n");
        $gpg->mustRun();

        return $encrypted;
    }

    private function remove(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            if ($item->isLink() || ! $item->isDir()) {
                unlink($item->getPathname());
            } else {
                rmdir($item->getPathname());
            }
        }
        rmdir($directory);
    }
}
