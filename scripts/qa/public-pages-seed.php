<?php

declare(strict_types=1);

/**
 * Cenário de QA da #190 — páginas públicas.
 *
 * Preparação (na raiz do repositório):
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-public.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-public.sqlite \
 *     php scripts/qa/public-pages-seed.php base
 *
 * Estados aceites: base, configured, empty. Usa apenas dados fictícios de QA
 * e recusa correr fora de um SQLite `database/qa*.sqlite`.
 */

use App\Enums\EbookStatus;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Favorite;
use App\Models\Medal;
use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\Review;
use App\Models\SiteContent;
use App\Models\User;
use App\Support\Qa\QaDatabaseGuard;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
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

$state = $argv[1] ?? 'base';

if (! in_array($state, ['base', 'configured', 'empty'], true)) {
    fwrite(STDERR, "Estado inválido: {$state}. Usa base, configured ou empty.\n");
    exit(1);
}

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const QA_PASSWORD = 'qa-password';

// A base de QA é descartável: limpar apenas as tabelas desta base mantém o
// cenário repetível sem tocar na cache global da aplicação.
DB::table('notifications')->delete();
DB::table('payment_proofs')->delete();
DB::table('reviews')->delete();
DB::table('coupons')->delete();
DB::table('coupon_rules')->delete();
DB::table('purchases')->delete();
DB::table('favorites')->delete();
DB::table('reading_progress')->delete();
DB::table('user_medals')->delete();
DB::table('streaks')->delete();
DB::table('page_reads')->delete();
DB::table('notes')->delete();
DB::table('ebook_pages')->delete();
DB::table('ebooks')->delete();
DB::table('site_contents')->delete();
DB::table('medals')->delete();
DB::table('users')->delete();

function qaUser(string $name, string $email, UserRole $role = UserRole::Leitor): User
{
    $user = User::query()->updateOrCreate(
        ['email' => $email],
        [
            'name' => $name,
            'password' => Hash::make(QA_PASSWORD, ['rounds' => 4]),
        ],
    );

    $user->forceFill([
        'role' => $role,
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
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $backgroundColour);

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

    imagettftext($image, 16, 0, 70, 780, $inkColour, $font, 'LAUDI MAISON · QA #190');

    $path = "capas/qa-public-{$slug}.png";
    $absolute = Storage::disk('public')->path($path);
    @mkdir(dirname($absolute), 0775, true);
    imagepng($image, $absolute);
    imagedestroy($image);

    return $path;
}

/**
 * @param  array{title: string, description: string, price: int, pages: int, preview: int, cover: array{0: string, 1: string}|null, days: int}  $data
 */
function qaBook(string $slug, array $data): Ebook
{
    $cover = $data['cover'] === null
        ? null
        : qaCover($slug, $data['title'], $data['cover'][0], $data['cover'][1]);

    $ebook = Ebook::factory()->published()->create([
        'slug' => $slug,
        'title' => $data['title'],
        'description' => $data['description'],
        'cover_path' => $cover,
        'price_kz' => $data['price'],
        'page_count' => $data['pages'],
        'preview_pages' => $data['preview'],
    ]);

    $ebook->forceFill([
        'published_at' => now()->subDays($data['days']),
        'first_published_at' => now()->subDays($data['days']),
    ])->save();

    return $ebook;
}

$admin = qaUser('Admin QA', 'admin@qa.test', UserRole::Admin);
$developer = qaUser('Developer QA', 'developer@qa.test', UserRole::Developer);
$ana = qaUser('Ana Silva', 'ana@qa.test');
$bruno = qaUser('Bruno Costa', 'bruno@qa.test');
$carla = qaUser('Carla Mendes', 'carla@qa.test');

$books = [
    'a-luz-antes-do-espelho' => qaBook('a-luz-antes-do-espelho', [
        'title' => 'A Luz Antes do Espelho',
        'description' => 'Um ensaio editorial sobre luz, pele e o gesto diário de se olhar ao espelho.',
        'price' => 35000,
        'pages' => 24,
        'preview' => 2,
        'cover' => ['#C2185B', '#FFFFFF'],
        'days' => 3,
    ]),
    'pele-memoria' => qaBook('pele-memoria', [
        'title' => 'Pele, Memória',
        'description' => 'Rituais para cuidar da pele com paciência e atenção ao que fica.',
        'price' => 28000,
        'pages' => 18,
        'preview' => 3,
        'cover' => ['#FF9A62', '#2E0F33'],
        'days' => 2,
    ]),
    'traco-e-silencio' => qaBook('traco-e-silencio', [
        'title' => 'Traço e Silêncio',
        'description' => 'Automaquilhagem: o traço mínimo e o silêncio antes de sair de casa.',
        'price' => 32000,
        'pages' => 31,
        'preview' => 1,
        'cover' => ['#2E0F33', '#FFFFFF'],
        'days' => 1,
    ]),
];

for ($index = 1; $index <= 10; $index++) {
    qaBook('caderno-qa-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT), [
        'title' => 'Caderno de QA '.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
        'description' => 'Edição fictícia de QA para testar a grelha do catálogo e a paginação.',
        'price' => 15000 + ($index * 1000),
        'pages' => 10 + $index,
        'preview' => 1,
        'cover' => null,
        'days' => 4 + $index,
    ]);
}

