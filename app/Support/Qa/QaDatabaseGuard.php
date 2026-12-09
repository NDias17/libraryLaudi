<?php

declare(strict_types=1);

namespace App\Support\Qa;

use RuntimeException;

/**
 * Impede que o seed de QA corra contra a base de dados normal da aplicação.
 *
 * A verificação acontece antes de inicializar o Laravel e antes de qualquer
 * escrita. Só aceita SQLite, num ficheiro `qa*.sqlite` dentro de `database/`,
 * com a aplicação em `local` ou `testing`.
 */
final class QaDatabaseGuard
{
    /** @var array<int, string> */
    private const ALLOWED_ENVIRONMENTS = ['local', 'testing'];

    public static function assertSafe(
        string $basePath,
        ?string $connection,
        ?string $database,
        ?string $appEnv,
    ): void {
        $environment = strtolower(trim((string) $appEnv));

        if (! in_array($environment, self::ALLOWED_ENVIRONMENTS, true)) {
            throw new RuntimeException(
                'O seed de QA só corre em APP_ENV local ou testing; recusado em '
                .($environment === '' ? 'ambiente desconhecido' : $environment).'.',
            );
        }

        if ($connection !== 'sqlite') {
            throw new RuntimeException('O seed de QA exige DB_CONNECTION=sqlite.');
        }

        $database = trim((string) $database);

        if ($database === '') {
            throw new RuntimeException(
                'Define DB_DATABASE com uma base SQLite de QA dedicada.',
            );
        }

        $isAbsolute = str_starts_with($database, '/')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $database) === 1;
        $path = $isAbsolute
            ? $database
            : $basePath.DIRECTORY_SEPARATOR.$database;
        $allowedDirectory = realpath($basePath.DIRECTORY_SEPARATOR.'database');
        $directory = realpath(dirname($path));

        if (
            $allowedDirectory === false
            || $directory === false
            || $directory !== $allowedDirectory
        ) {
            throw new RuntimeException(
                'A base de QA tem de estar em database/ do repositório.',
            );
        }

        $basename = strtolower(basename($path));

        if (! str_starts_with($basename, 'qa') || ! str_ends_with($basename, '.sqlite')) {
            throw new RuntimeException(
                'A base de QA tem de se chamar qa*.sqlite (por exemplo database/qa.sqlite).',
            );
        }

        if (is_link($path)) {
            throw new RuntimeException(
                'A base de QA não pode ser uma ligação simbólica.',
            );
        }

        if (! is_file($path)) {
            throw new RuntimeException(
                'A base de QA não existe; corre migrate:fresh primeiro.',
            );
        }

        $resolved = realpath($path);

        if ($resolved === false || dirname($resolved) !== $allowedDirectory) {
            throw new RuntimeException(
                'A base de QA tem de residir directamente em database/.',
            );
        }
    }

    /**
     * Lê uma chave simples do `.env` antes de o Laravel carregar o ficheiro.
     */
    public static function envFromFile(string $path, string $key): ?string
    {
        if (! is_file($path)) {
            return null;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES);

        if ($lines === false) {
            return null;
        }

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
                continue;
            }

            [$name, $value] = explode('=', $line, 2);

            if (trim($name) !== $key) {
                continue;
            }

            return trim(trim($value), "\"'");
        }

        return null;
    }
}
