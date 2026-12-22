<?php

namespace App\Notifications\Auth;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Verificação de conta em português europeu e enviada por fila.
 *
 * O registo não depende da resposta do SMTP: a notificação é despachada
 * para a fila e o URL assinado continua a ser gerado pela classe base.
 */
final class VerifyEmail extends BaseVerifyEmail implements ShouldQueue
{
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirma o teu endereço de email')
            ->greeting('Olá!')
            ->line('Obrigado por criares a tua conta na Laudi Maison.')
            ->line('Confirma o teu endereço de email para continuares.')
            ->action('Confirmar endereço de email', $url)
            ->line('Se não criaste esta conta, não precisas de fazer nada.');
    }
}
