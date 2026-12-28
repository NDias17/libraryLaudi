<?php

namespace Tests\Feature\Emails;

use App\Models\Coupon;
use App\Models\Ebook;
use App\Models\Purchase;
use App\Models\User;
use App\Notifications\Auth\VerifyEmail;
use App\Notifications\Coupons\CouponIssued;
use App\Notifications\Purchases\PurchaseApproved;
use App\Notifications\Purchases\PurchaseCreated;
use App\Notifications\Purchases\PurchaseProofSubmitted;
use App\Notifications\Purchases\PurchaseRejected;
use Filament\Facades\Filament;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Messages\MailMessage;
use Tests\TestCase;

class BrandedEmailLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    /**
     * @return array<string, array{0: MailMessage, 1: string, 2: list<string>}>
     */
    private function renderedEmails(): array
    {
        $reader = User::factory()->create(['name' => 'Ana Silva']);
        $admin = User::factory()->admin()->create(['name' => 'Admin QA']);
        $ebook = Ebook::factory()->published()->create(['title' => 'Pele, Memória']);
        $purchase = Purchase::factory()
            ->for($reader, 'user')
            ->for($ebook)
            ->create([
                'reference_code' => 'LM-QA1234',
                'rejection_reason' => 'Comprovativo ilegível.',
            ]);
        $coupon = Coupon::factory()
            ->available()
            ->for($reader, 'user')
            ->for($ebook, 'ebook')
            ->create(['percentage' => 20, 'valid_until' => now()->addDays(7)]);

        $emails = [
            'verificacao' => [(new VerifyEmail)->toMail($reader), 'Confirma o teu endereço de email', ['Confirma o teu endereço de email', 'Olá, Ana Silva.', 'Usa o botão para confirmares o endereço da tua conta.', 'Confirmar endereço de email']],
            'redefinicao' => [(new ResetPassword('token-qa'))->toMail($reader), 'Redefine a tua palavra-passe', ['Define uma nova palavra-passe', 'Olá, Ana Silva.', 'Recebemos um pedido para redefinir a tua palavra-passe.', 'Se não foste tu, ignora este email.', 'Definir palavra-passe']],
            'compra-criada' => [(new PurchaseCreated($purchase))->toMail($reader), 'A tua compra foi criada — LM-QA1234', ['Compra criada', 'Olá, Ana Silva.', 'Recebemos a tua compra do Ebook', 'Pele, Memória', 'Código de referência:', 'LM-QA1234', 'Depois de pagares, anexa o comprovativo na página da compra.', 'Ver a compra']],
            'comprovativo' => [(new PurchaseProofSubmitted($purchase))->toMail($admin), 'Novo comprovativo para revisão', ['Novo comprovativo para revisão', 'Olá, Admin QA.', 'Há um comprovativo por rever para o Ebook', 'Pele, Memória', 'Código de referência:', 'Rever compra']],
            'compra-aprovada' => [(new PurchaseApproved($purchase))->toMail($reader), 'Compra aprovada — LM-QA1234', ['Compra aprovada', 'A compra de', 'Pele, Memória', 'foi aprovada.', 'Já podes ler o livro.', 'Ver a compra']],
            'compra-rejeitada' => [(new PurchaseRejected($purchase))->toMail($reader), 'Compra rejeitada — LM-QA1234', ['Compra rejeitada', 'não foi aprovada.', 'Motivo:', 'Comprovativo ilegível.', 'Podes submeter um novo comprovativo sem criar outra compra.', 'Ver a compra']],
            'cupao' => [(new CouponIssued($coupon))->toMail($reader), 'Tens um novo cupão Laudi Maison', ['Tens um novo cupão Laudi Maison', 'Olá, Ana Silva.', '20%', 'Pele, Memória', 'válido até', 'Ver os meus cupões']],
        ];

        return $emails;
    }

    public function test_all_seven_emails_use_the_laudi_branded_layout(): void
    {
        foreach ($this->renderedEmails() as $name => [$mail, $subject, $fragments]) {
            $html = (string) $mail->render();

            $this->assertSame($subject, $mail->subject, $name);
            $this->assertStringContainsString('background-color: #F6F2F5', $html, $name);
            $this->assertStringContainsString('background-color: #FFE4EC', $html, $name);
            $this->assertStringContainsString('border-radius: 20px', $html, $name);
            $this->assertStringContainsString('background-color: #C2185B', $html, $name);
            $this->assertStringContainsString('© '.date('Y').' Laudi Maison. Todos os direitos reservados.', $html, $name);
            $this->assertStringContainsString('suporte@laudimaison.app', $html, $name);
            $this->assertStringContainsString('Obrigado,<br>', $html, $name);
            $this->assertStringNotContainsString('All rights reserved.', $html, $name);

            foreach ($fragments as $fragment) {
                $this->assertStringContainsString($fragment, $html, $name);
            }
        }
    }
}
