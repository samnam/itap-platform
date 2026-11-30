<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\Redis;

/** Redis list buffer (original behaviour). Needs Redis on the server. */
class RedisAnalyticsBuffer implements AnalyticsBuffer
{
    private const KEY = 'analytics:buffer';

    private const PROCESSING_KEY = 'analytics:buffer:processing';

    public function push(array $event): void
    {
        Redis::rpush(self::KEY, json_encode($event));
    }

    public function claim(): ?array
    {
        // RENAME moves the whole buffer atomically; new events go to a fresh list.
        if (! Redis::exists(self::PROCESSING_KEY)) {
            if (Redis::llen(self::KEY) == 0) {
                return null;
            }
            Redis::rename(self::KEY, self::PROCESSING_KEY);
        }

        return ['id' => self::PROCESSING_KEY, 'events' => Redis::lrange(self::PROCESSING_KEY, 0, -1)];
    }

    public function complete(string $batchId): void
    {
        Redis::del(self::PROCESSING_KEY);
    }
}
