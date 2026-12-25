<?php

declare(strict_types=1);

/**
 * Dataset sintético reproduzível para o baseline de carga (#186).
 *
 * Uso dentro do contentor da aplicação:
 *   LOADTEST_ACTION=seed php scripts/loadtest/dataset.php
 *   LOADTEST_ACTION=cleanup php scripts/loadtest/dataset.php
 *
 * Em ambientes onde o script ainda não está na imagem, pode ser enviado por
 * stdin: `docker compose exec -T -e LOADTEST_ACTION=seed app php < dataset.php`.
 *
 * Nunca toca em dados fora dos prefixos sintéticos:
 *
 *   - emails `loadtest-*@example.test`
 *   - slugs `loadtest-ebook-*`
 *   - códigos de compra/cupão `LT-*`
 *   - medalha `loadtest_medal`
 *   - ficheiros no diretório `loadtest/` dos discos privados.
 */

use App\Enums\EbookStatus;
use App\Enums\LegacyPublicationStatus;
use App\Enums\MedalType;
use App\Enums\NoteColor;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Ebook;
use App\Models\PageRead;
use App\Models\PaymentProof;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

$base = getenv('LAUDI_APP_ROOT') ?: '/var/www/html';
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const LT_PASSWORD = 'LoadTest!2026';
const LT_EMAIL_DOMAIN = '@example.test';
const LT_SLUG_PREFIX = 'loadtest-ebook-';

/**
 * @param  array<int, array<string, mixed>>  $rows
 */
function insertChunks(string $table, array $rows, int $chunkSize = 250): void
{
    foreach (array_chunk($rows, $chunkSize) as $chunk) {
        DB::table($table)->insert($chunk);
    }
}

/**
 * @return array<int, int>
 */
function syntheticUserIds(): array
{
    return DB::table('users')
        ->where('email', 'like', 'loadtest-%'.LT_EMAIL_DOMAIN)
        ->pluck('id')
        ->map(fn ($id): int => (int) $id)
        ->all();
}

/**
 * @return array<int, int>
 */
function syntheticEbookIds(): array
{
    return DB::table('ebooks')
        ->where('slug', 'like', LT_SLUG_PREFIX.'%')
        ->pluck('id')
        ->map(fn ($id): int => (int) $id)
        ->all();
}

