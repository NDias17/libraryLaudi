<?php

declare(strict_types=1);

/**
 * Cenário de QA da #193 (redesign do painel Filament).
 *
 * Preparação, na raiz do repositório:
 *   touch database/qa-painel.sqlite
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     php artisan migrate:fresh --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     php artisan db:seed --class=MedalSeeder --force
 *   APP_ENV=local DB_CONNECTION=sqlite DB_DATABASE=database/qa-painel.sqlite \
 *     php scripts/qa/painel-redesign-seed.php
 *
 * Não toca na base normal: o guard exige SQLite em database/qa*.sqlite.
 */

use App\Enums\EbookStatus;
use App\Enums\LegacyPublicationStatus;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\Review;
use App\Models\User;
use App\Support\Qa\QaDatabaseGuard;
use Filament\Notifications\Notification;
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

function qaEbook(string $slug, string $title, int $pages, int $previewPages, EbookStatus $status, ?string $error = null): Ebook
{
    $ebook = Ebook::query()->updateOrCreate(
        ['slug' => $slug],
        [
            'title' => $title,
            'description' => 'Ebook fictício de QA para o redesign do painel (#193).',
            'price_kz' => 4500,
            'preview_pages' => $previewPages,
        ],
    );

    $ebook->forceFill([
        'original_path' => "originals/{$slug}.pdf",
        'page_count' => $pages,
        'status' => $status,
        'published_at' => $status === EbookStatus::Publicado ? now() : null,
        'processing_error' => $error,
        'legacy_publication_status' => LegacyPublicationStatus::NeverPublished,
    ])->save();

    $ebook->pages()->delete();

    $disk = Storage::disk(Ebook::CONTENT_DISK);
    $disk->put("originals/{$slug}.pdf", qaPdf("{$title} - PDF original"));

    if ($pages > 0) {
        foreach (range(1, $pages) as $number) {
            $path = "qa/painel/{$slug}/pagina-{$number}.pdf";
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
    }

    return $ebook;
}

$admin = qaUser('Laura Painel', 'admin.painel@laudi.test', UserRole::Admin);
$developer = qaUser('Dev Painel', 'dev.painel@laudi.test', UserRole::Developer);
$reader = qaUser('Leitora Painel', 'leitora.painel@laudi.test', UserRole::Leitor);
$readerTwo = qaUser('Marta Painel', 'marta.painel@laudi.test', UserRole::Leitor);

$published = qaEbook(
    'qa-painel-publicado',
    'Manual de QA — Publicado',
    3,
    1,
    EbookStatus::Publicado,
);

$cover = Storage::disk(Ebook::COVER_DISK);
$coverSource = $basePath.'/public/apple-touch-icon.png';

if (is_file($coverSource)) {
    $cover->put('capas/qa-painel-publicado.png', file_get_contents($coverSource));
    $published->forceFill(['cover_path' => 'capas/qa-painel-publicado.png'])->save();
}

$ready = qaEbook(
    'qa-painel-pronto',
    'Manual de QA — Pronto a publicar',
    2,
    1,
    EbookStatus::Rascunho,
);

if (is_file($coverSource)) {
    $cover->put('capas/qa-painel-pronto.png', file_get_contents($coverSource));
    $ready->forceFill(['cover_path' => 'capas/qa-painel-pronto.png'])->save();
}

$failed = qaEbook(
    'qa-painel-falhou',
    'Manual de QA — PDF com falha',
    0,
    0,
    EbookStatus::Falhou,
    'Não foi possível extrair as páginas do PDF.',
);

$processing = qaEbook(
    'qa-painel-processar',
    'Manual de QA — Em processamento',
    0,
    0,
    EbookStatus::AProcessar,
);

$purchase = Purchase::query()
    ->where('user_id', $reader->id)
    ->where('ebook_id', $published->id)
    ->first();

if (! $purchase) {
    $purchase = new Purchase([
        'user_id' => $reader->id,
        'ebook_id' => $published->id,
        'reference_code' => 'LM-PAINEL001',
        'original_price_kz' => 4500,
        'final_price_kz' => 4500,
    ]);
}

$purchase->forceFill([
    'original_price_kz' => 4500,
    'discount_kz' => 0,
    'final_price_kz' => 4500,
    'status' => PurchaseStatus::EmValidacao,
    'reviewed_at' => null,
    'reviewed_by' => null,
    'rejection_reason' => null,
])->save();

$proofPath = "purchases/{$purchase->id}/comprovativo-qa.pdf";
Storage::disk(PaymentProof::DISK)->put($proofPath, qaPdf('Comprovativo ficticio de QA'));

PaymentProof::query()->updateOrCreate(
    ['purchase_id' => $purchase->id, 'file_path' => $proofPath],
    [
        'mime_type' => 'application/pdf',
        'size_bytes' => 12800,
    ],
);

$approved = Purchase::query()
    ->where('user_id', $readerTwo->id)
    ->where('ebook_id', $published->id)
    ->first();

if (! $approved) {
    $approved = new Purchase([
        'user_id' => $readerTwo->id,
        'ebook_id' => $published->id,
        'reference_code' => 'LM-PAINEL002',
        'original_price_kz' => 4500,
        'final_price_kz' => 4500,
    ]);
}

$approved->forceFill([
    'original_price_kz' => 4500,
    'discount_kz' => 0,
    'final_price_kz' => 4500,
    'status' => PurchaseStatus::Aprovada,
    'reviewed_by' => $admin->id,
    'reviewed_at' => now(),
])->save();

Review::query()->updateOrCreate(
    ['user_id' => $reader->id, 'ebook_id' => $published->id],
    ['rating' => 5, 'comment' => 'Gostei muito da leitura e das notas.'],
);

$hidden = Review::query()->updateOrCreate(
    ['user_id' => $readerTwo->id, 'ebook_id' => $published->id],
    ['rating' => 3, 'comment' => 'Comentário fictício oculto para QA.'],
);

$hidden->forceFill([
    'hidden_at' => now(),
    'hidden_reason' => 'Conteúdo em revisão (QA).',
])->save();

$admin->notifications()->delete();

$admin->notifyNow(
    Notification::make()
        ->title('Compra por validar')
        ->body('A compra LM-PAINEL001 aguarda validação.')
        ->toDatabase(),
);

$outDir = $basePath.'/docs/qa/painel-redesign';
if (! is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

$summary = [
    'gerado_em' => now()->toIso8601String(),
    'palavra_passe' => QA_PASSWORD,
    'contas' => [
        'admin' => $admin->email,
        'developer' => $developer->email,
        'leitora' => $reader->email,
    ],
    'ebooks' => [
        'publicado' => ['id' => $published->id, 'slug' => $published->slug],
        'pronto' => ['id' => $ready->id, 'slug' => $ready->slug],
        'falhou' => ['id' => $failed->id, 'slug' => $failed->slug],
        'processar' => ['id' => $processing->id, 'slug' => $processing->slug],
    ],
    'compra_detalhe' => [
        'id' => $purchase->id,
        'referencia' => $purchase->reference_code,
    ],
];

file_put_contents(
    $basePath.'/storage/app/qa-painel-scenario.json',
    json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n",
);
file_put_contents(
    $outDir.'/cenario.json',
    json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n",
);

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
