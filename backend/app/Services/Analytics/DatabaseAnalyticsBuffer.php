<?php

namespace App\Services\Analytics;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Database table buffer, for hosting without Redis (e.g. cPanel). Fine at iTap's volume
 * (thousands of events a day): one small insert per event, one batch claim per run.
 */
class DatabaseAnalyticsBuffer implements AnalyticsBuffer
{
    private const TABLE = 'analytics_buffer';

    public function push(array $event): void
    {
        DB::table(self::TABLE)->insert(['payload' => json_encode($event), 'created_at' => now()]);
    }

    public function claim(): ?array
    {
        $leftover = DB::table(self::TABLE)->whereNotNull('batch_id')->value('batch_id');
        $batchId = $leftover ?? (string) Str::uuid();

        if (! $leftover) {
            // One UPDATE claims every unclaimed row atomically.
            $claimed = DB::table(self::TABLE)->whereNull('batch_id')->update(['batch_id' => $batchId]);
            if ($claimed === 0) {
                return null;
            }
        }

        $events = DB::table(self::TABLE)->where('batch_id', $batchId)->orderBy('id')->pluck('payload')->all();

        return ['id' => $batchId, 'events' => $events];
    }

    public function complete(string $batchId): void
    {
        DB::table(self::TABLE)->where('batch_id', $batchId)->delete();
    }
}