qaBook('rascunho-nao-indexar', [
    'title' => 'Rascunho de QA',
    'description' => 'Este livro não está publicado e nunca deve aparecer no site nem no sitemap.',
    'price' => 19000,
    'pages' => 9,
    'preview' => 1,
    'cover' => null,
    'days' => 0,
])->forceFill(['status' => EbookStatus::Rascunho])->save();

$book1 = $books['a-luz-antes-do-espelho'];
$book2 = $books['pele-memoria'];
$book3 = $books['traco-e-silencio'];

foreach (range(1, 24) as $number) {
    EbookPage::query()->create([
        'ebook_id' => $book1->id,
        'number' => $number,
        'width' => 595,
        'height' => 842,
        'rotation' => 0,
        'file_path' => "qa/public-pages/pagina-{$number}.pdf",
    ]);
}

Purchase::factory()->for($ana, 'user')->for($book1, 'ebook')->create([
    'status' => PurchaseStatus::Aprovada,
    'reviewed_by' => $admin->id,
    'reviewed_at' => now(),
]);
Purchase::factory()->for($bruno, 'user')->for($book1, 'ebook')->create([
    'status' => PurchaseStatus::Aprovada,
    'reviewed_by' => $admin->id,
    'reviewed_at' => now(),
]);
Purchase::factory()->for($carla, 'user')->for($book1, 'ebook')->create([
    'status' => PurchaseStatus::Aprovada,
    'reviewed_by' => $admin->id,
    'reviewed_at' => now(),
]);
Purchase::factory()->for($bruno, 'user')->for($book2, 'ebook')->create([
    'status' => PurchaseStatus::Aprovada,
    'reviewed_by' => $admin->id,
    'reviewed_at' => now(),
]);

Purchase::factory()->for($ana, 'user')->for($book3, 'ebook')->create([
    'status' => PurchaseStatus::Rejeitada,
    'rejection_reason' => 'Comprovativo ilegível (QA).',
    'reviewed_by' => $admin->id,
    'reviewed_at' => now(),
]);

ReadingProgress::factory()
    ->for($ana, 'user')
    ->for($book1, 'ebook')
    ->atPage(7)
    ->create();

Favorite::factory()->for($ana, 'user')->for($book1, 'ebook')->create();

$couponMedal = Medal::factory()->create();
$couponRule = CouponRule::query()->create([
    'minimum_medal_id' => $couponMedal->id,
    'percentage' => 15,
    'valid_days' => 7,
    'active' => true,
]);

Coupon::factory()
    ->available()
    ->for($couponRule, 'couponRule')
    ->for($ana, 'user')
    ->for($book2, 'ebook')
    ->create([
        'code' => 'LM-QA190CUP15',
        'percentage' => 15,
    ]);

Review::factory()->for($bruno, 'user')->for($book1, 'ebook')->create([
    'rating' => 5,
    'comment' => 'Uma leitura serena e muito bonita. Recomendo.',
]);

Review::factory()->for($carla, 'user')->for($book1, 'ebook')->create([
    'rating' => 4,
    'comment' => 'Gostei das ideias e do ritmo do texto.',
]);

Review::factory()->for($bruno, 'user')->for($book2, 'ebook')->create([
    'rating' => 5,
    'comment' => 'Abordagem simples, útil e cuidada.',
]);

Review::factory()
    ->for($ana, 'user')
    ->for($book3, 'ebook')
    ->hidden('Comentário em revisão.')
    ->create([
        'rating' => 2,
        'comment' => 'Este comentário está oculto.',
    ]);

if ($state === 'configured') {
    SiteContent::putMany([
        'landing.books.prices_validated' => true,
        'landing.contact.whatsapp_number' => '+244 900 111 222',
        'landing.faq.items' => [
            [
                'question' => 'Como recebo o Ebook depois da compra?',
                'answer' => 'Depois da aprovação do comprovativo, o Ebook fica disponível na tua biblioteca.',
            ],
            [
                'question' => 'Posso ler no telemóvel?',
                'answer' => 'Sim. O leitor funciona no browser do telemóvel, sem instalar aplicações.',
            ],
            [
                'question' => 'Que formas de pagamento aceitam?',
                'answer' => 'Multicaixa Express ou transferência, validada pelo concierge.',
            ],
            [
                'question' => 'O acesso ao Ebook expira?',
                'answer' => 'Não. O acesso é vitalício.',
            ],
        ],
    ]);
}

if ($state === 'empty') {
    Ebook::query()->update([
        'status' => EbookStatus::Rascunho->value,
        'published_at' => null,
    ]);
}

// Invalida apenas a chave de SiteContent; não se faz flush global de cache.
SiteContent::flushCache();

$published = Ebook::query()
    ->published()
    ->orderByDesc('published_at')
    ->orderBy('title')
    ->pluck('slug')
    ->all();

echo json_encode([
    'state' => $state,
    'published' => $published,
    'featured' => array_slice($published, 0, 3),
    'accounts' => [
        'admin' => $admin->email,
        'developer' => $developer->email,
        'reader_with_purchase' => $ana->email,
        'reader_reviewer' => $bruno->email,
        'reader_hidden_review' => $ana->email,
    ],
    'password' => QA_PASSWORD,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
