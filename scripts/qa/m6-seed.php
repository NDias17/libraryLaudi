<?php

declare(strict_types=1);

/**
 * Cenário de QA da M6 — avaliações e cupões ponta a ponta (#140).
 *
 * Preparação:
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-m6.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-m6.sqlite \
 *     APP_URL=http://127.0.0.1:8132 php scripts/qa/m6-seed.php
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
use App\Models\EbookPage;
use App\Models\Medal;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\SiteContent;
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
 * Uma fonte local, sem depender do sistema onde o QA corre.
 */
function qaFont(): ?string
{
    foreach ([
        'C:\\Windows\\Fonts\\georgiab.ttf',
        'C:\\Windows\\Fonts\\arialbd.ttf',
        '/usr/share/fonts/truetype/dejavu/DejaVuSerif-Bold.ttf',
        '/usr/share/fonts/liberation-serif-fonts/LiberationSerif-Bold.ttf',
    ] as $font) {
        if (is_file($font)) {
            return $font;
        }
    }

    return null;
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

    $font = qaFont();

    if ($font !== null) {
        $y = 300;

        foreach (array_chunk(explode(' ', $title), 2) as $chunk) {
            $line = implode(' ', $chunk);
            $box = imagettfbbox(34, 0, $font, $line);
            $textWidth = abs($box[2] - $box[0]);
            imagettftext($image, 34, 0, (int) (($width - $textWidth) / 2), $y, $inkColour, $font, $line);
            $y += 60;
        }

        imagettftext($image, 16, 0, 70, 780, $inkColour, $font, 'LAUDI MAISON · QA M6');
    } else {
        imagestring($image, 5, 70, 300, $title, $inkColour);
        imagestring($image, 3, 70, 780, 'LAUDI MAISON - QA M6', $inkColour);
    }

    $path = "capas/qa-m6-{$slug}.png";
    $absolute = Storage::disk('public')->path($path);
    @mkdir(dirname($absolute), 0775, true);
    imagepng($image, $absolute);
    imagedestroy($image);

    return $path;
}

/**
 * @param  array{title: string, description: string, price: int, pages: int, background: string, ink: string}  $data
 */
function qaEbook(string $slug, array $data, bool $published = true): Ebook
{
    $ebook = Ebook::query()->updateOrCreate(
        ['slug' => $slug],
        [
            'title' => $data['title'],
            'description' => $data['description'],
            'price_kz' => $data['price'],
            'page_count' => $data['pages'],
            'preview_pages' => min(2, $data['pages']),
            'cover_path' => qaCover($slug, $data['title'], $data['background'], $data['ink']),
        ],
    );

    $ebook->forceFill([
        'status' => $published ? EbookStatus::Publicado : EbookStatus::Rascunho,
        'published_at' => $published ? now()->subDays(3) : null,
        'first_published_at' => $published ? now()->subDays(3) : null,
        'legacy_publication_status' => LegacyPublicationStatus::NeverPublished,
        'coupons_issued_at' => null,
        'coupon_snapshot' => null,
    ])->save();

    return $ebook;
}

