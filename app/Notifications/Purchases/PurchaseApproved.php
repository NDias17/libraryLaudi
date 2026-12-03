<?php

namespace App\Notifications\Purchases;

use App\Models\Purchase;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

final class PurchaseApproved extends Notification implements ShouldQueue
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
            ->subject('Compra aprovada — '.$this->purchase->reference_code)
            ->markdown('notifications.purchases.approved', [
                'name' => $notifiable->name,
                'referenceCode' => $this->purchase->reference_code,
                'ebookTitle' => $this->purchase->ebook->title,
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
