<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\RedirectsAfterAuthentication;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class AuthenticatedSessionController extends Controller
{
    use RedirectsAfterAuthentication;

    /**
     * Display the login view.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
            'redirect' => $this->safeRedirect($request->query('redirect')),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): SymfonyResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $redirect = $this->safeRedirect($request->input('redirect'));

        if ($redirect !== null) {
            $path = parse_url($redirect, PHP_URL_PATH) ?: '';

            return str_starts_with($path, '/painel')
                ? Inertia::location($redirect)
                : redirect()->to($redirect);
        }

        $user = $request->user();

        if ($user instanceof User && $user->role->canAccessPanel()) {
            $intended = $request->session()->pull('url.intended');
            $panelUrl = route('filament.admin.pages.dashboard');

            if (is_string($intended) && $intended !== '') {
                $path = parse_url($intended, PHP_URL_PATH) ?: '';

                if ($path !== '/dashboard' && $path !== '') {
                    return str_starts_with($path, '/painel')
                        ? Inertia::location($intended)
                        : redirect()->to($intended);
                }
            }

            return Inertia::location($panelUrl);
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
