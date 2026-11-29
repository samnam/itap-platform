<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * Same class name and stored `data` shape as the legacy App\Notifications\PushNotification,
 * so migrated notification history renders unchanged.
 * TODO: add the FCM channel once Firebase service-account credentials are available.
 */
class PushNotification extends Notification
{
    use Queueable;

    public function __construct(public string $title, public string $body, public array $payload = []) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'data' => ['title' => $this->title, 'body' => $this->body] + $this->payload,
        ];
    }
}
