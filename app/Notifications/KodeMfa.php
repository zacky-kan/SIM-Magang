<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class KodeMfa extends Notification
{
    public function __construct(public string $kode, public int $menit)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode Verifikasi Login')
            ->greeting("Halo, {$notifiable->name}")
            ->line("Kode verifikasi login Anda: {$this->kode}")
            ->line("Kode berlaku {$this->menit} menit. Jangan berikan kode ini kepada siapa pun.")
            ->line('Jika bukan Anda yang mencoba masuk, segera hubungi administrator.');
    }
}
