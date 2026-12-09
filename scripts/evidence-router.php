<?php

declare(strict_types=1);

/**
 * Servidor de evidência para medir a landing com o build de produção.
 *
 * Uso:
 *   php -S 127.0.0.1:8000 -t public scripts/evidence-router.php
 *
 * O servidor embutido do PHP não comprime nem aplica cache aos assets. Este
 * router reproduz o comportamento mínimo de um servidor de produção:
 * - gzip para JS, CSS, JSON, SVG, fontes e HTML;
 * - `Cache-Control: immutable` para os assets com hash em `public/build/`;
 * - encaminha os pedidos dinâmicos para `public/index.php`.
 *
 * Não é para usar em produção: existe apenas para tornar as medições de
 * `docs/m7-performance.md` reproduzíveis.
 */
$publicDir = dirname(__DIR__).'/public';
$publicPrefix = realpath($publicDir).DIRECTORY_SEPARATOR;
$storageDir = dirname(__DIR__).'/storage/app/public';
$storagePrefix = realpath($storageDir).DIRECTORY_SEPARATOR;
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$requested = realpath($publicDir.$path);

// `public/storage` é uma ligação simbólica para `storage/app/public`; o
// `realpath` resolve-a para fora de `public/`, por isso o prefixo é aceite
// explicitamente em vez de cair para o Laravel e devolver HTML no lugar da
// imagem.
if (
    $requested === false
    && str_starts_with($path, '/storage/')
) {
    $requested = realpath($storageDir.substr($path, strlen('/storage')));
}

$acceptsGzip = static function (): bool {
    return str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip');
};

$mimeTypes = [
    'css' => 'text/css; charset=UTF-8',
    'js' => 'application/javascript; charset=UTF-8',
    'mjs' => 'application/javascript; charset=UTF-8',
    'json' => 'application/json; charset=UTF-8',
    'map' => 'application/json; charset=UTF-8',
    'svg' => 'image/svg+xml',
    'woff' => 'font/woff',
    'woff2' => 'font/woff2',
    'ttf' => 'font/ttf',
    'otf' => 'font/otf',
    'html' => 'text/html; charset=UTF-8',
    'txt' => 'text/plain; charset=UTF-8',
    'xml' => 'application/xml; charset=UTF-8',
    'ico' => 'image/x-icon',
    'png' => 'image/png',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'webp' => 'image/webp',
    'avif' => 'image/avif',
    'gif' => 'image/gif',
    'pdf' => 'application/pdf',
];

$compressibleTypes = [
    'text/css',
    'application/javascript',
    'application/json',
    'image/svg+xml',
    'text/html',
    'text/plain',
    'application/xml',
    'font/woff',
    'font/woff2',
];

$baseType = static function (string $contentType): string {
    return strtolower(trim(strtok($contentType, ';') ?: $contentType));
};

if (
    $requested !== false
    && (str_starts_with($requested, $publicPrefix)
        || str_starts_with($requested, $storagePrefix))
    && is_file($requested)
) {
    $extension = strtolower(pathinfo($requested, PATHINFO_EXTENSION));

    // Nunca servir código PHP como ficheiro estático.
    if ($extension === 'php') {
        $requested = false;
    } else {
        $contentType = $mimeTypes[$extension]
            ?? (mime_content_type($requested) ?: 'application/octet-stream');
        $body = file_get_contents($requested);

        if ($body === false) {
            http_response_code(404);

            return true;
        }

        header('Content-Type: '.$contentType);
        header(
            'Cache-Control: '.(str_contains($path, '/build/')
                ? 'public, max-age=31536000, immutable'
                : (str_starts_with($path, '/storage/')
                    ? 'public, max-age=3600'
                    : 'no-cache')),
        );

        if (in_array($baseType($contentType), $compressibleTypes, true)) {
            header('Vary: Accept-Encoding');
        }

        if ($acceptsGzip() && in_array($baseType($contentType), $compressibleTypes, true)) {
            $compressed = gzencode($body, 6);

            if ($compressed !== false) {
                header('Content-Encoding: gzip');
                $body = $compressed;
            }
        }

        header('Content-Length: '.strlen($body));
        echo $body;

        return true;
    }
}

// Pedido dinâmico: comprime a resposta final quando o cliente aceita gzip.
ob_start(static function (string $buffer) use ($acceptsGzip, $baseType): string {
    if ($buffer === '' || ! $acceptsGzip()) {
        return $buffer;
    }

    $contentType = '';
    $alreadyEncoded = false;

    foreach (headers_list() as $header) {
        if (stripos($header, 'Content-Type:') === 0) {
            $contentType = trim(substr($header, strlen('Content-Type:')));
        }

        if (stripos($header, 'Content-Encoding:') === 0) {
            $alreadyEncoded = true;
        }
    }

    if ($alreadyEncoded || ! in_array($baseType($contentType), ['text/html', 'application/json', 'text/plain', 'application/xml'], true)) {
        return $buffer;
    }

    $compressed = gzencode($buffer, 6);

    if ($compressed === false) {
        return $buffer;
    }

    header_remove('Content-Length');
    header('Content-Encoding: gzip');
    header('Vary: Accept-Encoding');

    return $compressed;
});

require $publicDir.'/index.php';
