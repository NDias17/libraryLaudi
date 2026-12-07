<?php

namespace App\Services\Reading;

use App\Models\Ebook;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Guarda o instante em que uma página foi servida ao leitor.
 *
 * O servidor não consegue provar a visibilidade no ecrã, mas consegue exigir
 * que a página tenha sido pedida e que tenha passado o tempo mínimo desde
 * esse pedido antes de a contar.
 */
final class ReadingSession
{
    private const TTL_SECONDS = 3600;

    public function markVisible(User $user, Ebook $ebook, int $page, ?CarbonImmutable $at = null): void
    {
        Cache::put(
            $this->key($user, $ebook, $page),
            ($at ?? CarbonImmutable::now())->getTimestamp(),
            self::TTL_SECONDS,
        );
    }

    /**
     * Segundos desde que a página foi servida, ou null se não há registo.
     */
    public function visibleFor(User $user, Ebook $ebook, int $page): ?int
    {
        $openedAt = Cache::get($this->key($user, $ebook, $page));

        if (! is_int($openedAt) && ! is_numeric($openedAt)) {
            return null;
        }

        return max(0, CarbonImmutable::now()->getTimestamp() - (int) $openedAt);
    }

    public function forget(User $user, Ebook $ebook, int $page): void
    {
        Cache::forget($this->key($user, $ebook, $page));
    }

    private function key(User $user, Ebook $ebook, int $page): string
    {
        return "reading:opened:{$user->id}:{$ebook->id}:{$page}";
    }
}
