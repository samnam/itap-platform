<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

class PushNotification extends Notification
{
    use Queueable;

    protected $title;
    protected $body;
    protected $data;
    protected bool $persist;

    /**
     * When true, use only database channel when notifiable has no FCM token.
     * Allows storing notifications for users who can view them in-app later.
     */
    protected bool $dbOnlyWhenNoToken;

    /**
     * Create a new notification instance.
     *
     * @param bool $persist Whether to also store the notification in the database.
     *                      Pass false when the notifiable has no persisted ID (e.g. raw FCM token sends).
     * @param bool $dbOnlyWhenNoToken When true, skip FCM and use only database when notifiable has no fcm_token.
     */
    public function __construct(string $title, string $body, array $data = [], bool $persist = true, bool $dbOnlyWhenNoToken = false)
    {
        $this->title              = $title;
        $this->body               = $body;
        $this->data               = $data;
        $this->persist            = $persist;
        $this->dbOnlyWhenNoToken  = $dbOnlyWhenNoToken;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        if (!$this->persist) {
            return [FcmChannel::class];
        }
        if ($this->dbOnlyWhenNoToken && empty($notifiable->fcm_token ?? null)) {
            return ['database'];
        }
        return [FcmChannel::class, 'database'];
    }

    /**
     * Get the FCM representation of the notification.
     */
    public function toFcm($notifiable): FcmMessage
    {
        return (new FcmMessage(notification: new FcmNotification(
                title: $this->title,
                body: $this->body,
            )))
            ->data($this->data)
            ->custom([
                'android' => [
                    'notification' => [
                        'color' => '#0A0A0A',
                        'sound' => 'default',
                    ],
                    'priority' => 'high',
                ],
                'apns' => [
                    'payload' => [
                        'aps' => [
                            'sound' => 'default',
                        ],
                    ],
                ],
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->body,
            'data' => $this->data,
        ];
    }
}
