<?php

declare(strict_types=1);

namespace App\Notifications\Coupons;

use App\Models\Coupon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

final class CouponIssued extends Notification implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Coupon $coupon) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $ebook = $this->coupon->ebook;
        $validUntil = $this->coupon->valid_until
            ->copy()
            ->timezone('Africa/Luanda')
            ->format('d/m/Y');

        return (new MailMessage)
            ->subject('Tens um novo cupão Laudi Maison')
            ->markdown('notifications.coupons.issued', [
                'name' => $notifiable->name ?? '',
                'ebookTitle' => $ebook->title,
                'percentage' => $this->coupon->percentage,
                'validUntil' => $validUntil,
                'url' => route('coupons.index'),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'coupon_id' => $this->coupon->id,
            'coupon_code' => $this->coupon->code,
            'percentage' => $this->coupon->percentage,
            'ebook_title' => $this->coupon->ebook->title,
            'url' => route('coupons.index'),
            'title' => 'Um benefício para a tua próxima leitura',
            'body' => 'Foi emitido um cupão para '.$this->coupon->ebook->title.'.',
        ];
    }
}
