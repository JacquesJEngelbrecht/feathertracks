<?php

declare(strict_types=1);

namespace App\Notifications\Transfers;

use App\Models\Transfer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TransferCompleted extends Notification
{
    use Queueable;

    public function __construct(public Transfer $transfer) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $transfer = $this->transfer->loadMissing(['bird']);
        $birdLabel = $transfer->bird->identifier ?? (string) $transfer->bird->id;

        return (new MailMessage)
            ->subject("Bird transfer completed: {$birdLabel}")
            ->greeting('Hello!')
            ->line("The {$transfer->type->value} transfer of bird {$birdLabel} has been completed.")
            ->action('View bird', url('/'))
            ->line('Thank you for using FeatherTracks!');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'transfer_id' => $this->transfer->id,
            'bird_id' => $this->transfer->bird_id,
            'type' => $this->transfer->type->value,
            'from_user_id' => $this->transfer->from_user_id,
            'to_user_id' => $this->transfer->to_user_id,
        ];
    }
}