function cleanupDataset(bool $flushCache = false): array
{
    $userIds = syntheticUserIds();
    $ebookIds = syntheticEbookIds();

    $purchaseIds = DB::table('purchases')
        ->where(function ($query) use ($userIds, $ebookIds): void {
            if ($userIds !== []) {
                $query->whereIn('user_id', $userIds);
            }

            if ($ebookIds !== []) {
                $method = $userIds !== [] ? 'orWhereIn' : 'whereIn';
                $query->{$method}('ebook_id', $ebookIds);
            }

            if ($userIds === [] && $ebookIds === []) {
                $query->whereRaw('1 = 0');
            }
        })
        ->pluck('id')
        ->map(fn ($id): int => (int) $id)
        ->all();

    $proofIds = $purchaseIds === []
        ? []
        : DB::table('payment_proofs')
            ->whereIn('purchase_id', $purchaseIds)
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

    DB::transaction(function () use ($userIds, $ebookIds, $purchaseIds, $proofIds): void {
        if ($proofIds !== []) {
            DB::table('payment_proofs')->whereIn('id', $proofIds)->delete();
        }

        if ($purchaseIds !== []) {
            DB::table('purchases')->whereIn('id', $purchaseIds)->delete();
        }

        DB::table('sessions')->where('user_agent', 'like', 'LaudiLoadTest%')->delete();

        if ($userIds !== []) {
            DB::table('coupons')->whereIn('user_id', $userIds)->delete();
            DB::table('reviews')->whereIn('user_id', $userIds)->delete();
            DB::table('notes')->whereIn('user_id', $userIds)->delete();
            DB::table('favorites')->whereIn('user_id', $userIds)->delete();
            DB::table('reading_progress')->whereIn('user_id', $userIds)->delete();
            DB::table('page_reads')->whereIn('user_id', $userIds)->delete();
            DB::table('streaks')->whereIn('user_id', $userIds)->delete();
            DB::table('user_medals')->whereIn('user_id', $userIds)->delete();
            DB::table('sessions')->whereIn('user_id', $userIds)->delete();
            DB::table('notifications')
                ->where('notifiable_type', 'App\\Models\\User')
                ->whereIn('notifiable_id', $userIds)
                ->delete();
        }

        if ($ebookIds !== []) {
            DB::table('coupons')->whereIn('ebook_id', $ebookIds)->delete();
            DB::table('reviews')->whereIn('ebook_id', $ebookIds)->delete();
            DB::table('notes')->whereIn('ebook_id', $ebookIds)->delete();
            DB::table('favorites')->whereIn('ebook_id', $ebookIds)->delete();
            DB::table('reading_progress')->whereIn('ebook_id', $ebookIds)->delete();
            DB::table('page_reads')->whereIn('ebook_id', $ebookIds)->delete();
            DB::table('ebook_pages')->whereIn('ebook_id', $ebookIds)->delete();
            DB::table('ebooks')->whereIn('id', $ebookIds)->delete();
        }

        $syntheticMedalIds = DB::table('medals')
            ->where('code', 'loadtest_medal')
            ->pluck('id')
            ->all();

        if ($syntheticMedalIds !== []) {
            DB::table('coupon_rules')->whereIn('minimum_medal_id', $syntheticMedalIds)->delete();
            DB::table('medals')->whereIn('id', $syntheticMedalIds)->delete();
        }

        DB::table('coupons')->where('code', 'like', 'LT-CPN-%')->delete();

        if ($userIds !== []) {
            DB::table('users')->whereIn('id', $userIds)->delete();
        }
    });

    Storage::disk(Ebook::CONTENT_DISK)->deleteDirectory('loadtest');
    Storage::disk(PaymentProof::DISK)->deleteDirectory('loadtest');

    if ($flushCache) {
        Cache::flush();
    }

    return [
        'removed' => [
            'users' => count($userIds),
            'ebooks' => count($ebookIds),
            'purchases' => count($purchaseIds),
            'payment_proofs' => count($proofIds),
        ],
        'cache_flushed' => $flushCache,
    ];
}

