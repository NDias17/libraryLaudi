<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Configuração global das regras de leitura.
 *
 * As alterações a páginas por dia e folga ficam pendentes até ao dia seguinte
 * em Luanda; segundos por página e a visibilidade da folga aplicam-se logo.
 */
#[Fillable([
    'pages_per_day',
    'seconds_per_page',
    'weekly_grace_enabled',
    'show_grace',
    'pending_pages_per_day',
    'pending_weekly_grace_enabled',
    'pending_apply_from',
])]
class ReadingSetting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pages_per_day' => 'integer',
            'seconds_per_page' => 'integer',
            'weekly_grace_enabled' => 'boolean',
            'show_grace' => 'boolean',
            'pending_pages_per_day' => 'integer',
            'pending_weekly_grace_enabled' => 'boolean',
            'pending_apply_from' => 'date',
        ];
    }

    public static function current(): ?self
    {
        return self::query()->first();
    }
}
