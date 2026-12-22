<?php

namespace Database\Seeders;

use App\Enums\MedalType;
use App\Models\Medal;
use Illuminate\Database\Seeder;

class MedalSeeder extends Seeder
{
    /**
     * Catálogo de referência da M5. Os limiares podem ser alterados no painel;
     * `firstOrCreate` garante que uma segunda execução não repõe valores
     * editados nem duplica medalhas.
     */
    public function run(): void
    {
        $medals = [
            [
                'code' => 'streak_5',
                'name' => 'Cinco dias',
                'type' => MedalType::Sequencia,
                'threshold' => 5,
                'icon' => 'flame',
            ],
            [
                'code' => 'streak_10',
                'name' => 'Dez dias',
                'type' => MedalType::Sequencia,
                'threshold' => 10,
                'icon' => 'flame',
            ],
            [
                'code' => 'streak_20',
                'name' => 'Vinte dias',
                'type' => MedalType::Sequencia,
                'threshold' => 20,
                'icon' => 'flame',
            ],
            [
                'code' => 'streak_30',
                'name' => 'Trinta dias',
                'type' => MedalType::Sequencia,
                'threshold' => 30,
                'icon' => 'flame',
            ],
            [
                'code' => 'streak_60',
                'name' => 'Sessenta dias',
                'type' => MedalType::Sequencia,
                'threshold' => 60,
                'icon' => 'flame',
            ],
            [
                'code' => 'streak_100',
                'name' => 'Cem dias',
                'type' => MedalType::Sequencia,
                'threshold' => 100,
                'icon' => 'flame',
            ],
            [
                'code' => 'volume_first_page',
                'name' => 'Primeira página',
                'type' => MedalType::Volume,
                'threshold' => null,
                'icon' => 'page',
            ],
            [
                'code' => 'volume_first_book',
                'name' => 'Primeiro livro',
                'type' => MedalType::Volume,
                'threshold' => null,
                'icon' => 'book',
            ],
            [
                'code' => 'volume_100_pages',
                'name' => '100 páginas',
                'type' => MedalType::Volume,
                'threshold' => 100,
                'icon' => 'award',
            ],
            [
                'code' => 'volume_500_pages',
                'name' => '500 páginas',
                'type' => MedalType::Volume,
                'threshold' => 500,
                'icon' => 'award',
            ],
        ];

        foreach ($medals as $medal) {
            Medal::query()->firstOrCreate(
                ['code' => $medal['code']],
                $medal,
            );
        }
    }
}
