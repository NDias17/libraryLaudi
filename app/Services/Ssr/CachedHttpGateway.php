<?php

declare(strict_types=1);

namespace App\Services\Ssr;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Ssr\HttpGateway;
use Inertia\Ssr\Response;
use Throwable;

/**
 * Cacheia apenas o HTML gerado pelo SSR para páginas públicas de visitantes.
 *
 * A chave inclui o payload completo da página (componente, props, URL,
 * versão dos assets); qualquer alteração de conteúdo produz uma chave nova.
 * Páginas autenticadas e respostas com flash/erros nunca são cacheadas.
 */
final class CachedHttpGateway extends HttpGateway
{
    private const CACHE_PREFIX = 'inertia-ssr:';

    private const CACHE_TTL_SECONDS = 300;

    public function dispatch(array $page, ?Request $request = null): ?Response
    {
        if (! $this->isCacheable($page)) {
            return parent::dispatch($page, $request);
        }

        try {
            $encoded = json_encode($page, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            return parent::dispatch($page, $request);
        }

        $key = self::CACHE_PREFIX.hash('xxh128', $encoded);

        try {
            $cached = Cache::store('file')->get($key);

            if (
                is_array($cached)
                && is_string($cached['head'] ?? null)
                && is_string($cached['body'] ?? null)
            ) {
                return new Response($cached['head'], $cached['body']);
            }
        } catch (Throwable) {
            // Uma falha de cache nunca deve impedir o SSR normal.
        }

        $response = parent::dispatch($page, $request);

        if ($response instanceof Response) {
            try {
                Cache::store('file')->put($key, [
                    'head' => $response->head,
                    'body' => $response->body,
                ], self::CACHE_TTL_SECONDS);
            } catch (Throwable) {
                // Best-effort; ignorar falhas de escrita no cache.
            }
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $page
     */
    private function isCacheable(array $page): bool
    {
        $component = $page['component'] ?? null;

        if (! is_string($component) || ! in_array($component, [
            'Welcome',
            'Catalog/Index',
            'Catalog/Show',
            'Legal/Show',
        ], true)) {
            return false;
        }

        if (app()->bound('request') && request()->user() !== null) {
            return false;
        }

        $props = $page['props'] ?? [];

        if (! is_array($props)) {
            return false;
        }

        if (
            ! empty($props['flash']['success'])
            || ! empty($props['flash']['error'])
            || $this->hasErrors($props['errors'] ?? null)
        ) {
            return false;
        }

        return true;
    }

    private function hasErrors(mixed $errors): bool
    {
        if ($errors === null || $errors === [] || $errors === '') {
            return false;
        }

        if (is_object($errors)) {
            if (method_exists($errors, 'isEmpty')) {
                return ! $errors->isEmpty();
            }

            if ($errors instanceof \Countable) {
                return count($errors) > 0;
            }

            if (method_exists($errors, 'count')) {
                return $errors->count() > 0;
            }

            return count(get_object_vars($errors)) > 0;
        }

        return true;
    }
}
