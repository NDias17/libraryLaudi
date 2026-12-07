<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Reading\RhythmPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class DashboardController extends Controller
{
    public function __invoke(Request $request, RhythmPresenter $rhythm): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return Inertia::render('Dashboard', [
            'rhythm' => $user->role === UserRole::Leitor
                ? $rhythm->present($user)
                : null,
            'medals_url' => route('library.medals'),
        ]);
    }
}
