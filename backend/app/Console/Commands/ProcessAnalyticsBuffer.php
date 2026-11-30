<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use App\Models\CardHourlyStat;
use App\Models\CardLocationStat;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Jenssegers\Agent\Agent;
use Stevebauman\Location\Facades\Location;

class ProcessAnalyticsBuffer extends Command
{
    protected $signature = 'analytics:process';
    protected $description = 'Process analytics buffer (Stats, Locations & Visits)';

    public function handle()
    {
        $redisKey = 'analytics:buffer';
        $processingKey = 'analytics:buffer:processing';

        // 1. Claim a batch atomically. RENAME moves the whole buffer in one step, so events
        //    arriving during processing land in a fresh buffer instead of being lost.
        //    A batch left over from a failed run is retried first.
        if (! Redis::exists($processingKey)) {
            if (Redis::llen($redisKey) == 0) return;
            Redis::rename($redisKey, $processingKey);
        }

        // 2. Read the claimed batch (deleted only after it is saved, step 9)
        $logs = Redis::lrange($processingKey, 0, -1);
        $count = count($logs);
        $this->info("Processing {$count} records...");

        // 3. Prepare Aggregation Containers
        $aggregated = [];      
        $locationStats = [];   
        $rawVisits  = [];      
        
        $now = now();
        $agent = new Agent();

        // 4. Batch Fetch Card Details (Optimization)
        // Extract unique card IDs from logs to minimize DB queries
        $allCardIdsInLogs = array_filter(array_unique(array_map(fn($l) => json_decode($l, true)['card_id'] ?? null, $logs)));
        
        $cardsMap = []; 
        if (!empty($allCardIdsInLogs)) {
            // Fetch ownership details (User ID & Company ID)
            $cardsMap = DB::table('cards')
                ->whereIn('id', $allCardIdsInLogs)
                ->select('id', 'user_id', 'company_id') 
                ->get()
                ->keyBy('id'); 
        }

        foreach ($logs as $logJson) {
            $log = json_decode($logJson, true);
            
            $cardId = $log['card_id'] ?? null;
            $userId = $log['user_id'] ?? null;
            $companyId = $log['company_id'] ?? null;
            
            $time = Carbon::createFromTimestamp($log['timestamp']);

            // 5. Validate Card & Fill Missing IDs
            if ($cardId) {
                if (!isset($cardsMap[$cardId])) {
                    // Skip if card no longer exists in DB
                    continue; 
                }
                
                $dbCard = $cardsMap[$cardId];
                
                // Backfill IDs from DB if missing in Redis log
                if (!$userId) $userId = $dbCard->user_id;
                if (!$companyId) $companyId = $dbCard->company_id;
            }

            // 6. Geolocation Logic
            $ip = $log['ip'] ?? null;
            
            $meta = $log['meta'] ?? [];
            [$country, $city] = $this->locate($ip);
            
            // Inject Location into Meta
            $meta['country'] = $country;
            $meta['city'] = $city;

            // 7. Aggregations (Only if Card ID exists)
            if ($cardId) {
                $date = $time->toDateString();
                $hour = $time->hour;
                $key  = "{$cardId}_{$date}_{$hour}";
                
                // A. Hourly Stats Aggregation
                if (!isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'card_id' => $cardId, 'date' => $date, 'hour' => $hour,
                        'taps' => 0, 'leads' => 0, 'social' => []
                    ];
                }

                if ($log['type'] === 'tap' || $log['type'] === 'lead') {
                    $aggregated[$key]['taps']++; 
                }
                
                if ($log['type'] === 'lead') {
                    $aggregated[$key]['leads']++;
                } 
                elseif ($log['type'] === 'lead_remove') {
                    $aggregated[$key]['leads']--; 
                }
                elseif ($log['type'] === 'social') {
                    $linkType = $log['meta']['link_type'] ?? 'unknown';
                    $aggregated[$key]['social'][$linkType] = ($aggregated[$key]['social'][$linkType] ?? 0) + 1;
                }

                // B. Location Stats Aggregation
                $locKey = "{$cardId}_{$country}_{$city}";
                if (!isset($locationStats[$locKey])) {
                    $locationStats[$locKey] = ['card_id' => $cardId, 'country' => $country, 'city' => $city, 'count' => 0];
                }
                $locationStats[$locKey]['count']++;
            }

            // 8. Prepare Raw Visit Entry
            $agent->setUserAgent($log['ua'] ?? '');
            
            $rawVisits[] = [
                'card_id'     => $cardId,
                'user_id'     => $userId,
                'company_id'  => $companyId,
                'type'        => $log['type'],
                'ip_address'  => $log['ip'],
                'device_type' => $agent->device() ?: 'Desktop',
                'platform'    => $agent->platform() ?: 'Unknown',
                'browser'     => $agent->browser() ?: 'Unknown',
                'city'        => $city,       
                'country'     => $country,    
                'meta'        => !empty($meta) ? json_encode($meta) : null,
                'created_at'  => $time,
                'updated_at'  => $now,
            ];
        }

