<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class OnboardingController extends Controller
{
    /**
     * Guarda que a pessoa já fechou um bloco de onboarding.
     *
     * Cada chave pertence a um papel: as dicas de leitora não são aceites para
     * staff e o onboarding do painel não é aceite para leitoras.
     */
    public function __invoke(Request $request, string $key): RedirectResponse|JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $keys = User::ONBOARDING_KEYS;

        if (! in_array($key, $keys, true)) {
            abort(404);
        }

        $allowed = match ($key) {
            User::ONBOARDING_READER_DASHBOARD, User::ONBOARDING_READER_TIPS => $user->role === UserRole::Leitor,
            User::ONBOARDING_STAFF_PANEL => $user->role->canAccessPanel(),
        };

        abort_unless($allowed, 403);

        $user->dismissOnboarding($key);

        if ($request->expectsJson()) {
            return response()->json([
                'dismissed_onboarding' => $user->dismissedOnboarding(),
            ]);
        }

        return back();
    }
}
