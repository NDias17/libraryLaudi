<?php

declare(strict_types=1);

/**
 * Cenário de QA da #196 — regressão funcional, acessibilidade e visual pós-redesign.
 *
 * Preparação (na raiz do repositório):
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-pos-redesign.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-pos-redesign.sqlite \
 *     php scripts/qa/pos-redesign-seed.php base
 *
 * Estados aceites: base, empty. Usa apenas dados fictícios de QA
 * e recusa correr fora de um SQLite database/qa*.sqlite.
 */

use App\Enums\EbookStatus;
use App\Enums\NoteColor;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Favorite;
use App\Models\Medal;
use App\Models\Note;
use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\Review;
use App\Models\SiteContent;
use App\Models\User;
use App\Support\Qa\QaDatabaseGuard;
use Database\Seeders\MedalSeeder;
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

if (! in_array($state, ['base', 'empty'], true)) {
    fwrite(STDERR, "Estado inválido: {$state}. Usa base ou empty.\n");
    exit(1);
}

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const QA_PASSWORD = 'qa-password';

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

/**
 * Fonte TTF disponível para as capas de QA, ou null se nenhuma existir
 * (ou se o GD não tiver suporte a FreeType).
 */
function qaCoverFont(): ?string
{
    if (! function_exists('imagettftext') || ! function_exists('imagettfbbox')) {
        return null;
    }

    $candidates = [
        '/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        '/usr/share/fonts/truetype/liberation/LiberationSerif-Bold.ttf',
        '/usr/share/fonts/truetype/liberation2/LiberationSerif-Bold.ttf',
        '/usr/share/fonts/truetype/freefont/FreeSerifBold.ttf',
        '/Library/Fonts/Arial.ttf',
        '/System/Library/Fonts/Supplemental/Arial.ttf',
        '/System/Library/Fonts/Supplemental/Times New Roman.ttf',
        'C:\\Windows\\Fonts\\arial.ttf',
        'C:\\Windows\\Fonts\\times.ttf',
        'C:\\Windows\\Fonts\\georgia.ttf',
    ];

    foreach ($candidates as $font) {
        if (is_file($font)) {
            return $font;
        }
    }

    return null;
}

/** PNG 1×1 válido, usado só se a extensão GD não estiver activa. */
function qaMinimalPng(): string
{
    return base64_decode(
        'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==',
        true,
    ) ?: '';
}

function qaCover(string $slug, string $title, string $background, string $ink): string
{
    $path = "capas/qa-pos-redesign-{$slug}.png";
    $absolute = Storage::disk('public')->path($path);
    @mkdir(dirname($absolute), 0775, true);

    if (! function_exists('imagecreatetruecolor') || ! function_exists('imagepng')) {
        fwrite(STDERR, "Aviso: extensão GD inactiva; a capa {$slug} usa um PNG mínimo de fallback.\n");
        file_put_contents($absolute, qaMinimalPng());

        return $path;
    }

    $width = 600;
    $height = 900;
    $image = imagecreatetruecolor($width, $height);

    [$r, $g, $b] = sscanf($background, '#%02x%02x%02x');
    $backgroundColour = imagecolorallocate($image, $r, $g, $b);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $backgroundColour);

    [$r, $g, $b] = sscanf($ink, '#%02x%02x%02x');
    $inkColour = imagecolorallocate($image, $r, $g, $b);
    imagerectangle($image, 48, 48, $width - 48, $height - 48, $inkColour);

    $font = qaCoverFont();
    $lines = array_map(
        static fn (array $chunk): string => implode(' ', $chunk),
        array_chunk(explode(' ', $title), 2),
    );

    if ($font !== null) {
        $y = 300;

        foreach ($lines as $line) {
            $box = imagettfbbox(34, 0, $font, $line);
            $textWidth = abs($box[2] - $box[0]);
            imagettftext($image, 34, 0, (int) (($width - $textWidth) / 2), $y, $inkColour, $font, $line);
            $y += 60;
        }

        imagettftext($image, 16, 0, 70, 780, $inkColour, $font, 'LAUDI MAISON · QA #196');
    } else {
        // Sem fonte TTF: fonte bitmap interna do GD, para a capa continuar a ser gerada.
        $bitmapFont = 5;
        $y = 300;

        foreach ($lines as $line) {
            $textWidth = imagefontwidth($bitmapFont) * strlen($line);
            imagestring($image, $bitmapFont, (int) (($width - $textWidth) / 2), $y, $line, $inkColour);
            $y += 30;
        }

        imagestring($image, 3, 70, 780, 'LAUDI MAISON - QA #196', $inkColour);
    }

    imagepng($image, $absolute);
    imagedestroy($image);

    return $path;
}

function qaPdf(string $title, int $page): string
{
    $safeTitle = str_replace(['(', ')', '\\'], ['', '', ''], $title);
    $stream = "BT /F1 18 Tf 72 740 Td ({$safeTitle} - Pagina {$page}) Tj ET\n"
        .'BT /F1 12 Tf 72 700 Td (Conteudo ficticio de QA para validacao pos-redesign #196.) Tj ET';
    $len = strlen($stream);

    $objects = [
        "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n",
        "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n",
        "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>\nendobj\n",
        "4 0 obj\n<< /Length {$len} >>\nstream\n{$stream}\nendstream\nendobj\n",
        "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    foreach ($objects as $obj) {
        $offsets[] = strlen($pdf);
        $pdf .= $obj;
    }

    $xref = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";

    foreach ($offsets as $offset) {
        $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT)." 00000 n \n";
    }

    return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
}

