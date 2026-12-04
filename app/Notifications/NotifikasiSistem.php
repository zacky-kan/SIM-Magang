<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi generik (KF-15) lewat channel "database".
 * Butuh: php artisan notifications:table && php artisan migrate
 * Mau email juga? tambahkan 'mail' di via() dan implement toMail() + ShouldQueue.
 */
class NotifikasiSistem extends Notification
{
    public function __construct(
        public string $judul,
        public string $pesan,
        public string $tipe,
        public int $refId,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'tipe' => $this->tipe,   // pengajuan | adendum | tagihan | pembayaran
            'ref_id' => $this->refId,
        ];
    }
}