function qaPurchase(
    User $user,
    Ebook $ebook,
    PurchaseStatus $status,
    string $reference,
    ?Coupon $coupon = null,
    ?string $reviewedAt = null,
): Purchase {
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
            'expires_at' => now()->addHours(48),
        ],
    );

    $purchase->forceFill([
        'status' => $status,
        'rejection_reason' => $status === PurchaseStatus::Rejeitada ? 'Comprovativo de QA ilegível.' : null,
        'reviewed_by' => in_array($status, [PurchaseStatus::Aprovada, PurchaseStatus::Rejeitada], true)
            ? User::query()->where('email', 'admin@laudi.test')->value('id')
            : null,
        'reviewed_at' => $reviewedAt !== null ? now()->subDay() : null,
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
qaUser('Developer QA', 'developer@laudi.test', UserRole::Developer);
$reader = qaUser('Ana Silva', 'leitor@laudi.test', UserRole::Leitor);
$other = qaUser('Bruno Costa', 'leitor2@laudi.test', UserRole::Leitor);
$ineligible = qaUser('Carla Mendes', 'leitor3@laudi.test', UserRole::Leitor);

app(MedalSeeder::class)->run();

$medals = Medal::query()
    ->whereIn('code', ['streak_5', 'streak_10', 'streak_20'])
    ->get()
    ->keyBy('code');

/** @var array<string, CouponRule> $rules */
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

UserMedal::query()->updateOrCreate(
    ['user_id' => $reader->id, 'medal_id' => $medals->get('streak_20')?->id],
    ['earned_at' => now()->subDays(30)],
);

$books = [
    'rituais' => [
        'title' => 'Rituais de Beleza',
        'description' => 'Um guia editorial de QA sobre luz, pele e gestos diários.',
        'price' => 20000,
        'pages' => 24,
        'background' => '#efe0c6',
        'ink' => '#513b2d',
    ],
    'vozes' => [
        'title' => 'Vozes ao Entardecer',
        'description' => 'Contos de QA para ler devagar, com a luz a mudar.',
        'price' => 25000,
        'pages' => 20,
        'background' => '#d9c2a3',
        'ink' => '#2a1c13',
    ],
    'checkout' => [
        'title' => 'Cupão no Checkout',
        'description' => 'Ebook de QA para aplicar o cupão e criar a compra.',
        'price' => 20000,
        'pages' => 22,
        'background' => '#efe0c6',
        'ink' => '#513b2d',
    ],
    'aprovar' => [
        'title' => 'Compra para Aprovar',
        'description' => 'Ebook de QA com um cupão reservado para aprovação.',
        'price' => 30000,
        'pages' => 18,
        'background' => '#cbb38e',
        'ink' => '#2a1c13',
    ],
    'rejeitar' => [
        'title' => 'Compra para Rejeitar',
        'description' => 'Ebook de QA com um cupão reservado para rejeição.',
        'price' => 28000,
        'pages' => 17,
        'background' => '#b08968',
        'ink' => '#f9f5e9',
    ],
    'expirado' => [
        'title' => 'Cupão Expirado',
        'description' => 'Ebook de QA com um cupão fora da validade.',
        'price' => 25000,
        'pages' => 15,
        'background' => '#e7d8c0',
        'ink' => '#513b2d',
    ],
    'usado' => [
        'title' => 'Cupão Usado',
        'description' => 'Ebook de QA com um cupão já consumido.',
        'price' => 32000,
        'pages' => 31,
        'background' => '#b08968',
        'ink' => '#f9f5e9',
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

foreach ($books as $key => $data) {
    $ebooks[$key] = qaEbook("qa-m6-{$key}", $data);
}

$launchData = [
    'title' => 'Novo Lançamento de QA',
    'description' => 'Ebook de QA criado como rascunho para validar a emissão na publicação.',
    'price' => 40000,
    'pages' => 2,
    'background' => '#e7d8c0',
    'ink' => '#513b2d',
];
$launch = qaEbook('qa-m6-lancamento', $launchData, false);

EbookPage::query()->where('ebook_id', $launch->id)->delete();

foreach (range(1, $launchData['pages']) as $number) {
    EbookPage::query()->create([
        'ebook_id' => $launch->id,
        'number' => $number,
        'width' => 1200,
        'height' => 1600,
        'rotation' => 0,
        'file_path' => "pages/qa-m6-lancamento/{$number}.jpg",
    ]);
}

Review::query()
    ->whereIn('ebook_id', array_map(fn (Ebook $ebook): int => $ebook->id, $ebooks))
    ->delete();
Purchase::query()
    ->whereIn('user_id', [$reader->id, $other->id, $ineligible->id])
    ->delete();
Coupon::query()->where('user_id', $reader->id)->delete();
$reader->notifications()->delete();

$first = $ebooks['rituais'];
$second = $ebooks['vozes'];

Purchase::factory()
    ->for($reader, 'user')
    ->for($first, 'ebook')
    ->approved()
    ->create();

Review::factory()->for($reader, 'user')->for($first, 'ebook')->create([
    'rating' => 5,
    'comment' => 'Uma leitura serena e muito bonita. Recomendo.',
]);

Review::factory()->for($other, 'user')->for($first, 'ebook')->create([
    'rating' => 4,
    'comment' => 'Gostei das ideias e do ritmo do texto.',
]);

Review::factory()->for($reader, 'user')->for($second, 'ebook')->hidden('Comentário em revisão.')->create([
    'rating' => 2,
    'comment' => 'Este comentário está oculto.',
]);

SiteContent::put('landing.books.featured_slugs', [
    $first->slug,
    $second->slug,
]);
SiteContent::put('landing.books.prices_validated', true);

$available = qaCoupon(
    $reader,
    $ebooks['checkout'],
    $rules['streak_20'],
    'LM-QA-M6-CHECKOUT',
    null,
    now()->subDay(),
    now()->addDays(20),
);

$approveCoupon = qaCoupon(
    $reader,
    $ebooks['aprovar'],
    $rules['streak_20'],
    'LM-QA-M6-APROVAR',
    CouponStatus::Reservado,
    now()->subDays(2),
    now()->addDay(),
);
$approvePurchase = qaPurchase(
    $reader,
    $ebooks['aprovar'],
    PurchaseStatus::EmValidacao,
    'LM-QA-M6-COMPRA-APROVAR',
    $approveCoupon,
);
$approveCoupon->forceFill(['purchase_id' => $approvePurchase->id])->save();

$rejectCoupon = qaCoupon(
    $reader,
    $ebooks['rejeitar'],
    $rules['streak_20'],
    'LM-QA-M6-REJEITAR',
    CouponStatus::Reservado,
    now()->subDays(2),
    now()->addDay(),
);
$rejectPurchase = qaPurchase(
    $reader,
    $ebooks['rejeitar'],
    PurchaseStatus::EmValidacao,
    'LM-QA-M6-COMPRA-REJEITAR',
    $rejectCoupon,
);
$rejectCoupon->forceFill(['purchase_id' => $rejectPurchase->id])->save();

$usedCoupon = qaCoupon(
    $reader,
    $ebooks['usado'],
    $rules['streak_20'],
    'LM-QA-M6-USADO',
    CouponStatus::Usado,
    now()->subDays(8),
    now()->subDay(),
);
$usedPurchase = qaPurchase(
    $reader,
    $ebooks['usado'],
    PurchaseStatus::Aprovada,
    'LM-QA-M6-COMPRA-USADO',
    $usedCoupon,
    reviewedAt: now()->subDay()->toIso8601String(),
);
$usedCoupon->forceFill(['purchase_id' => $usedPurchase->id])->save();

qaCoupon(
    $reader,
    $ebooks['expirado'],
    $rules['streak_20'],
    'LM-QA-M6-EXPIRADO',
    null,
    now()->subDays(10),
    now()->subDay(),
);

$ownedPurchase = qaPurchase(
    $reader,
    $ebooks['possuido'],
    PurchaseStatus::Aprovada,
    'LM-QA-M6-COMPRA-POSSUIDO',
    reviewedAt: now()->subDay()->toIso8601String(),
);
qaCoupon(
    $reader,
    $ebooks['possuido'],
    $rules['streak_20'],
    'LM-QA-M6-POSSUIDO',
    null,
    now()->subDay(),
    now()->addDays(20),
);

$state = [
    'admin' => $admin->email,
    'reader' => $reader->email,
    'other_reader' => $other->email,
    'ineligible_reader' => $ineligible->email,
    'password' => QA_PASSWORD,
    'books' => [
        'reviews' => $first->slug,
        'hidden_only' => $second->slug,
        'checkout' => $ebooks['checkout']->slug,
        'approve' => $ebooks['aprovar']->slug,
        'reject' => $ebooks['rejeitar']->slug,
        'expired' => $ebooks['expirado']->slug,
        'used' => $ebooks['usado']->slug,
        'owned' => $ebooks['possuido']->slug,
        'launch' => $launch->slug,
    ],
    'coupons' => [
        'checkout' => $available->code,
        'approve' => $approveCoupon->code,
        'reject' => $rejectCoupon->code,
        'used' => $usedCoupon->code,
        'expired' => 'LM-QA-M6-EXPIRADO',
        'owned' => 'LM-QA-M6-POSSUIDO',
    ],
    'purchases' => [
        'approve' => $approvePurchase->id,
        'reject' => $rejectPurchase->id,
        'used' => $usedPurchase->id,
        'owned' => $ownedPurchase->id,
    ],
];

$json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
file_put_contents($basePath.'/storage/app/qa-m6-scenario.json', $json.PHP_EOL);

echo $json.PHP_EOL;