(new MedalSeeder)->run();

$admin = qaUser('Admin QA', 'admin@qa.test', UserRole::Admin);
$developer = qaUser('Developer QA', 'developer@qa.test', UserRole::Developer);
$leitor = qaUser('Ana Leitora QA', 'leitor@qa.test', UserRole::Leitor);

SiteContent::flushCache();

if ($state === 'empty') {
    echo json_encode(['state' => 'empty', 'users' => 3, 'ebooks' => 0], JSON_THROW_ON_ERROR)."\n";
    exit(0);
}

$book1 = Ebook::factory()->published()->create([
    'slug' => 'a-luz-antes-do-espelho',
    'title' => 'A Luz Antes do Espelho',
    'description' => 'Um ensaio editorial sobre luz, pele e o gesto diário de se olhar ao espelho.',
    'cover_path' => qaCover('a-luz-antes-do-espelho', 'A Luz Antes do Espelho', '#C2185B', '#FFFFFF'),
    'price_kz' => 35000,
    'page_count' => 8,
    'preview_pages' => 2,
]);
$book1->forceFill([
    'published_at' => now()->subDays(5),
    'first_published_at' => now()->subDays(5),
])->save();

$book2 = Ebook::factory()->published()->create([
    'slug' => 'pele-memoria',
    'title' => 'Pele, Memória',
    'description' => 'Rituais de cuidado diário pensados para pele sensível e clima quente.',
    'cover_path' => qaCover('pele-memoria', 'Pele, Memória', '#FF9A62', '#2E0F33'),
    'price_kz' => 28000,
    'page_count' => 6,
    'preview_pages' => 2,
]);
$book2->forceFill([
    'published_at' => now()->subDays(3),
    'first_published_at' => now()->subDays(3),
])->save();

$book3 = Ebook::factory()->published()->create([
    'slug' => 'traco-e-silencio',
    'title' => 'Traço e Silêncio',
    'description' => 'Automaquilhagem minimalista para o dia a dia.',
    'cover_path' => qaCover('traco-e-silencio', 'Traço e Silêncio', '#2E0F33', '#FFFFFF'),
    'price_kz' => 32000,
    'page_count' => 6,
    'preview_pages' => 1,
]);
$book3->forceFill([
    'published_at' => now()->subDays(1),
    'first_published_at' => now()->subDays(1),
])->save();

Ebook::factory()->create([
    'slug' => 'rascunho-qa-196',
    'title' => 'Rascunho Interno QA',
    'description' => 'Rascunho que nunca deve surgir no catálogo público.',
    'status' => EbookStatus::Rascunho,
    'price_kz' => 19000,
    'page_count' => 4,
    'preview_pages' => 1,
]);

foreach (range(1, 8) as $number) {
    $path = "qa/pos-redesign/book1-pagina-{$number}.pdf";
    Storage::disk(Ebook::CONTENT_DISK)->put($path, qaPdf('A Luz Antes do Espelho', $number));
    EbookPage::query()->create([
        'ebook_id' => $book1->id,
        'number' => $number,
        'width' => 595,
        'height' => 842,
        'rotation' => 0,
        'file_path' => $path,
    ]);
}

$approvedPurchase = Purchase::factory()->for($leitor, 'user')->for($book1, 'ebook')->create([
    'reference_code' => 'QA196-APR-01',
    'original_price_kz' => 35000,
    'final_price_kz' => 35000,
    'status' => PurchaseStatus::Aprovada,
    'reviewed_by' => $admin->id,
    'reviewed_at' => now()->subDay(),
]);

$pendingPurchase = Purchase::factory()->for($leitor, 'user')->for($book2, 'ebook')->create([
    'reference_code' => 'QA196-PEN-02',
    'original_price_kz' => 28000,
    'final_price_kz' => 28000,
    'status' => PurchaseStatus::AguardaComprovativo,
    'expires_at' => now()->addDays(2),
]);

Favorite::query()->create([
    'user_id' => $leitor->id,
    'ebook_id' => $book1->id,
]);

ReadingProgress::query()->create([
    'user_id' => $leitor->id,
    'ebook_id' => $book1->id,
    'last_page' => 3,
    'last_read_at' => now()->subHours(2),
]);

Note::query()->create([
    'user_id' => $leitor->id,
    'ebook_id' => $book1->id,
    'page' => 2,
    'body' => 'Nota de QA para validar listagem e acessibilidade na área de conta.',
    'color' => NoteColor::Sand,
]);

Review::query()->create([
    'user_id' => $leitor->id,
    'ebook_id' => $book1->id,
    'rating' => 5,
    'comment' => 'Leitura clara e bem organizada para o dia a dia.',
    'is_visible' => true,
]);

$medal = Medal::query()->orderBy('order')->firstOrFail();

$rule = CouponRule::query()->create([
    'minimum_medal_id' => $medal->id,
    'percentage' => 15,
    'valid_days' => 30,
    'active' => true,
]);

Coupon::query()->create([
    'user_id' => $leitor->id,
    'coupon_rule_id' => $rule->id,
    'ebook_id' => $book2->id,
    'code' => 'QA196-BEMVINDA',
    'percentage' => 15,
    'valid_from' => now()->subDay(),
    'valid_until' => now()->addDays(15),
]);

echo json_encode([
    'state' => 'base',
    'ebook1_id' => $book1->id,
    'ebook1_slug' => $book1->slug,
    'approved_purchase_id' => $approvedPurchase->id,
    'pending_purchase_id' => $pendingPurchase->id,
], JSON_THROW_ON_ERROR)."\n";
