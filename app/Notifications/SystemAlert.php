<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** In-app notification (the topbar bell) — Rev 9. */
class SystemAlert extends Notification
{
    public function __construct(
        public string $title,
        public string $body,
        public ?string $url = null,
        public string $kind = 'info',   // team | project | info
        public string $icon = 'bell',
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->title,
            'body'  => $this->body,
            'url'   => $this->url,
            'kind'  => $this->kind,
            'icon'  => $this->icon,
        ];
    }
}
