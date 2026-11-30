<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\PushNotification;

/**
 * PushNotificationService
 *
 * Helper service to send push and database notifications to users.
 *
 * Usage:
 * 1) From a controller:
 *    use App\Services\PushNotificationService;
 *
 *    $service = new PushNotificationService();
 *    $service->send($user, 'Title', 'Body', 'video_ai_complete');
 *    $service->send($user, 'Title', 'Body', 'video_ai_complete', ['card_id' => $card->id]);
 *
 * 2) Shorebird app update (Option A — notification + data):
 *    $service->sendAppUpdate($user, '1.0.48', 'Bug fixes and performance improvements.');
 *    $service->sendAppUpdateToAll('1.0.48', 'Bug fixes and performance improvements.');
 *
 */
class PushNotificationService
{
    /**
     * Send a push (FCM) and database notification to a user.
     *
     * @param User|null $user The user model (must have fcm_token to receive push)
     * @param string $title Notification title
     * @param string $body Notification body
     * @param string $type Custom type for the data payload
     * @param array<string, mixed> $extra Extra key-value pairs to include in the data payload (e.g. ['card_id' => '...'])
     * @return void
     */
    public function send(?User $user, string $title, string $body, string $type, array $extra = []): void
    {
        if (!$user || empty($user->fcm_token)) {
            return;
        }

        $data = array_merge([
            'title'    => $title,
            'body'     => $body,
            'type'     => $type,
        ], $extra);

        try {
            $user->notify(new PushNotification($title, $body, $data));
        } catch (\Exception $e) {
            \Log::error("PushNotificationService: failed to notify user {$user->id} - " . $e->getMessage());
        }
    }

    /**
     * Send notification to a user regardless of FCM token.
     * - With token: sends via FCM + saves to DB
     * - Without token: saves to DB only (user sees it when opening the app)
     *
     * @param User|null $user
     * @param string $title
     * @param string $body
     * @param string $type
     * @param array<string, mixed> $extra
     * @return void
     */
    public function sendToUser(?User $user, string $title, string $body, string $type, array $extra = []): void
    {
        if (!$user) {
            return;
        }

        $data = array_merge([
            'title'    => $title,
            'body'     => $body,
            'type'     => $type,
        ], $extra);

        try {
            $user->notify(new PushNotification($title, $body, $data, persist: true, dbOnlyWhenNoToken: true));
        } catch (\Exception $e) {
            \Log::error("PushNotificationService: failed to notify user {$user->id} - " . $e->getMessage());
        }
    }

    /**
     * Send a Shorebird app-update notification.
     *
     * The data payload contains `type: "app_update"` which the Flutter app intercepts
     * to trigger a patch download via Shorebird.
     *
     * @param User|null $user
     * @param string $version Human-readable version label, e.g. "1.0.48"
     * @param string $releaseNotes Short description of what changed
     */
    public function sendAppUpdate(?User $user, string $version = '', string $releaseNotes = ''): void
    {
        $this->send(
            $user,
            'App Update Available',
            'A new version is ready. Open the app to apply it.',
            'app_update',
            [
                'version'       => $version,
                'release_notes' => $releaseNotes,
            ]
        );
    }

    /**
     * Send a Shorebird app-update notification directly to a raw FCM token (FCM-only, no DB record).
     *
     * Use this when you have a device token but no corresponding User row, e.g. when testing
     * from the CLI with --token=<fcm_token>.
     *
     * @param string $fcmToken
     * @param string $version Human-readable version label, e.g. "1.0.48"
     * @param string $releaseNotes Short description of what changed
     */
    public function sendAppUpdateToToken(string $fcmToken, string $version = '', string $releaseNotes = ''): void
    {
        $data = [
            'title'         => 'App Update Available',
            'body'          => 'A new version is ready. Open the app to apply it.',
            'type'          => 'app_update',
            'version'       => $version,
            'release_notes' => $releaseNotes,
        ];

        $notifiable = new class($fcmToken) {
            use \Illuminate\Notifications\Notifiable;
            public string $fcm_token;
            public function __construct(string $token) { $this->fcm_token = $token; }
            public function routeNotificationForFcm(): string { return $this->fcm_token; }
        };

        try {
            $notifiable->notify(
                new PushNotification(
                    'App Update Available',
                    'A new version is ready. Ope n the app to apply it.',
                    $data,
                    persist: false,
                )
            );
        } catch (\Exception $e) {
            \Log::error("PushNotificationService: failed to send app-update to token {$fcmToken} - " . $e->getMessage());
        }
    }

    /**
     * Broadcast a Shorebird app-update notification to all users
     * who have a registered FCM token.
     *
     * @param string $version Human-readable version label, e.g. "1.0.48"
     * @param string $releaseNotes Short description of what changed
     * @return int Number of users notified
     */
    public function sendAppUpdateToAll(string $version = '', string $releaseNotes = ''): int
    {
        $count = 0;

        User::whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->chunkById(100, function ($users) use ($version, $releaseNotes, &$count) {
                foreach ($users as $user) {
                    $this->sendAppUpdate($user, $version, $releaseNotes);
                    $count++;
                }
            });

        return $count;
    }
}

