<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetKataSandi extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $menit = (int) config('auth.passwords.users.expire', 60);
        $url = rtrim(config('akses.frontend_url'), '/').'/reset-password?token='.$this->token.'&email='.urlencode($notifiable->email);

        return (new MailMessage)
            ->subject('Reset Kata Sandi')
            ->greeting("Halo, {$notifiable->name}")
            ->line('Kami menerima permintaan reset kata sandi untuk akun Anda.')
            ->action('Buat Kata Sandi Baru', $url)
            ->line("Tautan berlaku {$menit} menit. Jika Anda tidak meminta reset, abaikan email ini.");
    }
}
