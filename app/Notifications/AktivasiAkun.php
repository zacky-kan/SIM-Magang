<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AktivasiAkun extends Notification
{
    public function __construct(public string $token, public int $berlakuJam)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = rtrim(config('akses.frontend_url'), '/').'/aktivasi?token='.$this->token;

        return (new MailMessage)
            ->subject('Aktivasi Akun Sistem Magang dan Penelitian RSUD')
            ->greeting("Halo, {$notifiable->name}")
            ->line('Akun Anda telah dibuat. Klik tombol di bawah untuk mengaktifkan akun dan membuat kata sandi Anda sendiri.')
            ->action('Aktifkan Akun', $url)
            ->line("Tautan ini hanya dapat dipakai satu kali dan berlaku {$this->berlakuJam} jam.")
            ->line('Pihak rumah sakit tidak pernah mengetahui kata sandi Anda. Abaikan email ini jika Anda tidak merasa mendaftar.');
    }
}
