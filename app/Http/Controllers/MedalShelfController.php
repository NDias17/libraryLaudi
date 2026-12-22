<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserMedal;
use App\Services\Reading\RhythmPresenter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class MedalShelfController extends Controller
{
    public function index(Request $request, RhythmPresenter $rhythm): Response
    {
        Gate::authorize('viewAny', UserMedal::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return Inertia::render('Medals/Index', [
            'rhythm' => $rhythm->present($user),
            'library_url' => route('library.index'),
        ]);
    }
}
