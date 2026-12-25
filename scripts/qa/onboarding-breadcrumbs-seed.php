<?php

declare(strict_types=1);

/**
 * Cenário de QA da #194 (onboarding, breadcrumbs, motion e estados).
 *
 * Preparação, na raiz do repositório:
 *   touch database/qa-onboarding.sqlite
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-onboarding.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-onboarding.sqlite \
 *     php scripts/qa/onboarding-breadcrumbs-seed.php
 *
 * Não toca na base normal: o guard exige SQLite em database/qa*.sqlite.
 */

use App\Enums\EbookStatus;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Purchase;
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
        'onboarding_dismissed' => null,
    ])->save();

    return $user;
}

function qaPdf(string $text): string
{
    $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    $stream = "BT /F1 20 Tf 60 760 Td ({$escaped}) Tj ET\n";
    $objects = [
        1 => '<< /Type /Catalog /Pages 2 0 R >>',
        2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
        3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] '
            .'/Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
        4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        5 => '<< /Length '.strlen($stream)." >>\nstream\n{$stream}endstream",
    ];

    $pdf = "%PDF-1.4\n";
    $offsets = [];

    foreach ($objects as $id => $body) {
        $offsets[$id] = strlen($pdf);
        $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
    }

    $xref = strlen($pdf);
    $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";

    foreach ($offsets as $offset) {
        $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT)." 00000 n \n";
    }

    $pdf .= 'trailer'."\n".'<< /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

    return $pdf;
}

function qaEbook(string $slug, string $title, int $pages, int $previewPages): Ebook
{
    $ebook = Ebook::query()->updateOrCreate(
        ['slug' => $slug],
        [
            'title' => $title,
            'description' => 'Ebook fictício de QA para a #194.',
            'price_kz' => 4500,
            'preview_pages' => $previewPages,
        ],
    );

    $ebook->forceFill([
        'page_count' => $pages,
        'status' => EbookStatus::Publicado,
        'published_at' => now(),
        'processing_error' => null,
    ])->save();

    $disk = Storage::disk(Ebook::CONTENT_DISK);

    foreach (range(1, $pages) as $number) {
        $path = "qa/{$slug}/pagina-{$number}.pdf";
        $disk->put($path, qaPdf("{$title} - pagina {$number}"));

        EbookPage::query()->updateOrCreate(
            ['ebook_id' => $ebook->id, 'number' => $number],
            [
                'width' => 595,
                'height' => 842,
                'rotation' => 0,
                'file_path' => $path,
            ],
        );
    }

    return $ebook;
}

function qaPurchase(User $user, Ebook $ebook, PurchaseStatus $status, ?string $reference = null): Purchase
{
    $purchase = Purchase::query()->firstOrNew([
        'user_id' => $user->id,
        'ebook_id' => $ebook->id,
    ]);

    $purchase->fill([
        'original_price_kz' => $ebook->price_kz,
        'final_price_kz' => $ebook->price_kz,
    ]);

    if (! $purchase->exists) {
        $purchase->reference_code = $reference ?? Purchase::generateReferenceCode();
    }

    $purchase->forceFill([
        'status' => $status,
        'reviewed_at' => $status === PurchaseStatus::Aprovada ? now() : null,
    ])->save();

    return $purchase;
}

$admin = qaUser('Laura Onboarding', 'admin.onboarding@laudi.test', UserRole::Admin);
$developer = qaUser('Dev Onboarding', 'dev.onboarding@laudi.test', UserRole::Developer);
$reader = qaUser('Ana Onboarding', 'leitora.onboarding@laudi.test', UserRole::Leitor);
$readerReduced = qaUser('Rita Movimento', 'leitora.movimento@laudi.test', UserRole::Leitor);

$ebook = qaEbook('qa-onboarding', 'Manual de QA — Onboarding', 3, 1);
qaPurchase($reader, $ebook, PurchaseStatus::Aprovada, 'LM-QA194001');
qaPurchase($readerReduced, $ebook, PurchaseStatus::Aprovada, 'LM-QA194002');

$pendingReader = qaUser('Leitora Pendente', 'leitora.pendente@laudi.test', UserRole::Leitor);
$pendingEbook = qaEbook('qa-onboarding-pendente', 'Manual de QA — Compra', 2, 2);
$pendingPurchase = qaPurchase($pendingReader, $pendingEbook, PurchaseStatus::EmValidacao, 'LM-QA194003');

$outDir = $basePath.'/docs/qa/onboarding-breadcrumbs';
if (! is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

$summary = [
    'gerado_em' => now()->toIso8601String(),
    'palavra_passe' => QA_PASSWORD,
    'contas' => [
        'leitora' => $reader->email,
        'leitora_movimento_reduzido' => $readerReduced->email,
        'admin' => $admin->email,
        'developer' => $developer->email,
    ],
    'ebook' => [
        'id' => $ebook->id,
        'slug' => $ebook->slug,
        'titulo' => $ebook->title,
        'paginas' => $ebook->page_count,
    ],
    'compra_detalhe' => [
        'id' => $pendingPurchase->id,
        'referencia' => $pendingPurchase->reference_code,
    ],
];

file_put_contents(
    $basePath.'/storage/app/qa-onboarding-scenario.json',
    json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n",
);
file_put_contents(
    $outDir.'/cenario.json',
    json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n",
);

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
