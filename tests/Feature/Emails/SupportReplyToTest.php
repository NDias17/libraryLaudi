<?php

namespace Tests\Feature\Emails;

use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class SupportReplyToTest extends TestCase
{
    public function test_transactional_email_uses_the_support_reply_to(): void
    {
        $this->assertSame('suporte@laudimaison.app', config('mail.reply_to.address'));

        $transport = Mail::mailer('array')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);
        $transport->flush();

        Mail::raw('Mensagem de teste', function ($message): void {
            $message->to('leitora@example.com')->subject('Teste');
        });

        $this->assertCount(1, $transport->messages());

        $original = $transport->messages()->first()->getOriginalMessage();

        $this->assertInstanceOf(Email::class, $original);
        $this->assertSame(
            'suporte@laudimaison.app',
            $original->getReplyTo()[0]->getAddress(),
        );
    }
}
