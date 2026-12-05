<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class DataMenungguAdmin extends Notification
{
    public function __construct(
        private string $judul,
        private string $pesan,
        private string $url
    ) {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'url' => $this->url,
        ];
    }
}