        // 9. Batch Insert into Database
        try {
            DB::transaction(function () use ($aggregated, $locationStats, $rawVisits) {
                
                // A. Save Hourly Stats
                foreach ($aggregated as $row) {
                    $stat = CardHourlyStat::firstOrNew([
                        'card_id' => $row['card_id'], 
                        'date'    => $row['date'], 
                        'hour'    => $row['hour']
                    ]);

                    if ($row['taps'] > 0) {
                        $stat->taps = ($stat->taps ?? 0) + $row['taps'];
                    }
                    if ($row['leads'] != 0) {
                        $currentLeads = $stat->leads ?? 0;
                        $stat->leads = max(0, $currentLeads + $row['leads']);
                    }
                    if (!empty($row['social'])) {
                        $currentSocial = $stat->social_links_stats ?? [];
                        foreach ($row['social'] as $type => $count) {
                            $currentSocial[$type] = ($currentSocial[$type] ?? 0) + $count;
                        }
                        $stat->social_links_stats = $currentSocial;
                    }
                    $stat->save();
                }

                // B. Save Location Stats
                foreach ($locationStats as $row) {
                    $locStat = CardLocationStat::firstOrNew([
                        'card_id' => $row['card_id'],
                        'country' => $row['country'],
                        'city'    => $row['city']
                    ]);
                    $locStat->visit_count = ($locStat->visit_count ?? 0) + $row['count'];
                    $locStat->save();
                }

                // C. Insert Raw Visits (Bulk)
                if (!empty($rawVisits)) {
                    // Chunk insertion to prevent memory overflow
                    foreach (array_chunk($rawVisits, 500) as $chunk) {
                        DB::table('visits')->insert($chunk);
                    }
                }
            });

            // Saved: now the batch can go.
            Redis::del($processingKey);
            $this->info('Success: Stats, Locations, and Visits processed.');

        } catch (\Exception $e) {
            // Batch stays in $processingKey and is retried on the next run.
            \Log::error("Analytics Process Error: " . $e->getMessage());
            $this->error("Error: " . $e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Country and city for an IP, cached for a day so repeat visitors don't trigger
     * another lookup with the external geolocation service.
     *
     * @return array{0: string, 1: string}
     */
    private function locate(?string $ip): array
    {
        $unknown = ['Unknown', 'Unknown'];
        if (! $ip || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $unknown; // local, private or invalid address: nothing to look up
        }

        return Cache::remember("geoip:$ip", now()->addDay(), function () use ($ip, $unknown) {
            try {
                if ($position = Location::get($ip)) {
                    return [$position->countryName ?: 'Unknown', $position->cityName ?: 'Unknown'];
                }
            } catch (\Exception $e) {
                // fall through
            }

            return $unknown;
        });
    }
}