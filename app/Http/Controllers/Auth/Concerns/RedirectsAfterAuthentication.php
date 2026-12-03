<?php

namespace App\Http\Controllers\Auth\Concerns;

trait RedirectsAfterAuthentication
{
    /**
     * Só aceita caminhos internos; evita redireccionamentos abertos.
     */
    protected function safeRedirect(mixed $redirect): ?string
    {
        if (! is_string($redirect) || $redirect === '') {
            return null;
        }

        if (! str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            return null;
        }

        if (str_contains($redirect, '\\') || preg_match('/[\x00-\x1F]/', $redirect) === 1) {
            return null;
        }

        return $redirect;
    }
}
