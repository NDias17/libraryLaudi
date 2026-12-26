<?php

namespace App\Support;

use App\Enums\UserRole;
use App\Models\SiteContent;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Dados comuns às páginas públicas.
 *
 * O conteúdo vem sempre de {@see SiteContent}, que aplica o
 * fallback do código. Nenhuma chave destas páginas expõe dados de leitoras.
 */
final class PublicSiteData
{
    /**
     * @param  array<string, mixed>  $content
     * @return array{name: string, logo_url: string|null, logo_alt: string, meta_title: string, meta_description: string}
     */
    public static function site(array $content): array
    {
        return [
            'name' => (string) ($content['site.name'] ?? 'Laudi Maison'),
            'logo_url' => self::imageUrl($content['site.logo_path'] ?? null),
            'logo_alt' => (string) ($content['site.logo_alt'] ?? 'Laudi Maison'),
            'meta_title' => (string) ($content['site.default_meta_title'] ?? 'Laudi Maison'),
            'meta_description' => (string) ($content['site.default_meta_description'] ?? ''),
        ];
    }

    /**
     * @return array{home: string, library: string, login: string, register: string, account: string, account_label: string}
     */
    public static function navigation(?User $user): array
    {
        $isReader = $user?->role === UserRole::Leitor;

        return [
            'home' => route('home'),
            'library' => route('biblioteca.index'),
            'login' => route('login'),
            'register' => route('register'),
            'account' => $isReader
                ? route('library.index')
                : ($user instanceof User ? route('filament.admin.pages.dashboard') : route('login')),
            'account_label' => $isReader
                ? 'A minha biblioteca'
                : ($user instanceof User ? 'Painel' : 'Entrar'),
            'account_native' => $user instanceof User && $user->role->canAccessPanel(),
        ];
    }

    /**
     * Converte um caminho do disco público num URL utilizável no browser.
     */
    public static function imageUrl(mixed $path): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * A nota de conteúdo provisório só aparece fora de produção.
     */
    public static function provisional(): bool
    {
        return ! app()->environment('production');
    }
}
