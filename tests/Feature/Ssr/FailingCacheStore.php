<?php

namespace Tests\Feature\Ssr;

use Illuminate\Cache\ArrayStore;
use RuntimeException;

final class FailingCacheStore extends ArrayStore
{
    public int $reads = 0;

    public int $writes = 0;

    public function __construct(
        private readonly bool $failReads = false,
        private readonly bool $failWrites = false,
    ) {}

    public function get($key)
    {
        $this->reads++;

        if ($this->failReads) {
            throw new RuntimeException('Falha simulada de leitura do cache.');
        }

        return parent::get($key);
    }

    public function put($key, $value, $seconds)
    {
        $this->writes++;

        if ($this->failWrites) {
            throw new RuntimeException('Falha simulada de escrita do cache.');
        }

        return parent::put($key, $value, $seconds);
    }
}