function seedDataset(): array
{
    if (syntheticUserIds() !== [] || syntheticEbookIds() !== []) {
        throw new RuntimeException('Já existem dados sintéticos loadtest-*; corre primeiro o cleanup.');
    }

    $now = Carbon::now()->format('Y-m-d H:i:s');
    $pdfBytes = file_get_contents(base_path('tests/Fixtures/pdf/sem-texto.pdf')) ?: "%PDF-1.4\n%%EOF\n";

    Storage::disk(Ebook::CONTENT_DISK)->put('loadtest/shared-page.pdf', $pdfBytes);
    Storage::disk(PaymentProof::DISK)->put('loadtest/proof.pdf', $pdfBytes);

    // O PHP-FPM corre como www-data; se o script for executado como root,
    // garantir que os ficheiros sintéticos são legíveis pelo servidor.
    foreach ([
        Ebook::CONTENT_DISK => 'loadtest/shared-page.pdf',
        PaymentProof::DISK => 'loadtest/proof.pdf',
    ] as $diskName => $relativePath) {
        $filePath = Storage::disk($diskName)->path($relativePath);
        @chmod(dirname($filePath), 0755);
        @chmod($filePath, 0644);
    }

    $pdfSize = strlen($pdfBytes);

    $passwordHash = Hash::make(LT_PASSWORD);

    DB::transaction(function () use ($now, $passwordHash, $pdfSize): void {
        $readerEmails = [];
        $readerRows = [];

        for ($i = 1; $i <= 500; $i++) {
            $email = sprintf('loadtest-reader-%03d%s', $i, LT_EMAIL_DOMAIN);
            $readerEmails[$i] = $email;
            $readerRows[] = [
                'name' => sprintf('Leitora Load Test %03d', $i),
                'email' => $email,
                'email_verified_at' => $now,
                'password' => $passwordHash,
                'role' => UserRole::Leitor->value,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        insertChunks('users', $readerRows);

        $adminId = DB::table('users')->insertGetId([
            'name' => 'Admin Load Test',
            'email' => 'loadtest-admin'.LT_EMAIL_DOMAIN,
            'email_verified_at' => $now,
            'password' => $passwordHash,
            'role' => UserRole::Admin->value,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $developerId = DB::table('users')->insertGetId([
            'name' => 'Developer Load Test',
            'email' => 'loadtest-developer'.LT_EMAIL_DOMAIN,
            'email_verified_at' => $now,
            'password' => $passwordHash,
            'role' => UserRole::Developer->value,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $readerIds = DB::table('users')
            ->where('email', 'like', 'loadtest-reader-%'.LT_EMAIL_DOMAIN)
            ->pluck('id', 'email');

        $ebookRows = [];
        for ($i = 1; $i <= 100; $i++) {
            $ebookRows[] = [
                'slug' => LT_SLUG_PREFIX.sprintf('%03d', $i),
                'title' => sprintf('[Load Test] Ebook %03d', $i),
                'description' => sprintf('Ebook sintético de teste de carga nº %03d. Não é conteúdo editorial real.', $i),
                'cover_path' => null,
                'price_kz' => 9000,
                'page_count' => 20,
                'preview_pages' => 5,
                'status' => EbookStatus::Publicado->value,
                'published_at' => $now,
                'first_published_at' => $now,
                'coupons_issued_at' => $now,
                'coupon_snapshot' => null,
                'legacy_publication_status' => LegacyPublicationStatus::NeverPublished->value,
                'original_path' => null,
                'processing_error' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        insertChunks('ebooks', $ebookRows, 100);

        $ebookIds = DB::table('ebooks')
            ->where('slug', 'like', LT_SLUG_PREFIX.'%')
            ->orderBy('id')
            ->pluck('id', 'slug');

        $pageRows = [];
        foreach ($ebookIds as $ebookId) {
            for ($number = 1; $number <= 20; $number++) {
                $pageRows[] = [
                    'ebook_id' => $ebookId,
                    'number' => $number,
                    'width' => 595,
                    'height' => 842,
                    'rotation' => 0,
                    'file_path' => 'loadtest/shared-page.pdf',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        insertChunks('ebook_pages', $pageRows, 250);

        $today = Carbon::now(PageRead::TIMEZONE)->toDateString();

        $purchaseRows = [];
        $approvedPurchases = [];
        for ($i = 1; $i <= 500; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            $reference = sprintf('LT-APR-%04d', $i);

            $purchaseRows[] = [
                'user_id' => $userId,
                'ebook_id' => $ebookId,
                'reference_code' => $reference,
                'original_price_kz' => 9000,
                'discount_kz' => 0,
                'final_price_kz' => 9000,
                'coupon_id' => null,
                'status' => PurchaseStatus::Aprovada->value,
                'rejection_reason' => null,
                'reviewed_by' => $adminId,
                'reviewed_at' => $now,
                'expires_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            $approvedPurchases[$i] = $reference;
        }

        // 25 compras aguarda_comprovativo para o ecrã de compra.
        for ($i = 1; $i <= 25; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1 + 50) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            $purchaseRows[] = [
                'user_id' => $userId,
                'ebook_id' => $ebookId,
                'reference_code' => sprintf('LT-PND-%04d', $i),
                'original_price_kz' => 9000,
                'discount_kz' => 0,
                'final_price_kz' => 9000,
                'coupon_id' => null,
                'status' => PurchaseStatus::AguardaComprovativo->value,
                'rejection_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'expires_at' => Carbon::now()->addHours(48)->format('Y-m-d H:i:s'),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        // 25 compras em_validação com comprovativo para o painel e download.
        for ($i = 26; $i <= 50; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1 + 50) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            $purchaseRows[] = [
                'user_id' => $userId,
                'ebook_id' => $ebookId,
                'reference_code' => sprintf('LT-VAL-%04d', $i),
                'original_price_kz' => 9000,
                'discount_kz' => 0,
                'final_price_kz' => 9000,
                'coupon_id' => null,
                'status' => PurchaseStatus::EmValidacao->value,
                'rejection_reason' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
                'expires_at' => Carbon::now()->addHours(48)->format('Y-m-d H:i:s'),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        insertChunks('purchases', $purchaseRows);

        $validatingPurchaseIds = DB::table('purchases')
            ->where('reference_code', 'like', 'LT-VAL-%')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $proofRows = [];
        foreach ($validatingPurchaseIds as $purchaseId) {
            $proofRows[] = [
                'purchase_id' => $purchaseId,
                'file_path' => 'loadtest/proof.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => $pdfSize,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        insertChunks('payment_proofs', $proofRows);

        $medalId = DB::table('medals')->insertGetId([
            'code' => 'loadtest_medal',
            'name' => 'Medalha Load Test',
            'type' => MedalType::Volume->value,
            'threshold' => 999999,
            'icon' => 'seal',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $ruleId = DB::table('coupon_rules')->insertGetId([
            'minimum_medal_id' => $medalId,
            'percentage' => 10,
            'valid_days' => 7,
            'active' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $couponRows = [];
        for ($i = 1; $i <= 100; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1 + 60) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            $couponRows[] = [
                'coupon_rule_id' => $ruleId,
                'user_id' => $userId,
                'ebook_id' => $ebookId,
                'code' => sprintf('LT-CPN-%04d', $i),
                'percentage' => 10,
                'valid_from' => Carbon::now()->subHour()->format('Y-m-d H:i:s'),
                'valid_until' => Carbon::now()->addDays(7)->format('Y-m-d H:i:s'),
                'status' => null,
                'purchase_id' => null,
                'reserved_at' => null,
                'used_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        insertChunks('coupons', $couponRows);

        $reviewRows = [];
        for ($i = 1; $i <= 200; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            $reviewRows[] = [
                'user_id' => $userId,
                'ebook_id' => $ebookId,
                'rating' => ($i % 5) + 1,
                'comment' => sprintf('Avaliação sintética de teste de carga nº %03d.', $i),
                'hidden_at' => null,
                'hidden_reason' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        insertChunks('reviews', $reviewRows, 100);

        $noteColors = array_map(fn (NoteColor $color): string => $color->value, NoteColor::cases());
        $noteRows = [];
        for ($i = 1; $i <= 500; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            $isSelection = $i % 2 === 0;
            $noteRows[] = [
                'user_id' => $userId,
                'ebook_id' => $ebookId,
                'page' => min(20, ($i % 5) + 1),
                'color' => $noteColors[$i % 4],
                'selected_text' => $isSelection ? 'Excerto sintético de teste de carga '.$i : null,
                'position' => $isSelection ? json_encode([['x' => 0.12, 'y' => 0.24, 'width' => 0.46, 'height' => 0.05]]) : null,
                'body' => 'Nota sintética privada de teste de carga '.$i,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        insertChunks('notes', $noteRows, 200);

        $favoriteRows = [];
        for ($i = 1; $i <= 250; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            $favoriteRows[] = [
                'user_id' => $userId,
                'ebook_id' => $ebookId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        insertChunks('favorites', $favoriteRows);

        $progressRows = [];
        for ($i = 1; $i <= 300; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            $progressRows[] = [
                'user_id' => $userId,
                'ebook_id' => $ebookId,
                'last_page' => 4,
                'completed_at' => null,
                'created_at' => $now,
                'updated_at' => Carbon::now()->subSeconds($i)->format('Y-m-d H:i:s'),
            ];
        }
        insertChunks('reading_progress', $progressRows);

        $pageReadRows = [];
        for ($i = 1; $i <= 200; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $ebookNumber = (($i - 1) % 100) + 1;
            $ebookId = (int) $ebookIds[LT_SLUG_PREFIX.sprintf('%03d', $ebookNumber)];
            for ($page = 1; $page <= 5; $page++) {
                $pageReadRows[] = [
                    'user_id' => $userId,
                    'ebook_id' => $ebookId,
                    'page' => $page,
                    'day' => $today,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        insertChunks('page_reads', $pageReadRows);

        $streakRows = [];
        for ($i = 1; $i <= 500; $i++) {
            $userId = (int) $readerIds[$readerEmails[$i]];
            $streakRows[] = [
                'user_id' => $userId,
                'current_streak' => $i <= 200 ? 3 : 0,
                'longest_streak' => $i <= 200 ? 5 : 0,
                'last_read_day' => $i <= 200 ? $today : null,
                'last_grace_day' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        insertChunks('streaks', $streakRows);
    });

    $pending = DB::table('purchases')
        ->join('users', 'users.id', '=', 'purchases.user_id')
        ->join('ebooks', 'ebooks.id', '=', 'purchases.ebook_id')
        ->leftJoin('payment_proofs', 'payment_proofs.purchase_id', '=', 'purchases.id')
        ->where('purchases.reference_code', 'like', 'LT-PND-%')
        ->orWhere('purchases.reference_code', 'like', 'LT-VAL-%')
        ->orderBy('purchases.reference_code')
        ->get([
            'users.email',
            'purchases.id as purchase_id',
            'purchases.reference_code',
            'purchases.status',
            'ebooks.slug as ebook_slug',
            'payment_proofs.id as proof_id',
        ])
        ->map(fn ($row): array => [
            'email' => $row->email,
            'purchase_id' => (int) $row->purchase_id,
            'reference_code' => $row->reference_code,
            'status' => $row->status,
            'ebook_slug' => $row->ebook_slug,
            'proof_id' => $row->proof_id === null ? null : (int) $row->proof_id,
        ])
        ->all();

    $counts = [
        'users' => DB::table('users')->where('email', 'like', 'loadtest-%'.LT_EMAIL_DOMAIN)->count(),
        'ebooks' => DB::table('ebooks')->where('slug', 'like', LT_SLUG_PREFIX.'%')->count(),
        'ebook_pages' => DB::table('ebook_pages')
            ->join('ebooks', 'ebooks.id', '=', 'ebook_pages.ebook_id')
            ->where('ebooks.slug', 'like', LT_SLUG_PREFIX.'%')
            ->count(),
        'purchases' => DB::table('purchases')->where('reference_code', 'like', 'LT-%')->count(),
        'payment_proofs' => DB::table('payment_proofs')->where('file_path', 'like', 'loadtest/%')->count(),
        'reviews' => DB::table('reviews')
            ->join('users', 'users.id', '=', 'reviews.user_id')
            ->where('users.email', 'like', 'loadtest-%'.LT_EMAIL_DOMAIN)
            ->count(),
        'notes' => DB::table('notes')
            ->join('users', 'users.id', '=', 'notes.user_id')
            ->where('users.email', 'like', 'loadtest-%'.LT_EMAIL_DOMAIN)
            ->count(),
        'favorites' => DB::table('favorites')
            ->join('users', 'users.id', '=', 'favorites.user_id')
            ->where('users.email', 'like', 'loadtest-%'.LT_EMAIL_DOMAIN)
            ->count(),
        'reading_progress' => DB::table('reading_progress')
            ->join('users', 'users.id', '=', 'reading_progress.user_id')
            ->where('users.email', 'like', 'loadtest-%'.LT_EMAIL_DOMAIN)
            ->count(),
        'page_reads' => DB::table('page_reads')
            ->join('users', 'users.id', '=', 'page_reads.user_id')
            ->where('users.email', 'like', 'loadtest-%'.LT_EMAIL_DOMAIN)
            ->count(),
        'coupons' => DB::table('coupons')->where('code', 'like', 'LT-CPN-%')->count(),
    ];

    return [
        'base_url' => rtrim((string) config('app.url'), '/'),
        'generated_at' => Carbon::now()->toIso8601String(),
        'password' => LT_PASSWORD,
        'dataset' => $counts,
        'admin' => [
            'email' => 'loadtest-admin'.LT_EMAIL_DOMAIN,
            'developer_email' => 'loadtest-developer'.LT_EMAIL_DOMAIN,
        ],
        'purchases' => $pending,
    ];
}

$action = getenv('LOADTEST_ACTION') ?: ($argv[1] ?? 'help');

try {
    if ($action === 'seed') {
        $manifest = seedDataset();
        fwrite(STDERR, "Dataset sintético criado.\n");
        echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
    } elseif ($action === 'cleanup') {
        $result = cleanupDataset(getenv('LOADTEST_FLUSH_CACHE') === '1');
        fwrite(STDERR, "Cleanup concluído.\n");
        echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL;
    } else {
        fwrite(STDERR, "Uso: LOADTEST_ACTION=seed|cleanup php scripts/loadtest/dataset.php\n");
        exit(2);
    }
} catch (Throwable $exception) {
    fwrite(STDERR, 'Erro: '.$exception->getMessage().PHP_EOL);
    exit(1);
}
