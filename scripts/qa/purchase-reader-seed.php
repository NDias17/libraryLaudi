<?php

declare(strict_types=1);

/**
 * Cenário de QA da #192 (página de compra e leitor). Dados fictícios.
 *
 * Correr sobre uma base acabada de migrar; ver `docs/qa/compra-leitor/README.md`.
 * Não toca na base normal: o guard exige SQLite em database/qa*.sqlite.
 */

use App\Enums\NoteColor;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Coupon;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\Note;
use App\Models\PageRead;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Reading\PageReadRecorder;
use App\Services\Reading\ReadingSession;
use App\Support\Qa\QaDatabaseGuard;
use Carbon\CarbonImmutable;
use Database\Seeders\MedalSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../../vendor/autoload.php';

$basePath = dirname(__DIR__, 2);

try {
    QaDatabaseGuard::assertSafe(
        $basePath,
        getenv('DB_CONNECTION') ?: null,
        getenv('DB_DATABASE') ?: null,
        getenv('APP_ENV') ?: QaDatabaseGuard::envFromFile($basePath.'/.env', 'APP_ENV') ?: 'production',
    );
} catch (RuntimeException $exception) {
    fwrite(STDERR, "Seed de QA recusado: {$exception->getMessage()}\n");
    exit(2);
}

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

function qaReader(string $email): User
{
    $user = User::factory()->create([
        'name' => 'Marta QA',
        'email' => $email,
        'password' => Hash::make('qa-password', ['rounds' => 4]),
    ]);
    $user->forceFill(['role' => UserRole::Leitor])->save();

    return $user;
}

/** PDF de uma página com texto seleccionável, sem depender do qpdf. */
function qaPdf(string $title, int $page): string
{
    $lines = [
        "/F1 24 Tf 60 740 Td ({$title}) Tj",
        "/F1 14 Tf 0 -40 Td (Pagina {$page}) Tj",
    ];

    foreach (range(1, 12) as $line) {
        $lines[] = "0 -30 Td (Linha {$line} de texto ficticio para a evidencia de QA.) Tj";
    }

    $stream = 'BT '.implode("\n", $lines)." ET\n";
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
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";

    foreach ($offsets as $offset) {
        $pdf .= str_pad((string) $offset, 10, '0', STR_PAD_LEFT)." 00000 n \n";
    }

    return $pdf."trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";
}

function qaPurchase(User $user, Ebook $ebook, PurchaseStatus $status, string $code): Purchase
{
    $purchase = Purchase::factory()->for($user, 'user')->for($ebook)->create([
        'reference_code' => $code,
        'original_price_kz' => 4500,
        'final_price_kz' => 4500,
    ]);
    $purchase->forceFill([
        'status' => $status,
        'expires_at' => $status === PurchaseStatus::AguardaComprovativo ? now()->addDays(2) : null,
        'rejection_reason' => $status === PurchaseStatus::Rejeitada ? 'Comprovativo ilegível (QA).' : null,
    ])->save();

    return $purchase;
}

/** Lê páginas pelo fluxo real, com o intervalo mínimo que o servidor exige. */
function qaReadDay(User $user, Ebook $ebook, CarbonImmutable $moment, int $pages): void
{
    foreach (range(1, $pages) as $page) {
        CarbonImmutable::setTestNow($moment);
        app(ReadingSession::class)->markVisible($user, $ebook, $page, $moment);
        $moment = $moment->addSeconds(6);
        CarbonImmutable::setTestNow($moment);
        app(PageReadRecorder::class)->record($user, $ebook, $page, PageRead::dayFor(now()));
    }

    CarbonImmutable::setTestNow();
}

(new MedalSeeder)->run();

$ebook = Ebook::factory()->published()->create([
    'slug' => 'qa-leitor',
    'title' => 'Rituais de QA para uma rotina de cuidados',
    'price_kz' => 4500,
    'page_count' => 12,
    'preview_pages' => 3,
]);

foreach (range(1, 12) as $number) {
    $path = "qa/compra-leitor/pagina-{$number}.pdf";
    Storage::disk(Ebook::CONTENT_DISK)->put($path, qaPdf('Rituais de QA', $number));
    EbookPage::query()->create([
        'ebook_id' => $ebook->id,
        'number' => $number,
        'width' => 595,
        'height' => 842,
        'rotation' => 0,
        'file_path' => $path,
    ]);
}

$purchaseIds = [];

// Uma conta por viewport: as verificações cancelam, submetem e lêem.
foreach (['mobile', 'desktop'] as $index => $view) {
    $buyer = qaReader("compra-{$view}@qa.test");

    foreach (PurchaseStatus::cases() as $status) {
        $book = Ebook::factory()->published()->create(['title' => "Livro QA: {$status->label()}", 'page_count' => 24]);
        $purchase = qaPurchase($buyer, $book, $status, "LM-QA-{$view}-{$status->value}");

        $purchaseIds[$view][$status->value] = $purchase->id;

        if ($status !== PurchaseStatus::AguardaComprovativo && $status !== PurchaseStatus::Cancelada) {
            PaymentProof::factory()->create(['purchase_id' => $purchase->id]);
        }
    }

    // Compra com cupão reservado, para o aviso de cancelamento.
    $book = Ebook::factory()->published()->create(['title' => 'Livro QA com cupão', 'page_count' => 24]);
    $coupon = Coupon::factory()->reserved()->for($buyer, 'user')->for($book)->create(['code' => 'LM-QA192CUPAO'.$index]);
    $purchase = qaPurchase($buyer, $book, PurchaseStatus::AguardaComprovativo, "LM-QA-{$view}-cupao");
    $discount = intdiv(4500 * $coupon->percentage, 100);
    $purchase->forceFill([
        'coupon_id' => $coupon->id,
        'discount_kz' => $discount,
        'final_price_kz' => 4500 - $discount,
    ])->save();

    $purchaseIds[$view]['cupao'] = $purchase->id;

    // Leitora com quatro dias seguidos e quatro páginas hoje: a quinta página
    // lida no browser atribui a medalha e abre a celebração.
    $reader = qaReader("leitor-{$view}@qa.test");
    qaPurchase($reader, $ebook, PurchaseStatus::Aprovada, "LM-QA-{$view}-leitor");
    $today = PageRead::dayFor(now());

    foreach (range(4, 1) as $daysAgo) {
        qaReadDay(
            $reader,
            $ebook,
            CarbonImmutable::parse($today->subDays($daysAgo)->toDateString().' 08:00:00', PageRead::TIMEZONE),
            5,
        );
    }

    qaReadDay($reader, $ebook, CarbonImmutable::parse($today->toDateString().' 00:00:01', PageRead::TIMEZONE), 4);

    foreach (NoteColor::cases() as $position => $color) {
        Note::factory()->for($reader, 'user')->for($ebook)->color($color)->create([
            'page' => 2,
            'selected_text' => 'Linha '.($position * 2 + 1).' de texto ficticio',
            'position' => [['x' => 0.1, 'y' => 0.19 + $position * 0.071, 'width' => 0.62, 'height' => 0.024]],
            'body' => "Nota {$color->label()} de QA.",
        ]);
    }

    qaReader("amostra-{$view}@qa.test");
}

file_put_contents(
    storage_path('app/qa-compra-leitor.json'),
    json_encode($purchaseIds, JSON_THROW_ON_ERROR),
);

echo "Cenário de QA da #192 criado.\n";
