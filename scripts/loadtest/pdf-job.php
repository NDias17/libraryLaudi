<?php

declare(strict_types=1);

/**
 * Mede o processamento síncrono de um PDF sintético com ProcessEbookPdf (#186).
 *
 * Uso dentro do contentor: LOADTEST_ACTION=pdf php ... ou via stdin.
 * Remove sempre o Ebook e os ficheiros sintéticos no fim.
 */

use App\Enums\EbookStatus;
use App\Jobs\ProcessEbookPdf;
use App\Models\Ebook;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Storage;

$base = getenv('LAUDI_APP_ROOT') ?: '/var/www/html';
require $base.'/vendor/autoload.php';
$app = require $base.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$slug = 'loadtest-pdf-job';
$disk = Storage::disk(Ebook::CONTENT_DISK);
$path = 'loadtest/pdf-job-source.pdf';
$fixture = base_path('tests/Fixtures/pdf/paginas-mistas.pdf');
$bytes = is_file($fixture)
    ? file_get_contents($fixture)
    : "%PDF-1.4\n%%EOF\n";

if ($bytes === false) {
    fwrite(STDERR, "Não foi possível ler o fixture PDF.\n");
    exit(1);
}

$disk->put($path, $bytes);

$ebook = Ebook::query()->firstOrNew(['slug' => $slug]);
$ebook->fill([
    'title' => 'Load test PDF job',
    'description' => 'Fixture sintético temporário do teste de carga.',
    'price_kz' => 0,
    'preview_pages' => 1,
]);
$ebook->forceFill([
    'status' => EbookStatus::Rascunho,
    'page_count' => 0,
    'original_path' => $path,
])->save();

try {
    $start = microtime(true);
    ProcessEbookPdf::dispatchSync($ebook->fresh());
    $elapsedMs = (int) round((microtime(true) - $start) * 1000);
    $ebook->refresh();

    echo json_encode([
        'status' => $ebook->status->value,
        'pages' => $ebook->pages()->count(),
        'elapsed_ms' => $elapsedMs,
        'peak_memory_kb' => memory_get_peak_usage(true) / 1024,
    ]).PHP_EOL;
} finally {
    $ebook->pages()->delete();
    Storage::disk(Ebook::CONTENT_DISK)->deleteDirectory('pages/'.$ebook->id);
    $disk->delete($path);
    $ebook->delete();
}
