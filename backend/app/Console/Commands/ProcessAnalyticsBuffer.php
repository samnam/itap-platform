<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;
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
        
        // 1. Check Queue Size
        $count = Redis::llen($redisKey);
        if ($count == 0) return;

        $this->info("Processing {$count} records...");
        
        // 2. Fetch & Clear Queue
        $logs = Redis::lrange($redisKey, 0, -1);
        Redis::del($redisKey);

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
            
            // Hardcoded IP for local testing
            if ($ip == '127.0.0.1') $ip = '156.216.61.143'; 

            $country = 'Unknown';
            $city = 'Unknown';
            $meta = $log['meta'] ?? []; 

            if ($ip && $ip !== '127.0.0.1') {
                try {
                    if ($position = Location::get($ip)) {
                        $country = $position->countryName ?? 'Unknown';
                        $city    = $position->cityName ?? 'Unknown';
                    }
                } catch (\Exception $e) {}
            }
            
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

            $this->info('Success: Stats, Locations, and Visits processed.');

        } catch (\Exception $e) {
            \Log::error("Analytics Process Error: " . $e->getMessage());
            $this->error("Error: " . $e->getMessage());
        }
    }
}