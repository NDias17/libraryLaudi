<?php

declare(strict_types=1);

/**
 * Cenário de QA da M7 (#115).
 *
 * Preparação (na raiz do repositório, com um SQLite isolado):
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
 *     php scripts/qa/landing-seed.php fallback
 *
 * O script é fail-closed: recusa produção, outro motor que não SQLite, bases
 * fora de `database/` ou com nome diferente de `qa*.sqlite`. A validação corre
 * antes de inicializar o Laravel e antes de qualquer escrita.
 *
 * Estados aceites:
 *   fallback   — nenhum override de SiteContent; três livros publicados.
 *   configured — overrides de SiteContent, preços validados e ordem dos
 *                destaques diferente da ordem cronológica.
 *   empty      — todos os livros em rascunho para provar o estado vazio.
 *
 * O conteúdo escrito é inequivocamente de QA (títulos, descrições e o hero
 * dizem «QA»), para nunca ser confundido com copy da Laura. As capas são
 * geradas localmente, sem imagens de terceiros.
 */

use App\Enums\EbookStatus;
use App\Enums\UserRole;
use App\Models\Ebook;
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

$state = $argv[1] ?? 'fallback';

if (! in_array($state, ['fallback', 'configured', 'empty'], true)) {
    fwrite(STDERR, "Estado inválido: {$state}. Usa fallback, configured ou empty.\n");
    exit(1);
}

function qaUser(string $name, string $email, UserRole $role): User
{
    $user = User::query()->updateOrCreate(
        ['email' => $email],
        [
            'name' => $name,
            'password' => Hash::make(QA_PASSWORD, ['rounds' => 4]),
        ],
    );

    // `role` e `email_verified_at` não são atribuíveis em massa no modelo.
    $user->forceFill([
        'role' => $role,
        'email_verified_at' => now(),
    ])->save();

    return $user;
}

/**
 * Capa editorial simples, gerada localmente. Sem imagens de terceiros.
 */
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

    imagefilledrectangle($image, 48, 48, $width - 48, $height - 48, $backgroundColour);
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

    imagettftext($image, 16, 0, 70, 780, $inkColour, $font, 'LAUDI MAISON · QA M7');

    $path = "capas/qa-{$slug}.png";
    $absolute = Storage::disk('public')->path($path);
    @mkdir(dirname($absolute), 0775, true);
    imagepng($image, $absolute);
    imagedestroy($image);

    return $path;
}

/**
 * @param  array{title: string, description: string, price: int, pages: int, days: int, background: string, ink: string}  $data
 */
function qaEbook(string $slug, array $data, bool $published): Ebook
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
        'status' => $published ? EbookStatus::Publicado : EbookStatus::Rascunho,
        'published_at' => $published ? now()->subDays($data['days']) : null,
    ])->save();

    return $ebook;
}

qaUser('Admin QA', 'admin@laudi.test', UserRole::Admin);
qaUser('Developer QA', 'developer@laudi.test', UserRole::Developer);
qaUser('QA Leitora', 'leitor@laudi.test', UserRole::Leitor);
qaUser('QA Outra Leitora', 'leitor2@laudi.test', UserRole::Leitor);

$books = [
    'a-luz-antes-do-espelho' => [
        'title' => 'A Luz Antes do Espelho',
        'description' => 'Um ensaio de QA sobre luz, pele e o gesto diário de se olhar ao espelho.',
        'price' => 35000,
        'pages' => 24,
        'days' => 3,
        'background' => '#efe0c6',
        'ink' => '#513b2d',
    ],
    'pele-memoria' => [
        'title' => 'Pele, Memória',
        'description' => 'Rituais de QA para cuidar da pele com paciência e atenção ao que fica.',
        'price' => 28000,
        'pages' => 18,
        'days' => 2,
        'background' => '#d9c2a3',
        'ink' => '#2a1c13',
    ],
    'traco-e-silencio' => [
        'title' => 'Traço e Silêncio',
        'description' => 'Automaquilhagem de QA: o traço mínimo, o silêncio antes de sair de casa.',
        'price' => 32000,
        'pages' => 31,
        'days' => 1,
        'background' => '#b08968',
        'ink' => '#f9f5e9',
    ],
];

foreach ($books as $slug => $data) {
    qaEbook($slug, $data, $state !== 'empty');
}

qaEbook('rascunho-nao-indexar', [
    'title' => 'Rascunho de QA',
    'description' => 'Este livro não está publicado e nunca deve aparecer no site nem no sitemap.',
    'price' => 19000,
    'pages' => 9,
    'days' => 0,
    'background' => '#e7d8c0',
    'ink' => '#513b2d',
], false);

// Cada execução parte do estado de conteúdo pretendido, sem overrides antigos.
SiteContent::query()->delete();
SiteContent::flushCache();

if ($state === 'configured') {
    SiteContent::putMany([
        'landing.hero.title' => 'Conteúdo editorial definido no painel — QA M7',
        'site.catalog_meta_description' => 'Catálogo de QA com descrição definida no painel.',
        'landing.books.prices_validated' => true,
        'landing.books.featured_slugs' => ['pele-memoria', 'a-luz-antes-do-espelho', 'traco-e-silencio'],
    ]);
}

$published = Ebook::query()->published()->orderBy('slug')->pluck('slug')->all();

echo json_encode([
    'state' => $state,
    'published' => $published,
    'password' => QA_PASSWORD,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
