<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SptRealisasiReviewed extends Notification
{
    public function __construct(
        private readonly string $sptNumber,
        private readonly string $status,
        private readonly ?string $note,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $approved = $this->status === 'approved';

        $message = (new MailMessage)
            ->subject($approved ? 'Realisasi SPT disetujui' : 'Realisasi SPT ditolak')
            ->greeting('Halo,')
            ->line("Realisasi perjalanan dinas untuk SPT {$this->sptNumber} telah ".($approved ? 'disetujui.' : 'ditolak.'));

        if ($this->note) {
            $message->line('Catatan verifikasi: '.$this->note);
        }

        return $message->line('Silakan masuk ke aplikasi untuk melihat detail realisasi.');
    }
}
