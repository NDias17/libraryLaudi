<?php

namespace Tests\Feature\Backups;

use App\Models\User;
use App\Support\Backups\BackupManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}
