<?php

namespace Tests\Feature\Purchases;

use App\Enums\PurchaseStatus;
use App\Exceptions\Purchases\PurchaseException;
use App\Models\Coupon;
use App\Models\Ebook;
use App\Models\PaymentProof;
use App\Models\Purchase;
use App\Models\User;
use App\Services\Purchases\CreatePurchase;
use App\Services\Purchases\SubmitPaymentProof;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Throwable;

class PurchaseConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('A concorrência real é testada no CI com MySQL.');
        }

        if (! function_exists('pcntl_fork')) {
            $this->markTestSkipped('pcntl não está disponível.');
        }
    }

    public function test_concurrent_purchase_creation_creates_only_one_active_purchase(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $userId = $user->id;
        $ebookId = $ebook->id;

        $results = $this->runConcurrently(function () use ($userId, $ebookId): void {
            app(CreatePurchase::class)->handle(
                User::query()->findOrFail($userId),
                Ebook::query()->findOrFail($ebookId),
            );
        });

        $this->assertSame(1, Purchase::query()
            ->where('user_id', $userId)
            ->where('ebook_id', $ebookId)
            ->count());
        $this->assertSame(1, Purchase::query()
            ->where('user_id', $userId)
            ->where('ebook_id', $ebookId)
            ->active()
            ->count());
        $this->assertContains('ok', $results);
        $this->assertContains('blocked', $results);
        $this->assertCount(2, $results);
    }

    public function test_concurrent_purchase_creation_with_the_same_coupon_creates_one_purchase_and_one_reservation(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create(['price_kz' => 4000]);
        $coupon = Coupon::factory()
            ->available()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 10]);
        $userId = $user->id;
        $ebookId = $ebook->id;
        $couponId = $coupon->id;

        $results = $this->runConcurrently(function () use ($userId, $ebookId, $couponId): void {
            app(CreatePurchase::class)->handle(
                User::query()->findOrFail($userId),
                Ebook::query()->findOrFail($ebookId),
                $couponId,
            );
        });

        $this->assertContains('ok', $results);
        $this->assertContains('blocked', $results);
        $this->assertCount(2, $results);
        $this->assertSame(1, Purchase::query()
            ->where('user_id', $userId)
            ->where('ebook_id', $ebookId)
            ->where('coupon_id', $couponId)
            ->count());
        $this->assertSame(1, Coupon::query()
            ->whereKey($couponId)
            ->whereNotNull('purchase_id')
            ->count());
    }

    public function test_concurrent_proof_submissions_keep_one_proof_and_delete_the_losing_file(): void
    {
        Storage::fake(PaymentProof::DISK);

        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $purchase = Purchase::factory()
            ->for($user, 'user')
            ->for($ebook, 'ebook')
            ->create();
        $purchaseId = $purchase->id;
        $pdfPath = base_path('tests/Fixtures/pdf/texto-simples.pdf');

        $results = $this->runConcurrently(function (int $index) use ($purchaseId, $pdfPath): void {
            app(SubmitPaymentProof::class)->handle(
                Purchase::query()->findOrFail($purchaseId),
                new UploadedFile($pdfPath, 'comprovativo-'.$index.'.pdf', 'application/pdf', null, true),
            );
        });

        $this->assertSame(1, PaymentProof::query()->where('purchase_id', $purchaseId)->count());
        $this->assertSame(
            PurchaseStatus::EmValidacao,
            Purchase::query()->findOrFail($purchaseId)->status,
        );
        $this->assertCount(1, Storage::disk(PaymentProof::DISK)->allFiles());
        $this->assertContains('ok', $results);
        $this->assertContains('blocked', $results);
        $this->assertCount(2, $results);
    }

    /**
     * @return array<int, string>
     */
    private function runConcurrently(callable $callback, int $children = 2): array
    {
        $resultFile = tempnam(sys_get_temp_dir(), 'purchase-concurrency-');
        $pids = [];

        for ($index = 0; $index < $children; $index++) {
            $pid = pcntl_fork();

            if ($pid === -1) {
                $this->fail('Não foi possível criar o processo concorrente.');
            }

            if ($pid === 0) {
                DB::purge();
                DB::reconnect();

                try {
                    $callback($index);
                    file_put_contents($resultFile, "ok\n", FILE_APPEND | LOCK_EX);
                } catch (PurchaseException) {
                    file_put_contents($resultFile, "blocked\n", FILE_APPEND | LOCK_EX);
                } catch (Throwable $exception) {
                    file_put_contents($resultFile, 'error: '.$exception->getMessage()."\n", FILE_APPEND | LOCK_EX);
                }

                exit(0);
            }

            $pids[] = $pid;
        }

        foreach ($pids as $pid) {
            pcntl_waitpid($pid, $status);
        }

        $results = file($resultFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        @unlink($resultFile);

        return $results;
    }
}
