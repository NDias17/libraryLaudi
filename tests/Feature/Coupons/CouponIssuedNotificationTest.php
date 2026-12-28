<?php

declare(strict_types=1);

namespace Tests\Feature\Coupons;

use App\Models\Coupon;
use App\Models\Ebook;
use App\Models\User;
use App\Notifications\Coupons\CouponIssued;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class CouponIssuedNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_notification_is_queued_with_mail_and_database_channels(): void
    {
        Notification::fake();

        $reader = User::factory()->create(['name' => 'Ana Silva']);
        $ebook = Ebook::factory()->published()->create(['title' => 'Pele, Memória']);
        $coupon = Coupon::factory()
            ->available()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 20]);

        $reader->notify(new CouponIssued($coupon));

        Notification::assertSentTo(
            $reader,
            CouponIssued::class,
            function (CouponIssued $notification) use ($reader, $coupon): bool {
                $mail = $notification->toMail($reader);
                $data = $notification->toArray($reader);

                return $notification instanceof ShouldQueue
                    && $notification->via($reader) === ['mail', 'database']
                    && $mail->subject === 'Tens um novo cupão Laudi Maison'
                    && $mail->viewData['percentage'] === 20
                    && $mail->viewData['ebookTitle'] === 'Pele, Memória'
                    && $data['coupon_id'] === $coupon->id
                    && $data['coupon_code'] === $coupon->code
                    && $data['url'] === route('coupons.index');
            },
        );
    }

    public function test_the_email_renders_the_coupon_details(): void
    {
        $reader = User::factory()->create(['name' => 'Ana Silva']);
        $ebook = Ebook::factory()->published()->create(['title' => 'Pele, Memória']);
        $coupon = Coupon::factory()
            ->available()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 20]);

        $html = (string) (new CouponIssued($coupon))->toMail($reader)->render();

        $this->assertStringContainsString('Tens um novo cupão Laudi Maison', $html);
        $this->assertStringContainsString('Pele, Memória', $html);
        $this->assertStringContainsString('20%', $html);
        $this->assertStringContainsString('Ver os meus cupões', $html);
        $this->assertStringContainsString(route('coupons.index'), $html);
        $this->assertStringContainsString('background-color: #FFE4EC', $html);
        $this->assertStringContainsString('Todos os direitos reservados.', $html);
    }
}
