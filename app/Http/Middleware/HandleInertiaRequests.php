<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\SeoData;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * A área autenticada continua a ser renderizada no cliente; só as
     * páginas públicas passam pelo processo SSR.
     *
     * @var array<int, string>
     */
    protected $withoutSsr = [
        'login',
        'register',
        'forgot-password',
        'reset-password/*',
        'verify-email',
        'verify-email/*',
        'confirm-password',
        'dashboard',
        'minha-biblioteca',
        'biblioteca/medalhas',
        'cupoes',
        'profile',
        'profile/*',
        'termos',
        'privacidade',
        'notas',
        'notas/*',
        'cupoes',
        'compras/*',
        'leitor/*',
        'favoritos/*',
        'painel/*',
    ];

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user(),
            ],
            'flash' => [
                'success' => fn (): ?string => $request->session()->get('success'),
                'error' => fn (): ?string => $request->session()->get('error'),
            ],
            'onboarding' => fn (): array => [
                'dismissed' => $request->user() instanceof User
                    ? $request->user()->dismissedOnboarding()
                    : [],
            ],
            'seo' => fn (): array => SeoData::forRequest($request),
        ];
    }
}
