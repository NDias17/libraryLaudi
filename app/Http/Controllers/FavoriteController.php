<?php

namespace App\Http\Controllers;

use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class FavoriteController extends Controller
{
    /**
     * Adiciona um Ebook aos favoritos do leitor autenticado.
     *
     * A operação é idempotente: repetir o pedido não cria duplicados.
     */
    public function store(Request $request, Ebook $ebook): RedirectResponse
    {
        abort_unless($ebook->isPublished(), 404);

        Gate::authorize('create', Favorite::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        Favorite::query()->firstOrCreate([
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
        ]);

        return back()->with('success', 'Livro adicionado aos favoritos.');
    }

    /**
     * Remove um Ebook dos favoritos do leitor autenticado.
     *
     * Se o favorito já não existir, a resposta continua a ser de sucesso.
     */
    public function destroy(Request $request, Ebook $ebook): RedirectResponse
    {
        Gate::authorize('viewAny', Favorite::class);

        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        $favorite = Favorite::query()
            ->where('user_id', $user->id)
            ->where('ebook_id', $ebook->id)
            ->first();

        if ($favorite instanceof Favorite) {
            Gate::authorize('delete', $favorite);

            $favorite->delete();
        }

        return back()->with('success', 'Livro removido dos favoritos.');
    }
}
