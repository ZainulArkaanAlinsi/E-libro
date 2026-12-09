<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Pemberitahuan sirkulasi yang tampil di lonceng notifikasi anggota, dan
 * dikirim juga lewat email bila LIBRARY_MAIL_NOTIFICATIONS aktif.
 */
class LibraryNotice extends Notification
{
    public function __construct(
        public string $kind,
        public string $title,
        public string $body,
        public ?string $url = null,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => $this->kind,
            'title' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject($this->title.' · '.config('app.name'))
            ->greeting('Halo, '.$notifiable->name)
            ->line($this->body);

        if ($this->url) {
            $mail->action('Buka di '.config('app.name'), url($this->url));
        }

        return $mail
            ->line('Email ini dikirim otomatis; balasan ke alamat ini tidak dibaca.')
            ->salutation('Salam, Perpustakaan '.config('app.name'));
    }
}
