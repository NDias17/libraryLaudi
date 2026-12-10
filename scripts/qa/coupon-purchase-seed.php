<?php

declare(strict_types=1);

/**
 * Cenário de QA da #139 — aplicação de cupões à compra.
 *
 * Preparação:
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-cupoes-compra.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-cupoes-compra.sqlite \
 *     php scripts/qa/coupon-purchase-seed.php
 *
 * O seed é fail-closed e só escreve numa SQLite de QA em database/qa*.sqlite.
 */

use App\Enums\CouponStatus;
use App\Enums\EbookStatus;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\CouponRule;
use App\Models\Ebook;
use App\Models\Medal;
use App\Models\Purchase;
use App\Models\User;
use App\Models\UserMedal;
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

    $font = '/usr/share/fonts/liberation-serif-fonts/LiberationSerif-Bold.ttf';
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

    $path = "capas/qa-compra-{$slug}.png";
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

function qaPurchase(User $user, Ebook $ebook, PurchaseStatus $status, string $reference, ?Coupon $coupon = null): Purchase
{
    $discount = $coupon?->discountFor($ebook->price_kz) ?? 0;

    $purchase = Purchase::query()->updateOrCreate(
        ['reference_code' => $reference],
        [
            'user_id' => $user->id,
            'ebook_id' => $ebook->id,
            'coupon_id' => $coupon?->id,
            'original_price_kz' => $ebook->price_kz,
            'discount_kz' => $discount,
            'final_price_kz' => max(0, $ebook->price_kz - $discount),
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

function qaCoupon(
    User $user,
    Ebook $ebook,
    CouponRule $rule,
    string $code,
    ?CouponStatus $status,
    Carbon $from,
    Carbon $until,
): Coupon {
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
$reader = qaUser('QA Leitora', 'leitor@laudi.test', UserRole::Leitor);

app(MedalSeeder::class)->run();

$medal = Medal::query()->where('code', 'streak_20')->firstOrFail();

UserMedal::query()->updateOrCreate(
    ['user_id' => $reader->id, 'medal_id' => $medal->id],
    ['earned_at' => now()->subDays(30)],
);

$rule = CouponRule::query()->updateOrCreate(
    ['minimum_medal_id' => $medal->id],
    [
        'percentage' => 20,
        'valid_days' => 60,
        'active' => true,
    ],
);

Purchase::query()->where('user_id', $reader->id)->delete();
Coupon::query()->where('user_id', $reader->id)->delete();

$books = [
    'checkout' => [
        'title' => 'Cupão no Checkout',
        'description' => 'Ebook de QA para aplicar o cupão na página do livro e criar a compra.',
        'price' => 20000,
        'pages' => 22,
        'background' => '#efe0c6',
        'ink' => '#513b2d',
    ],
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
    $ebooks[$slug] = qaEbook("qa-compra-{$slug}", $data);
}

$checkoutCoupon = qaCoupon(
    $reader,
    $ebooks['checkout'],
    $rule,
    'LM-QA-COMPRA-25',
    null,
    now()->subDay(),
    now()->addDays(20),
);

$available = qaCoupon(
    $reader,
    $ebooks['disponivel'],
    $rule,
    'LM-QA-CARTEIRA-DISPONIVEL',
    null,
    now()->subDay(),
    now()->addDays(25),
);

$reservedPurchase = qaPurchase($reader, $ebooks['reservado'], PurchaseStatus::AguardaComprovativo, 'LM-QA-RESERVADO');
$reservedCoupon = qaCoupon(
    $reader,
    $ebooks['reservado'],
    $rule,
    'LM-QA-CARTEIRA-RESERVADO',
    CouponStatus::Reservado,
    now()->subDays(2),
    now()->addDay(),
);
$reservedCoupon->forceFill([
    'purchase_id' => $reservedPurchase->id,
    'reserved_at' => now()->subHour(),
])->save();
$reservedPurchase->forceFill(['coupon_id' => $reservedCoupon->id])->save();

$usedPurchase = qaPurchase($reader, $ebooks['usado'], PurchaseStatus::Aprovada, 'LM-QA-USADO');
$usedCoupon = qaCoupon(
    $reader,
    $ebooks['usado'],
    $rule,
    'LM-QA-CARTEIRA-USADO',
    CouponStatus::Usado,
    now()->subDays(8),
    now()->subDay(),
);
$usedCoupon->forceFill([
    'purchase_id' => $usedPurchase->id,
    'used_at' => now()->subDay(),
])->save();
$usedPurchase->forceFill(['coupon_id' => $usedCoupon->id])->save();

qaCoupon(
    $reader,
    $ebooks['expirado'],
    $rule,
    'LM-QA-CARTEIRA-EXPIRADO',
    null,
    now()->subDays(10),
    now()->subDay(),
);

$ownedPurchase = qaPurchase($reader, $ebooks['possuido'], PurchaseStatus::Aprovada, 'LM-QA-POSSUIDO');
qaCoupon(
    $reader,
    $ebooks['possuido'],
    $rule,
    'LM-QA-CARTEIRA-POSSUIDO',
    null,
    now()->subDay(),
    now()->addDays(20),
);

echo json_encode([
    'admin' => $admin->email,
    'reader' => $reader->email,
    'checkout_coupon' => $checkoutCoupon->code,
    'wallet_available' => $available->code,
    'wallet_reserved' => $reservedCoupon->code,
    'wallet_used' => $usedCoupon->code,
    'reserved_purchase' => $reservedPurchase->reference_code,
    'owned_purchase' => $ownedPurchase->reference_code,
    'password' => QA_PASSWORD,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
