<?php

namespace Tests\Unit;

use App\Notifications\PushNotification;
use NotificationChannels\Fcm\FcmChannel;
use Tests\TestCase;

/** Guards the push payload across FCM package upgrades (v4 -> v5). */
class PushNotificationPayloadTest extends TestCase
{
    public function test_builds_the_fcm_message_the_apps_expect(): void
    {
        $notification = new PushNotification('New lead', 'Mona shared her contact', ['type' => 'lead', 'card_id' => 'abc']);
        $notifiable = new class { public $fcm_token = 'device-token'; };

        $this->assertSame([FcmChannel::class, 'database'], $notification->via($notifiable));

        $payload = $notification->toFcm($notifiable)->toArray();

        $this->assertSame(['title' => 'New lead', 'body' => 'Mona shared her contact'], array_filter($payload['notification'], fn ($v) => $v !== null));
        $this->assertSame(['type' => 'lead', 'card_id' => 'abc'], $payload['data']);
        $this->assertSame('high', $payload['android']['priority']);
        $this->assertSame('default', $payload['apns']['payload']['aps']['sound']);
    }

    public function test_database_only_when_the_user_has_no_device(): void
    {
        $notification = new PushNotification('t', 'b', [], true, true);

        $this->assertSame(['database'], $notification->via(new class { public $fcm_token = null; }));
    }
}
