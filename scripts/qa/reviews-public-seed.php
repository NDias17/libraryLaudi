<?php

declare(strict_types=1);

/**
 * Cenário de QA da #137 — avaliações públicas.
 *
 * Preparação:
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
 *     php artisan migrate --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
 *     APP_URL=http://127.0.0.1:8127 php scripts/qa/reviews-public-seed.php
 */

use App\Enums\EbookStatus;
use App\Enums\UserRole;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\SiteContent;
use App\Models\User;
use App\Support\Qa\QaDatabaseGuard;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../../vendor/autoload.php';

$basePath = dirname(__DIR__, 2);
$appEnv = getenv('APP_ENV')
    ?: QaDatabaseGuard::envFromFile($basePath.'/.env', 'APP_ENV')
    ?: 'production';

try {
    QaDatabaseGuard::assertSafe(
        $basePath,
        getenv('DB_CONNECTION') ?: null,
        getenv('DB_DATABASE') ?: null,
        $appEnv,
    );
} catch (RuntimeException $exception) {
    fwrite(STDERR, "Seed de QA recusado: {$exception->getMessage()}\n");
    exit(2);
}

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const QA_PASSWORD = 'qa-password';

function qaUser(string $name, string $email): User
{
    $user = User::query()->updateOrCreate(
        ['email' => $email],
        [
            'name' => $name,
            'password' => Hash::make(QA_PASSWORD, ['rounds' => 4]),
        ],
    );

    $user->forceFill([
        'role' => UserRole::Leitor,
        'email_verified_at' => now(),
    ])->save();

    return $user;
}

function qaCover(string $slug, string $title, string $background, string $ink): string
{
    $width = 600;
    $height = 900;
    $image = imagecreatetruecolor($width, $height);

    [$r, $g, $b] = sscanf($background, '#%02x%02x%02x');
    $backgroundColour = imagecolorallocate($image, $r, $g, $b);
    imagefilledrectangle($image, 0, 0, $width, $height, $backgroundColour);

    [$r, $g, $b] = sscanf($ink, '#%02x%02x%02x');
    $inkColour = imagecolorallocate($image, $r, $g, $b);
    imagerectangle($image, 48, 48, $width - 48, $height - 48, $inkColour);

    $font = '/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf';
    $lines = explode(' ', $title);
    $y = 300;

    foreach (array_chunk($lines, 2) as $chunk) {
        $line = implode(' ', $chunk);
        $box = imagettfbbox(34, 0, $font, $line);
        $textWidth = abs($box[2] - $box[0]);
        imagettftext($image, 34, 0, (int) (($width - $textWidth) / 2), $y, $inkColour, $font, $line);
        $y += 60;
    }

    imagettftext($image, 16, 0, 70, 780, $inkColour, $font, 'LAUDI MAISON · QA M6');

    $path = "capas/qa-reviews-{$slug}.png";
    $absolute = Storage::disk('public')->path($path);
    @mkdir(dirname($absolute), 0775, true);
    imagepng($image, $absolute);
    imagedestroy($image);

    return $path;
}

/**
 * @param  array{title: string, description: string, price: int, pages: int, days: int, background: string, ink: string}  $data
 */
function qaEbook(string $slug, array $data): Ebook
{
    $ebook = Ebook::query()->updateOrCreate(
        ['slug' => $slug],
        [
            'title' => $data['title'],
            'description' => $data['description'],
            'price_kz' => $data['price'],
            'page_count' => $data['pages'],
            'preview_pages' => 1,
            'cover_path' => qaCover($slug, $data['title'], $data['background'], $data['ink']),
        ],
    );

    $ebook->forceFill([
        'status' => EbookStatus::Publicado,
        'published_at' => now()->subDays($data['days']),
        'first_published_at' => now()->subDays($data['days']),
    ])->save();

    return $ebook;
}

$ana = qaUser('Ana Silva', 'leitor@laudi.test');
$bruno = qaUser('Bruno Costa', 'leitor2@laudi.test');

$books = [
    'qa-rituais-de-beleza' => [
        'title' => 'Rituais de Beleza',
        'description' => 'Um guia editorial de QA sobre luz, pele e gestos diários.',
        'price' => 35000,
        'pages' => 24,
        'days' => 3,
        'background' => '#efe0c6',
        'ink' => '#513b2d',
    ],
    'qa-pele-e-memoria' => [
        'title' => 'Pele e Memória',
        'description' => 'Rituais de QA para cuidar da pele com paciência e atenção.',
        'price' => 28000,
        'pages' => 18,
        'days' => 2,
        'background' => '#d9c2a3',
        'ink' => '#2a1c13',
    ],
    'qa-traco-e-luz' => [
        'title' => 'Traço e Luz',
        'description' => 'Automaquilhagem de QA: o traço mínimo e a luz da manhã.',
        'price' => 32000,
        'pages' => 31,
        'days' => 1,
        'background' => '#b08968',
        'ink' => '#f9f5e9',
    ],
];

$ebooks = [];

foreach ($books as $slug => $data) {
    $ebooks[$slug] = qaEbook($slug, $data);
}

Review::query()
    ->whereIn('ebook_id', array_map(fn (Ebook $ebook): int => $ebook->id, $ebooks))
    ->delete();
Purchase::query()
    ->whereIn('ebook_id', array_map(fn (Ebook $ebook): int => $ebook->id, $ebooks))
    ->delete();

$first = $ebooks['qa-rituais-de-beleza'];
$second = $ebooks['qa-pele-e-memoria'];
$third = $ebooks['qa-traco-e-luz'];

Purchase::factory()
    ->for($ana, 'user')
    ->for($first, 'ebook')
    ->approved()
    ->create();

Review::factory()->for($ana, 'user')->for($first, 'ebook')->create([
    'rating' => 5,
    'comment' => 'Uma leitura serena e muito bonita. Recomendo.',
]);
Review::factory()->for($bruno, 'user')->for($first, 'ebook')->create([
    'rating' => 4,
    'comment' => 'Gostei das ideias e do ritmo do texto.',
]);
Review::factory()->for($bruno, 'user')->for($second, 'ebook')->create([
    'rating' => 5,
    'comment' => 'Abordagem simples, útil e cuidada.',
]);
Review::factory()->for($ana, 'user')->for($third, 'ebook')->hidden('Comentário em revisão.')->create([
    'rating' => 2,
    'comment' => 'Este comentário está oculto.',
]);

SiteContent::put('landing.books.featured_slugs', [
    $second->slug,
    $first->slug,
    $third->slug,
]);

echo json_encode([
    'reader' => $ana->email,
    'featured' => [$second->slug, $first->slug, $third->slug],
    'visible_reviews' => Review::query()->visible()->count(),
    'password' => QA_PASSWORD,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
