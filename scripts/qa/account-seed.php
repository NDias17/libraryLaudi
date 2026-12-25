<?php

declare(strict_types=1);

/**
 * Cenário de QA da #191 (autenticação e área de conta). Dados fictícios.
 *
 * Correr sobre uma base acabada de migrar; ver `docs/qa/conta-redesign/README.md`.
 * Não toca na base normal: o guard exige SQLite em database/qa*.sqlite.
 */

use App\Enums\NoteColor;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\Favorite;
use App\Models\Medal;
use App\Models\Note;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Models\UserMedal;
use App\Support\Qa\QaDatabaseGuard;
use Database\Seeders\MedalSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;

require __DIR__.'/../../vendor/autoload.php';

$basePath = dirname(__DIR__, 2);

try {
    QaDatabaseGuard::assertSafe(
        $basePath,
        getenv('DB_CONNECTION') ?: null,
        getenv('DB_DATABASE') ?: null,
        getenv('APP_ENV') ?: QaDatabaseGuard::envFromFile($basePath.'/.env', 'APP_ENV') ?: 'production',
    );
} catch (RuntimeException $exception) {
    fwrite(STDERR, "Seed de QA recusado: {$exception->getMessage()}\n");
    exit(2);
}

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function qaUser(string $name, string $email, UserRole $role, bool $verified = true): User
{
    $user = User::factory()->create([
        'name' => $name,
        'email' => $email,
        'password' => Hash::make('qa-password', ['rounds' => 4]),
        'email_verified_at' => $verified ? now() : null,
    ]);
    $user->forceFill(['role' => $role])->save();

    return $user;
}

(new MedalSeeder)->run();

$reader = qaUser('Marta QA', 'leitora@qa.test', UserRole::Leitor, false);
qaUser('Vera QA', 'vazia@qa.test', UserRole::Leitor);
qaUser('Ana QA', 'admin@qa.test', UserRole::Admin);
qaUser('Duarte QA', 'developer@qa.test', UserRole::Developer);

$medals = Medal::query()->orderBy('id')->get();
$titles = ['Livro QA A', 'Livro QA com um título comprido para testar a quebra de linha', 'Livro QA C'];

foreach ($titles as $index => $title) {
    $ebook = Ebook::factory()->published()->create([
        'title' => $title,
        'description' => 'Descrição fictícia de QA.',
        'page_count' => 24,
    ]);

    Favorite::factory()->for($reader, 'user')->for($ebook)->create();

    if ($index < 2) {
        ReadingProgress::factory()->for($reader, 'user')->for($ebook)->atPage(9 + $index * 4)->create();
    }

    foreach (array_slice(NoteColor::cases(), 0, $index + 2) as $position => $color) {
        $note = Note::factory()->for($reader, 'user')->for($ebook)->color($color);

        ($position % 2 === 1 ? $note->pageNote() : $note->state(['selected_text' => 'Trecho fictício de QA.']))
            ->create(['page' => $position + 1, 'body' => 'Nota fictícia de QA.']);
    }

    $coupon = Coupon::factory()->for($reader, 'user')->for($ebook)
        ->for(CouponRule::factory()->state(['minimum_medal_id' => $medals[$index]->id]));
    match ($index) {
        0 => $coupon->create(['code' => 'LM-QA191DISPONIVEL']),
        1 => $coupon->reserved()->create(['code' => 'LM-QA191RESERVADO']),
        default => $coupon->expired()->create(['code' => 'LM-QA191EXPIRADO']),
    };
}

UserMedal::factory()->create(['user_id' => $reader->id, 'medal_id' => $medals[0]->id]);

echo "Cenário de QA da #191 criado.\n";
