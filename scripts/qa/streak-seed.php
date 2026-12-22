<?php

declare(strict_types=1);

/**
 * Cenário de QA da M5 (#109).
 *
 * Preparação (na raiz do repositório):
 *   php artisan migrate:fresh --force
 *   php artisan db:seed --class=MedalSeeder
 *   php scripts/qa/streak-seed.php
 *
 * Os dias lidos, a sequência, a folga e as medalhas são produzidos pelos
 * serviços reais (`ReadingSession` + `PageReadRecorder` + `MedalAwarder`) com
 * o relógio controlado. Não são escritas linhas de sequência ou de medalhas à
 * mão: apenas utilizadores, Ebooks, páginas e a compra aprovada são criados.
 */

use App\Enums\EbookStatus;
use App\Enums\PurchaseStatus;
use App\Enums\UserRole;
use App\Models\Ebook;
use App\Models\EbookPage;
use App\Models\PageRead;
use App\Models\Purchase;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\Reading\MedalAwarder;
use App\Services\Reading\PageReadRecorder;
use App\Services\Reading\ReadingSession;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const QA_PASSWORD = 'qa-password';
const QA_PAGES_PER_DAY = 5;

function qaUser(string $name, string $email, UserRole $role): User
{
    $user = User::query()->updateOrCreate(
        ['email' => $email],
        [
            'name' => $name,
            'password' => Hash::make(QA_PASSWORD, ['rounds' => 4]),
        ],
    );

    // `role` e `email_verified_at` não são atribuíveis em massa no modelo.
    $user->forceFill([
        'role' => $role,
        'email_verified_at' => now(),
    ])->save();

    return $user;
}

/**
 * PDF de uma página, com texto simples, suficiente para o PDF.js do leitor.
 * Evita depender do qpdf no ambiente de QA.
 */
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
            'description' => 'Ebook de QA da M5, com páginas geradas localmente.',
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

function qaPurchase(User $user, Ebook $ebook): void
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
        $purchase->reference_code = Purchase::generateReferenceCode();
    }

    // `status` e `reviewed_at` não são atribuíveis em massa, por desenho.
    $purchase->forceFill([
        'status' => PurchaseStatus::Aprovada,
        'reviewed_at' => now(),
    ])->save();
}

/**
 * Lê páginas de um dia através do fluxo real: marcador de visibilidade,
 * espera mínima e registo. O relógio avança 6 segundos entre páginas para
 * respeitar o intervalo mínimo do servidor.
 */
function qaReadDay(User $user, Ebook $ebook, CarbonImmutable $day, int $pages): void
{
    $sessions = app(ReadingSession::class);
    $recorder = app(PageReadRecorder::class);

    // Limpa o relógio simulado do dia anterior antes de decidir a hora base.
    CarbonImmutable::setTestNow();

    // Nos dias passados usamos uma hora fixa. Hoje usamos a hora real, duas
    // horas atrás: se o registo ficasse no futuro, o intervalo mínimo do
    // servidor (`tooSoon`) ignoraria a página lida no browser.
    $moment = $day->isSameDay(PageRead::dayFor(now()))
        ? CarbonImmutable::now()->subHours(2)
        : CarbonImmutable::parse($day->toDateString().' 08:00:00', PageRead::TIMEZONE);

    foreach (range(1, $pages) as $page) {
        CarbonImmutable::setTestNow($moment);
        $sessions->markVisible($user, $ebook, $page, $moment);
        CarbonImmutable::setTestNow($moment->addSeconds(6));
        $recorder->record($user, $ebook, $page, PageRead::dayFor(now()));
        $moment = $moment->addSeconds(6);
    }
}

$admin = qaUser('Admin QA', 'admin@laudi.test', UserRole::Admin);
$developer = qaUser('Developer QA', 'developer@laudi.test', UserRole::Developer);
$reader = qaUser('QA Leitora', 'leitor@laudi.test', UserRole::Leitor);
$other = qaUser('QA Outra Leitora', 'leitor2@laudi.test', UserRole::Leitor);
$celebration = qaUser('QA Celebracao', 'leitor3@laudi.test', UserRole::Leitor);
$celebrationDesktop = qaUser('QA Celebracao Desktop', 'leitor4@laudi.test', UserRole::Leitor);
$celebrationReduced = qaUser('QA Celebracao Movimento', 'leitor5@laudi.test', UserRole::Leitor);

