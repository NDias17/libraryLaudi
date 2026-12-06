<?php

namespace Tests\Feature\Auth;

use App\Enums\PurchaseStatus;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;
use App\Notifications\Auth\VerifyEmail;
use App\Notifications\Purchases\PurchaseCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PortugueseEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
    }

    public function test_the_verification_email_is_queued_and_in_portuguese(): void
    {
        $user = User::factory()->create();

        $user->sendEmailVerificationNotification();

        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            return $notification instanceof ShouldQueue
                && $mail->subject === 'Confirma o teu endereço de email'
                && str_contains(collect($mail->introLines)->implode(' '), 'Laudi Maison')
                && $mail->actionText === 'Confirmar endereço de email';
        });
    }

    public function test_registration_dispatches_the_queued_verification_email(): void
    {
        $this->post('/register', [
            'name' => 'Leitor Teste',
            'email' => 'leitor83@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect();

        $user = User::query()->where('email', 'leitor83@example.com')->firstOrFail();

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verification_email_has_no_english_salutation_or_subcopy(): void
    {
        $user = User::factory()->create();

        $html = (new VerifyEmail)->toMail($user)->render();

        $this->assertStringContainsString('Cumprimentos,', $html);
        $this->assertStringContainsString('Se tiveres dificuldade em clicar', $html);
        $this->assertStringNotContainsString('Regards,', $html);
        $this->assertStringNotContainsString("If you're having trouble clicking", $html);
    }

    public function test_the_text_version_of_the_email_footer_is_in_portuguese(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $purchase = Purchase::factory()
            ->for($user, 'user')
            ->for($ebook)
            ->create(['status' => PurchaseStatus::AguardaComprovativo->value]);

        $mail = (new PurchaseCreated($purchase))->toMail($user);
        $text = app(Markdown::class)->renderText('notifications.purchases.created', $mail->viewData);

        $this->assertStringContainsString('Todos os direitos reservados.', $text);
        $this->assertStringNotContainsString('All rights reserved.', $text);
    }

    public function test_the_verification_email_body_has_no_english_fallbacks(): void
    {
        $user = User::factory()->create();
        $html = (string) (new VerifyEmail)->toMail($user)->render();

        $this->assertStringContainsString('Cumprimentos,<br>', $html);
        $this->assertStringNotContainsString('Regards,', $html);
        $this->assertStringNotContainsString("If you're having trouble clicking", $html);
        $this->assertStringNotContainsString(':actionText', $html);
    }

    public function test_every_email_footer_is_in_portuguese(): void
    {
        $user = User::factory()->create();
        $ebook = Ebook::factory()->published()->create();
        $purchase = Purchase::factory()
            ->for($user, 'user')
            ->for($ebook)
            ->create(['status' => PurchaseStatus::AguardaComprovativo->value]);

        foreach ([new VerifyEmail, new PurchaseCreated($purchase)] as $notification) {
            $html = $notification->toMail($user)->render();

            $this->assertStringContainsString('Todos os direitos reservados.', $html);
            $this->assertStringNotContainsString('All rights reserved.', $html);
        }
    }
}
