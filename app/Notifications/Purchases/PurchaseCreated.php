<?php

namespace App\Notifications\Purchases;

use App\Models\Purchase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

final class PurchaseCreated extends Notification implements ShouldQueue
{
    use Queueable;
    use SerializesModels;

    public function __construct(public readonly Purchase $purchase) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('A tua compra foi criada — '.$this->purchase->reference_code)
            ->markdown('notifications.purchases.created', [
                'name' => $notifiable->name,
                'referenceCode' => $this->purchase->reference_code,
                'ebookTitle' => $this->purchase->ebook->title,
                'instructions' => (string) config('purchases.payment.instructions'),
                'url' => route('purchases.show', $this->purchase),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'purchase_id' => $this->purchase->id,
            'reference_code' => $this->purchase->reference_code,
        ];
    }
}