$ebook = qaEbook('demo-streak', 'Rituais de QA', 12, 3);
qaPurchase($reader, $ebook);
qaPurchase($celebration, $ebook);
qaPurchase($celebrationDesktop, $ebook);
qaPurchase($celebrationReduced, $ebook);

$today = PageRead::dayFor(now());
$weekStart = $today->startOfWeek(CarbonInterface::MONDAY);
$graceDay = $weekStart->lt($today) ? $weekStart : $weekStart->subWeek();

// Histórico: 23 dias seguidos, depois uma interrupção de 4 dias sem leitura.
$historyStart = $graceDay->subDays(30);

foreach (range(0, 22) as $offset) {
    qaReadDay($reader, $ebook, $historyStart->addDays($offset), QA_PAGES_PER_DAY);
}

// Bloco actual: três dias antes da folga, a folga sem leitura e os dias até hoje.
$cursor = $graceDay->subDays(3);

while ($cursor->lt($today)) {
    if (! $cursor->isSameDay($graceDay)) {
        qaReadDay($reader, $ebook, $cursor, QA_PAGES_PER_DAY);
    }

    $cursor = $cursor->addDay();
}

// Hoje fica acima do alvo para mostrar «5+ de 5 páginas».
qaReadDay($reader, $ebook, $today, QA_PAGES_PER_DAY + 1);

// Primeiro livro concluído, pela mesma via que o leitor usa ao terminar.
$progress = ReadingProgress::query()->updateOrCreate(
    ['user_id' => $reader->id, 'ebook_id' => $ebook->id],
    ['last_page' => $ebook->page_count],
);
$progress->markCompleted();
app(MedalAwarder::class)->awardFirstBook($reader);

// Leitoras da celebração: quatro dias seguidos e quatro páginas hoje. A quinta
// página lida no browser atinge o alvo e atribui «Cinco dias» em `new_medals`.
// São três porque a celebração só acontece uma vez por medalha: mobile,
// desktop e movimento reduzido.
foreach ([$celebration, $celebrationDesktop, $celebrationReduced] as $user) {
    foreach (range(4, 1) as $daysAgo) {
        qaReadDay($user, $ebook, $today->subDays($daysAgo), QA_PAGES_PER_DAY);
    }

    qaReadDay($user, $ebook, $today, QA_PAGES_PER_DAY - 1);
}

CarbonImmutable::setTestNow();

$summary = [
    'gerado_em' => now()->toIso8601String(),
    'dia_luanda' => $today->toDateString(),
    'folga_usada_em' => $graceDay->toDateString(),
    'utilizadores' => [
        'admin@laudi.test',
        'developer@laudi.test',
        'leitor@laudi.test',
        'leitor2@laudi.test',
        'leitor3@laudi.test',
        'leitor4@laudi.test',
        'leitor5@laudi.test',
    ],
    'palavra_passe' => QA_PASSWORD,
    'ebook' => ['slug' => $ebook->slug, 'paginas' => $ebook->page_count, 'degustacao' => $ebook->preview_pages],
    'leitora_principal' => [
        'streak' => $reader->streak?->only(['current_streak', 'longest_streak', 'last_read_day', 'last_grace_day']),
        'paginas_hoje' => $reader->pageReads()->forDay($today->toDateString())->count(),
        'paginas_totais' => $reader->pageReads()->count(),
        'medalhas' => $reader->userMedals()->with('medal')->get()->map(fn ($m) => $m->medal->code)->values()->all(),
    ],
    'leitoras_celebracao' => array_map(fn (User $user): array => [
        'email' => $user->email,
        'streak' => $user->streak?->only(['current_streak', 'longest_streak']),
        'paginas_hoje' => $user->pageReads()->forDay($today->toDateString())->count(),
        'paginas_totais' => $user->pageReads()->count(),
        'medalhas' => $user->userMedals()->with('medal')->get()->map(fn ($m) => $m->medal->code)->values()->all(),
    ], [$celebration, $celebrationDesktop, $celebrationReduced]),
];

$target = __DIR__.'/../../docs/qa/streak/cenario.json';
file_put_contents($target, json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");

echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n";
