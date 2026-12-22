<?php

declare(strict_types=1);

namespace Tests\Feature\Qa;

use App\Support\Qa\QaDatabaseGuard;
use Illuminate\Support\Str;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class LandingSeedGuardTest extends TestCase
{
    public function test_it_accepts_a_dedicated_qa_database(): void
    {
        $filename = 'qa-guard-'.Str::lower(Str::random(8)).'.sqlite';
        $path = self::databasePath($filename);
        touch($path);

        try {
            QaDatabaseGuard::assertSafe(
                base_path(),
                'sqlite',
                'database/'.$filename,
                'local',
            );

            $this->addToAssertionCount(1);
        } finally {
            @unlink($path);
        }
    }

    private static function databasePath(string $file): string
    {
        return dirname(__DIR__, 3).DIRECTORY_SEPARATOR.'database'.DIRECTORY_SEPARATOR.$file;
    }

    public function test_it_refuses_a_symlink_to_a_database_outside_the_repository(): void
    {
        $outside = sys_get_temp_dir().DIRECTORY_SEPARATOR.'qa-outside-'.Str::lower(Str::random(8)).'.sqlite';
        $link = self::databasePath('qa-link-'.Str::lower(Str::random(8)).'.sqlite');

        $pdo = new PDO('sqlite:'.$outside);
        $pdo->exec('CREATE TABLE sentinel (value TEXT)');
        $pdo->exec("INSERT INTO sentinel (value) VALUES ('intacto')");
        $pdo = null;

        try {
            if (! @symlink($outside, $link)) {
                $this->markTestSkipped(
                    'O sistema não permite criar ligações simbólicas.',
                );
            }

            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('ligação simbólica');

            QaDatabaseGuard::assertSafe(base_path(), 'sqlite', $link, 'local');
        } finally {
            @unlink($link);
            @unlink($outside);
        }
    }

    #[DataProvider('unsafeConfigurations')]
    public function test_it_refuses_unsafe_configurations(
        ?string $connection,
        ?string $database,
        ?string $appEnv,
        string $message,
    ): void {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($message);

        QaDatabaseGuard::assertSafe(
            base_path(),
            $connection,
            $database,
            $appEnv,
        );
    }

    /**
     * @return array<string, array{?string, ?string, ?string, string}>
     */
    public static function unsafeConfigurations(): array
    {
        $missing = 'qa-nao-existe-'.Str::lower(Str::random(8)).'.sqlite';

        return [
            'produção' => [
                'sqlite',
                self::databasePath('qa.sqlite'),
                'production',
                'APP_ENV local ou testing',
            ],
            'motor não SQLite' => [
                'mysql',
                self::databasePath('qa.sqlite'),
                'local',
                'DB_CONNECTION=sqlite',
            ],
            'sem base definida' => [
                'sqlite',
                null,
                'local',
                'Define DB_DATABASE',
            ],
            'fora de database' => [
                'sqlite',
                sys_get_temp_dir().DIRECTORY_SEPARATOR.'qa.sqlite',
                'local',
                'tem de estar em database/',
            ],
            'base normal da aplicação' => [
                'sqlite',
                self::databasePath('database.sqlite'),
                'local',
                'qa*.sqlite',
            ],
            'base inexistente' => [
                'sqlite',
                self::databasePath($missing),
                'local',
                'não existe',
            ],
        ];
    }

    public function test_the_seed_aborts_before_touching_an_unsafe_database(): void
    {
        $path = self::databasePath('unsafe-'.Str::lower(Str::random(8)).'.sqlite');

        $pdo = new PDO('sqlite:'.$path);
        $pdo->exec('CREATE TABLE sentinel (value TEXT)');
        $pdo->exec("INSERT INTO sentinel (value) VALUES ('intacto')");
        $pdo = null;

        $before = hash_file('sha256', $path);

        try {
            $process = new Process(
                [PHP_BINARY, 'scripts/qa/landing-seed.php', 'fallback'],
                base_path(),
                [
                    'APP_ENV' => 'local',
                    'DB_CONNECTION' => 'sqlite',
                    'DB_DATABASE' => $path,
                ],
            );
            $process->run();

            $this->assertNotSame(0, $process->getExitCode());
            $this->assertStringContainsString(
                'Seed de QA recusado',
                $process->getErrorOutput(),
            );
            $this->assertSame($before, hash_file('sha256', $path));

            $pdo = new PDO('sqlite:'.$path);
            $this->assertSame(
                'intacto',
                $pdo->query('SELECT value FROM sentinel')->fetchColumn(),
            );
            $pdo = null;
        } finally {
            @unlink($path);
        }
    }
}
