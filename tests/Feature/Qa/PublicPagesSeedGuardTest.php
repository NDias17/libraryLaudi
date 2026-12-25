<?php

declare(strict_types=1);

namespace Tests\Feature\Qa;

use Illuminate\Support\Str;
use PDO;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PublicPagesSeedGuardTest extends TestCase
{
    public function test_an_invalid_state_aborts_before_touching_the_qa_database(): void
    {
        $path = dirname(__DIR__, 3)
            .DIRECTORY_SEPARATOR.'database'
            .DIRECTORY_SEPARATOR.'qa-public-'.Str::lower(Str::random(8)).'.sqlite';

        $pdo = new PDO('sqlite:'.$path);
        $pdo->exec('CREATE TABLE sentinel (value TEXT)');
        $pdo->exec("INSERT INTO sentinel (value) VALUES ('intacto')");
        $pdo = null;

        $before = hash_file('sha256', $path);

        try {
            $process = new Process(
                [PHP_BINARY, 'scripts/qa/public-pages-seed.php', 'estado-invalido'],
                base_path(),
                [
                    'APP_ENV' => 'local',
                    'DB_CONNECTION' => 'sqlite',
                    'DB_DATABASE' => $path,
                    'CACHE_STORE' => 'array',
                ],
            );
            $process->run();

            $this->assertNotSame(0, $process->getExitCode());
            $this->assertStringContainsString(
                'Estado inválido',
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
