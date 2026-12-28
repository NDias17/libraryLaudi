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
    public function toMail($notifiable)
    {
        $url = $this->verificationUrl($notifiable);

        if (self::$toMailCallback) {
            return call_user_func(self::$toMailCallback, $notifiable, $url);
        }

        return (new MailMessage)
            ->subject('Confirma o teu endereço de email')
            ->markdown('notifications.auth.verify-email', [
                'name' => (string) ($notifiable->name ?? ''),
                'url' => $url,
            ]);
    }
}
