<?php

declare(strict_types=1);

/**
 * Cenário de QA da M6 — cupões (#138).
 *
 * Preparação:
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
 *     php artisan migrate --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa.sqlite \
 *     php scripts/qa/coupons-seed.php
 *
 * O seed é fail-closed e só escreve numa SQLite de QA em database/qa*.sqlite.
 */

use App\Enums\CouponStatus;
use App\Enums\EbookStatus;
use App\Enums\LegacyPublicationStatus;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\Medal;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserMedal;
use App\Notifications\Coupons\CouponIssued;
use App\Support\Qa\QaDatabaseGuard;
use Database\Seeders\MedalSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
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

function qaUser(string $name, string $email, UserRole $role): User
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
 * Capa local simples, sem imagens de terceiros.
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

    $path = "capas/qa-cupao-{$slug}.png";
    $absolute = Storage::disk('public')->path($path);
    @mkdir(dirname($absolute), 0775, true);
    imagepng($image, $absolute);
    imagedestroy($image);

    return $path;
}

/**
 * @param  array{title: string, description: string, price: int, pages: int, background: string, ink: string}  $data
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
        'published_at' => now()->subDays(2),
        'first_published_at' => now()->subDays(2),
    ])->save();

    return $ebook;
}

function qaPurchase(User $user, Ebook $ebook, PurchaseStatus $status, string $reference): Purchase
{
    $purchase = Purchase::query()->updateOrCreate(
        ['reference_code' => $reference],
        [
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
            'original_price_kz' => $ebook->price_kz,
            'discount_kz' => 0,
            'final_price_kz' => $ebook->price_kz,
        ],
    );

    $purchase->forceFill([
        'status' => $status,
        'rejection_reason' => null,
        'reviewed_by' => null,
        'reviewed_at' => $status === PurchaseStatus::Aprovada ? now()->subDay() : null,
    ])->save();

    return $purchase;
}

function qaCoupon(User $user, Ebook $ebook, CouponRule $rule, string $code, ?CouponStatus $status, Carbon $from, Carbon $until): Coupon
{
    $coupon = Coupon::query()->updateOrCreate(
        ['user_id' => $user->id, 'ebook_id' => $ebook->id],
        [
            'coupon_rule_id' => $rule->id,
            'code' => $code,
            'percentage' => $rule->percentage,
            'valid_from' => $from,
            'valid_until' => $until,
        ],
    );

    $coupon->forceFill([
        'status' => $status,
        'reserved_at' => $status === CouponStatus::Reservado ? now()->subHour() : null,
        'used_at' => $status === CouponStatus::Usado ? now()->subDay() : null,
        'purchase_id' => null,
    ])->save();

    return $coupon;
}

$admin = qaUser('Admin QA', 'admin@laudi.test', UserRole::Admin);
qaUser('Developer QA', 'developer@laudi.test', UserRole::Developer);
$reader = qaUser('QA Leitora', 'leitor@laudi.test', UserRole::Leitor);
$other = qaUser('QA Outra Leitora', 'leitor2@laudi.test', UserRole::Leitor);

app(MedalSeeder::class)->run();

$medals = Medal::query()
    ->whereIn('code', ['streak_5', 'streak_10', 'streak_20'])
    ->get()
    ->keyBy('code');

$rules = [];

foreach ([
    'streak_5' => [10, 30],
    'streak_10' => [15, 45],
    'streak_20' => [20, 60],
] as $code => [$percentage, $validDays]) {
    $medal = $medals->get($code);

    if ($medal === null) {
        continue;
    }

    $rules[$code] = CouponRule::query()->updateOrCreate(
        ['minimum_medal_id' => $medal->id],
        [
            'percentage' => $percentage,
            'valid_days' => $validDays,
            'active' => true,
        ],
    );
}

foreach ([$reader, $other] as $index => $user) {
    $medal = $medals->get($index === 0 ? 'streak_20' : 'streak_10');

    if ($medal === null) {
        continue;
    }

    UserMedal::query()->updateOrCreate(
        ['user_id' => $user->id, 'medal_id' => $medal->id],
        ['earned_at' => now()->subDays(30)],
    );
}

Coupon::query()->whereIn('user_id', [$reader->id, $other->id])->delete();
Purchase::query()->whereIn('user_id', [$reader->id, $other->id])->delete();
$reader->notifications()->delete();

$books = [
    'disponivel' => [
        'title' => 'Cupão Disponível',
        'description' => 'Ebook de QA para a carteira de cupões disponíveis.',
        'price' => 35000,
        'pages' => 24,
        'background' => '#efe0c6',
        'ink' => '#513b2d',
    ],
    'reservado' => [
        'title' => 'Cupão Reservado',
        'description' => 'Ebook de QA para um cupão reservado a uma compra em curso.',
        'price' => 28000,
        'pages' => 18,
        'background' => '#d9c2a3',
        'ink' => '#2a1c13',
    ],
    'usado' => [
        'title' => 'Cupão Usado',
        'description' => 'Ebook de QA para um cupão já consumido.',
        'price' => 32000,
        'pages' => 31,
        'background' => '#b08968',
        'ink' => '#f9f5e9',
    ],
    'expirado' => [
        'title' => 'Cupão Expirado',
        'description' => 'Ebook de QA para um cupão fora da validade.',
        'price' => 25000,
        'pages' => 15,
        'background' => '#e7d8c0',
        'ink' => '#513b2d',
    ],
    'possuido' => [
        'title' => 'Cupão de Ebook Possuído',
        'description' => 'Ebook de QA que a leitora já comprou.',
        'price' => 30000,
        'pages' => 20,
        'background' => '#cbb38e',
        'ink' => '#2a1c13',
    ],
];

$ebooks = [];

foreach ($books as $slug => $data) {
    $ebooks[$slug] = qaEbook("qa-cupao-{$slug}", $data);
}

$legacy = qaEbook('qa-legado-por-classificar', [
    'title' => 'Ebook Legado por Classificar',
    'description' => 'Rascunho de QA criado antes da M6 que o admin tem de classificar antes de publicar.',
    'price' => 30000,
    'pages' => 20,
    'background' => '#e7d8c0',
    'ink' => '#513b2d',
]);
$legacy->forceFill([
    'status' => EbookStatus::Rascunho,
    'published_at' => null,
    'first_published_at' => null,
    'coupons_issued_at' => null,
    'coupon_snapshot' => null,
    'legacy_publication_status' => LegacyPublicationStatus::Unclassified,
])->save();

$available = qaCoupon($reader, $ebooks['disponivel'], $rules['streak_20'], 'LM-QA-DISPONIVEL', null, now()->subDay(), now()->addDays(25));

$reservedPurchase = qaPurchase($reader, $ebooks['reservado'], PurchaseStatus::AguardaComprovativo, 'LM-QA-RESERVADO');
$reserved = qaCoupon($reader, $ebooks['reservado'], $rules['streak_20'], 'LM-QA-RESERVADO', CouponStatus::Reservado, now()->subDays(2), now()->addDay());
$reserved->forceFill(['purchase_id' => $reservedPurchase->id])->save();

$usedPurchase = qaPurchase($reader, $ebooks['usado'], PurchaseStatus::Aprovada, 'LM-QA-USADO');
$used = qaCoupon($reader, $ebooks['usado'], $rules['streak_20'], 'LM-QA-USADO', CouponStatus::Usado, now()->subDays(8), now()->subDay());
$used->forceFill(['purchase_id' => $usedPurchase->id])->save();

qaCoupon($reader, $ebooks['expirado'], $rules['streak_20'], 'LM-QA-EXPIRADO', null, now()->subDays(10), now()->subDay());

$ownedPurchase = qaPurchase($reader, $ebooks['possuido'], PurchaseStatus::Aprovada, 'LM-QA-POSSUIDO');
qaCoupon($reader, $ebooks['possuido'], $rules['streak_20'], 'LM-QA-POSSUIDO', null, now()->subDay(), now()->addDays(20));

$reader->notifyNow(new CouponIssued($available));

echo json_encode([
    'reader' => $reader->email,
    'available' => $available->code,
    'reserved' => $reserved->code,
    'used' => $used->code,
    'owned_purchase' => $ownedPurchase->reference_code,
    'legacy' => $legacy->slug,
    'rules' => $rules ? array_keys($rules) : [],
    'password' => QA_PASSWORD,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
