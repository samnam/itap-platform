<?php

namespace App\Console\Commands;

use App\Services\PushNotificationService;
use Illuminate\Console\Command;

class SendAppUpdateCommand extends Command
{
    protected $signature = 'app:send-update
                            {--version= : Version label shown to users, e.g. 1.0.48}
                            {--notes=Bug fixes and performance improvements. : Short release notes}
                            {--token= : Send only to a specific FCM token instead of all users}';

    protected $description = 'Send a Shorebird app-update FCM notification (Option A). Broadcasts to all users by default, or targets a single device with --token.';

    public function handle(PushNotificationService $service): int
    {
        $version = $this->option('version') ?? '';
        $notes   = $this->option('notes') ?? '';
        $token   = $this->option('token');

        $label = $version ? "v{$version}" : '(no version specified)';

        if ($token) {
            $this->info("Sending app-update notification {$label} to token: {$token}");
            $service->sendAppUpdateToToken($token, $version, $notes);
            $this->info('Done.');

            return self::SUCCESS;
        }

        $this->info("Broadcasting app-update notification {$label} to all users…");
        $count = $service->sendAppUpdateToAll($version, $notes);
        $this->info("Done. Notified {$count} user(s).");

        return self::SUCCESS;
    }
}
