<?php

namespace App\Services\SuperAdmin;

use App\Models\Card;
use App\Models\CardHourlyStat;
use App\Models\CardLocationStat;
use App\Models\Company;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FakeAnalyticsService
{
    /**
     * Editable config: goals are numeric targets; all distributions use % (0-100).
     */
    private const DEFAULT_CONFIG = [
        'goals' => [
            'total_taps'  => 1500,
            'total_leads' => 80,
        ],
        'min_per_day' => [
            'taps'  => 20,
            'leads' => 8,
        ],
        'leads_percent_of_taps' => 5.0,

        'device_types' => [
            'Mobile'  => 58,
            'Desktop' => 35,
            'Tablet'  => 7,
        ],
        'platforms' => [
            'iOS'     => 38,
            'Android' => 28,
            'Windows' => 30,
            'macOS'   => 2,
            'Linux'   => 0,
        ],
        'browsers' => [
            'Chrome'  => 45,
            'Safari'  => 28,
            'Firefox' => 2,
            'Edge'    => 30,
            'Opera'   => 1,
        ],
        'locations' => [
            'Doha'       => 85,
            'Dubai'      => 3,
            'Riyadh'     => 2,
            'Abu Dhabi'  => 2,
            'Kuwait City'=> 1,
            'Manama'     => 1,
            'Muscat'     => 1,
        ],
        'city_to_country' => [
            'Doha'       => 'Qatar',
            'Dubai'      => 'United Arab Emirates',
            'Riyadh'     => 'Saudi Arabia',
            'Abu Dhabi'  => 'United Arab Emirates',
            'Kuwait City'=> 'Kuwait',
            'Manama'     => 'Bahrain',
            'Muscat'     => 'Oman',
        ],
        'social_links' => [
            'linkedin'   => 25,
            'whatsapp'   => 22,
            'instagram'  => 18,
            'website'    => 12,
            'facebook'   => 10,
            'youtube'    => 8,
            'other'      => 5,
        ],
        'hourly_weight' => [
            0 => 2, 1 => 2, 2 => 1, 3 => 1, 4 => 1, 5 => 2, 6 => 3, 7 => 5,
            8 => 8, 9 => 10, 10 => 12, 11 => 11, 12 => 12, 13 => 10, 14 => 11, 15 => 10, 16 => 9, 17 => 8, 18 => 6,
            19 => 5, 20 => 4, 21 => 4, 22 => 3, 23 => 2,
        ],
        'weekday_vs_weekend' => ['weekday' => 75, 'weekend' => 25],
        'card_distribution' => [60, 30, 10],
        'spike' => [
            'hot_day_chance'      => 0.08,
            'hot_day_range'       => [2.2, 4.8],
            'quiet_day_chance'    => 0.14,
            'quiet_day_range'     => [0.12, 0.42],
            'normal_log_sigma'    => 0.38,
            'hour_jitter_sigma'   => 0.28,
            'card_factor_range'   => [0.82, 1.18],
            'lead_rate_jitter'    => [0.55, 1.65],
        ],
    ];

    public function createFromRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'days' => ['sometimes', 'integer', 'min:1', 'max:365'],
            'clear' => ['sometimes', 'boolean'],
        ]);

        $company = Company::find($validated['company_id']);
        if ($company === null) {
            return response()->json(['message' => 'Company not found.'], 404);
        }

        try {
            $result = $this->generateForCompany(
                $company,
                (int) ($validated['days'] ?? 30),
                (bool) ($validated['clear'] ?? false),
            );
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => "Generated fake analytics for company '{$company->name}'.",
            ...$result,
        ], 201);
    }

    public function resolveCompanyByEmail(string $email): ?Company
    {
        $email = strtolower(trim($email));
        $company = Company::where('email', $email)->first();
        if ($company === null) {
            $user = User::where('email', $email)->first();
            if ($user !== null && $user->company_id) {
                $company = Company::find($user->company_id);
            }
        }

        return $company;
    }

    /**
     * @return array{
     *     company_id: int,
     *     company_name: string,
     *     days: int,
     *     cards_count: int,
     *     cleared: bool,
     *     hourly_stat_slots: int,
     *     visits_created: int,
     *     location_records: int
     * }
     */
    public function generateForCompany(Company $company, int $days = 30, bool $clear = false): array
    {
        $cards = Card::where('company_id', $company->id)->get();
        if ($cards->isEmpty()) {
            throw new RuntimeException("No cards found for company: {$company->name}");
        }

        $cardIds = $cards->pluck('id')->toArray();

        if ($clear) {
            $this->clearExistingStats($cardIds);
        }

        $config = self::DEFAULT_CONFIG;
        $totalTapsGoal = $config['goals']['total_taps'];
        $leadsPercent = $config['leads_percent_of_taps'];

        $endDate = now()->endOfDay();
        $startDate = now()->subDays($days)->startOfDay();

        $cardWeights = $this->computeCardWeights($cards->count(), $config['card_distribution']);
        $hourlyWeights = $config['hourly_weight'];

        $weekdayWeight = $config['weekday_vs_weekend']['weekday'] / 100;
        $weekendWeight = $config['weekday_vs_weekend']['weekend'] / 100;

        $dayWeights = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $dayWeights[$current->format('Y-m-d')] = $this->isWeekend($current) ? $weekendWeight : $weekdayWeight;
            $current->addDay();
        }

        $dayMultipliers = $this->buildDayMultipliers(array_keys($dayWeights), $config);
        $dayLeadRates = $this->buildDayLeadRates(array_keys($dayWeights), $config);
        $totalWeightedDays = 0.0;
        foreach ($dayWeights as $dateStr => $baseWeight) {
            $totalWeightedDays += $baseWeight * ($dayMultipliers[$dateStr] ?? 1.0);
        }

        $aggregated = [];
        $visitsToInsert = [];
        $locationAggregated = [];

        foreach ($cards as $cardIndex => $card) {
            $cardWeight = $cardWeights[$cardIndex] ?? (1 / $cards->count());
            $cardFactor = $this->randomInRange(
                $config['spike']['card_factor_range'][0],
                $config['spike']['card_factor_range'][1]
            );
            $current = $startDate->copy();

            while ($current <= $endDate) {
                $dateStr = $current->format('Y-m-d');
                $dayWeight = $dayWeights[$dateStr] ?? 1;
                $dayMultiplier = $dayMultipliers[$dateStr] ?? 1.0;
                $dayLeadRate = $dayLeadRates[$dateStr] ?? 1.0;

                $dayTaps = (int) round(
                    $totalTapsGoal
                    * $cardWeight
                    * $cardFactor
                    * ($dayWeight * $dayMultiplier)
                    / max($totalWeightedDays, 1.0)
                );

                if ($dayTaps <= 0) {
                    $current->addDay();
                    continue;
                }

                $hourCounts = $this->splitCountAcrossHours(
                    $dayTaps,
                    $hourlyWeights,
                    $config['spike']['hour_jitter_sigma']
                );

                foreach ($hourCounts as $hour => $baseTaps) {
                    if ($baseTaps <= 0) {
                        continue;
                    }

                    $leadsForSlot = $this->randomLeadCount($baseTaps, $leadsPercent, $dayLeadRate);
                    $socialStats = $this->distributeSocialClicks($baseTaps, $config['social_links']);

                    $key = "{$card->id}_{$dateStr}_{$hour}";
                    $aggregated[$key] = [
                        'card_id' => $card->id,
                        'date' => $dateStr,
                        'hour' => $hour,
                        'taps' => $baseTaps,
                        'leads' => $leadsForSlot,
                        'social' => $socialStats,
                    ];

                    $tapOnlyCount = $baseTaps - $leadsForSlot;
                    for ($i = 0; $i < $tapOnlyCount; $i++) {
                        [$deviceType, $platform, $browser, $city, $country] = $this->randomVisitDimensions($config);
                        $visitsToInsert[] = $this->buildVisitRow($card, $dateStr, $hour, 'tap', $deviceType, $platform, $browser, $city, $country);
                        $locKey = "{$card->id}_{$country}_{$city}";
                        if (!isset($locationAggregated[$locKey])) {
                            $locationAggregated[$locKey] = ['card_id' => $card->id, 'country' => $country, 'city' => $city, 'count' => 0];
                        }
                        $locationAggregated[$locKey]['count']++;
                    }
                    for ($i = 0; $i < $leadsForSlot; $i++) {
                        [$deviceType, $platform, $browser, $city, $country] = $this->randomVisitDimensions($config);
                        $visitsToInsert[] = $this->buildVisitRow($card, $dateStr, $hour, 'lead', $deviceType, $platform, $browser, $city, $country);
                        $locKey = "{$card->id}_{$country}_{$city}";
                        if (!isset($locationAggregated[$locKey])) {
                            $locationAggregated[$locKey] = ['card_id' => $card->id, 'country' => $country, 'city' => $city, 'count' => 0];
                        }
                        $locationAggregated[$locKey]['count']++;
                    }
                }
                $current->addDay();
            }
        }

        // Ensure no day has all zeros: add minimum fake taps/leads per day
        [$aggregated, $extraVisits, $extraLocations] = $this->ensureMinimumPerDay(
            $aggregated, $cards, $startDate, $endDate, $config
        );
        $visitsToInsert = array_merge($visitsToInsert, $extraVisits);
        foreach ($extraLocations as $locKey => $row) {
            if (isset($locationAggregated[$locKey])) {
                $locationAggregated[$locKey]['count'] += $row['count'];
            } else {
                $locationAggregated[$locKey] = $row;
            }
        }

        DB::transaction(function () use ($aggregated, $visitsToInsert, $locationAggregated) {
            foreach ($aggregated as $row) {
                $stat = CardHourlyStat::firstOrNew([
                    'card_id' => $row['card_id'],
                    'date'    => $row['date'],
                    'hour'    => $row['hour'],
                ]);
                $stat->taps = ($stat->taps ?? 0) + $row['taps'];
                $stat->leads = ($stat->leads ?? 0) + $row['leads'];
                $currentSocial = $stat->social_links_stats ?? [];
                foreach ($row['social'] as $type => $count) {
                    $currentSocial[$type] = ($currentSocial[$type] ?? 0) + $count;
                }
                $stat->social_links_stats = $currentSocial;
                $stat->save();
            }

            foreach (array_chunk($visitsToInsert, 500) as $chunk) {
                DB::table('visits')->insert($chunk);
            }

            foreach ($locationAggregated as $row) {
                $locStat = CardLocationStat::firstOrNew([
                    'card_id' => $row['card_id'],
                    'country' => $row['country'],
                    'city'    => $row['city'],
                ]);
                $locStat->visit_count = ($locStat->visit_count ?? 0) + $row['count'];
                $locStat->save();
            }
        });

        return [
            'company_id' => $company->id,
            'company_name' => $company->name,
            'days' => $days,
            'cards_count' => $cards->count(),
            'cleared' => $clear,
            'hourly_stat_slots' => count($aggregated),
            'visits_created' => count($visitsToInsert),
            'location_records' => count($locationAggregated),
        ];
    }

    private function clearExistingStats(array $cardIds): void
    {
        CardHourlyStat::whereIn('card_id', $cardIds)->delete();
        DB::table('visits')->whereIn('card_id', $cardIds)->delete();
        CardLocationStat::whereIn('card_id', $cardIds)->delete();
    }

    /**
     * Ensure every day in range has at least min taps and leads (no all-zero days).
     */
    private function ensureMinimumPerDay(
        array $aggregated,
        Collection $cards,
        Carbon $startDate,
        Carbon $endDate,
        array $config
    ): array {
        $minTaps = $config['min_per_day']['taps'] ?? 5;
        $minLeads = $config['min_per_day']['leads'] ?? 1;
        $extraVisits = [];
        $extraLocations = [];
        $city = $this->weightedRandom($config['locations']);
        $country = $config['city_to_country'][$city] ?? 'Unknown';

        $current = $startDate->copy();
        while ($current <= $endDate) {
            $dateStr = $current->format('Y-m-d');
            $dayTaps = 0;
            $dayLeads = 0;
            foreach ($aggregated as $key => $row) {
                if (str_contains($key, "_{$dateStr}_")) {
                    $dayTaps += $row['taps'];
                    $dayLeads += $row['leads'];
                }
            }

            if ($dayTaps < $minTaps || $dayLeads < $minLeads) {
                $card = $cards->random();
                $hour = $this->pickWeightedHour($config['hourly_weight']);
                $key = "{$card->id}_{$dateStr}_{$hour}";
                $addTaps = max(0, $minTaps - $dayTaps);
                $addLeads = max(0, $minLeads - $dayLeads);
                $addLeads = min($addLeads, $addTaps);

                if (!isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'card_id' => $card->id,
                        'date'    => $dateStr,
                        'hour'    => $hour,
                        'taps'    => 0,
                        'leads'   => 0,
                        'social'  => [],
                    ];
                }
                $aggregated[$key]['taps'] += $addTaps;
                $aggregated[$key]['leads'] += $addLeads;
                $aggregated[$key]['social'] = $aggregated[$key]['social'] ?? [];
                $socialStats = $this->distributeSocialClicks($addTaps, $config['social_links']);
                foreach ($socialStats as $type => $count) {
                    $aggregated[$key]['social'][$type] = ($aggregated[$key]['social'][$type] ?? 0) + $count;
                }

                $tapOnlyCount = $addTaps - $addLeads;
                for ($i = 0; $i < $tapOnlyCount; $i++) {
                    [$deviceType, $platform, $browser, $pickCity, $pickCountry] = $this->randomVisitDimensions($config);
                    $extraVisits[] = $this->buildVisitRow($card, $dateStr, $hour, 'tap', $deviceType, $platform, $browser, $pickCity, $pickCountry);
                }
                for ($i = 0; $i < $addLeads; $i++) {
                    [$deviceType, $platform, $browser, $pickCity, $pickCountry] = $this->randomVisitDimensions($config);
                    $extraVisits[] = $this->buildVisitRow($card, $dateStr, $hour, 'lead', $deviceType, $platform, $browser, $pickCity, $pickCountry);
                }

                $locKey = "{$card->id}_{$country}_{$city}";
                if (!isset($extraLocations[$locKey])) {
                    $extraLocations[$locKey] = ['card_id' => $card->id, 'country' => $country, 'city' => $city, 'count' => 0];
                }
                $extraLocations[$locKey]['count'] += $addTaps;
            }
            $current->addDay();
        }

        return [$aggregated, $extraVisits, $extraLocations];
    }

    private function computeCardWeights(int $cardCount, array $distribution): array
    {
        $values = array_values($distribution);
        $used = array_pad(array_slice($values, 0, $cardCount), $cardCount, 0);
        $remainder = $cardCount - count($values);
        if ($remainder > 0) {
            $extra = 100 - array_sum($values);
            $perExtra = $extra > 0 ? $extra / $remainder : 0;
            for ($i = count($values); $i < $cardCount; $i++) {
                $used[$i] = $perExtra;
            }
        }
        $total = array_sum($used);
        if ($total <= 0) {
            return array_fill(0, $cardCount, 1 / $cardCount);
        }
        return array_map(fn ($v) => $v / $total, $used);
    }

    private function weightedRandom(array $weights): string
    {
        $weights = array_map(fn ($v) => is_string($v) ? (float) rtrim($v, '%') : (float) $v, $weights);
        $total = array_sum($weights);
        if ($total <= 0) {
            return (string) array_key_first($weights);
        }
        $r = mt_rand(1, (int) round($total * 1000)) / 1000;
        foreach ($weights as $key => $w) {
            $r -= $w;
            if ($r <= 0) {
                return (string) $key;
            }
        }
        return (string) array_key_last($weights);
    }

    /**
     * Per-day multipliers: occasional hot/quiet days plus log-normal noise on normal days.
     *
     * @param  list<string>  $dates
     * @return array<string, float>
     */
    private function buildDayMultipliers(array $dates, array $config): array
    {
        $spike = $config['spike'];
        $hotChance = $spike['hot_day_chance'];
        $quietChance = $spike['quiet_day_chance'];
        $multipliers = [];

        foreach ($dates as $date) {
            $roll = mt_rand() / mt_getrandmax();
            if ($roll < $hotChance) {
                $multipliers[$date] = $this->randomInRange($spike['hot_day_range'][0], $spike['hot_day_range'][1]);
            } elseif ($roll < $hotChance + $quietChance) {
                $multipliers[$date] = $this->randomInRange($spike['quiet_day_range'][0], $spike['quiet_day_range'][1]);
            } else {
                $multipliers[$date] = exp($this->gaussianRandom() * $spike['normal_log_sigma']);
                $multipliers[$date] = max(0.55, min(1.85, $multipliers[$date]));
            }
        }

        return $multipliers;
    }

    /**
     * @param  list<string>  $dates
     * @return array<string, float>
     */
    private function buildDayLeadRates(array $dates, array $config): array
    {
        [$min, $max] = $config['spike']['lead_rate_jitter'];
        $rates = [];
        foreach ($dates as $date) {
            $rates[$date] = $this->randomInRange($min, $max);
        }

        return $rates;
    }

    /**
     * Split a daily tap budget across hours using profile weights + log-normal jitter.
     *
     * @param  array<int, int|float>  $hourlyWeights
     * @return array<int, int>
     */
    private function splitCountAcrossHours(int $total, array $hourlyWeights, float $jitterSigma): array
    {
        if ($total <= 0) {
            return [];
        }

        $noisyWeights = [];
        foreach ($hourlyWeights as $hour => $weight) {
            $noise = exp($this->gaussianRandom() * $jitterSigma);
            $noisyWeights[$hour] = max(0.01, (float) $weight * $noise);
        }

        $weightSum = array_sum($noisyWeights);
        $counts = [];
        $fractions = [];
        $allocated = 0;

        foreach ($noisyWeights as $hour => $weight) {
            $exact = $total * $weight / $weightSum;
            $counts[$hour] = (int) floor($exact);
            $allocated += $counts[$hour];
            $fractions[$hour] = $exact - $counts[$hour];
        }

        $remainder = $total - $allocated;
        arsort($fractions);
        foreach (array_keys($fractions) as $hour) {
            if ($remainder <= 0) {
                break;
            }
            $counts[$hour]++;
            $remainder--;
        }

        return array_filter($counts, fn (int $count): bool => $count > 0);
    }

    private function randomLeadCount(int $taps, float $basePercent, float $dayRateFactor): int
    {
        if ($taps <= 0) {
            return 0;
        }

        $effectiveRate = ($basePercent / 100) * $dayRateFactor;
        $mean = $taps * $effectiveRate;
        $variance = max(1.0, $mean * (1 - min(0.95, $effectiveRate)));
        $leads = (int) round($mean + $this->gaussianRandom() * sqrt($variance));

        return max(0, min($taps, $leads));
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string, 4: string}
     */
    private function randomVisitDimensions(array $config): array
    {
        $city = $this->weightedRandom($config['locations']);

        return [
            $this->weightedRandom($config['device_types']),
            $this->weightedRandom($config['platforms']),
            $this->weightedRandom($config['browsers']),
            $city,
            $config['city_to_country'][$city] ?? 'Unknown',
        ];
    }

    private function pickWeightedHour(array $hourlyWeights): int
    {
        $hour = (int) $this->weightedRandom($hourlyWeights);

        return max(0, min(23, $hour));
    }

    private function randomInRange(float $min, float $max): float
    {
        return $min + (mt_rand() / mt_getrandmax()) * ($max - $min);
    }

    private function gaussianRandom(): float
    {
        static $spare = null;

        if ($spare !== null) {
            $value = $spare;
            $spare = null;

            return $value;
        }

        $u = max(1e-10, mt_rand() / mt_getrandmax());
        $v = mt_rand() / mt_getrandmax();
        $mag = sqrt(-2 * log($u));
        $spare = $mag * cos(2 * M_PI * $v);

        return $mag * sin(2 * M_PI * $v);
    }

    private function isWeekend(Carbon $date): bool
    {
        $d = $date->dayOfWeek;
        return $d === 0 || $d === 6;
    }

    private function distributeSocialClicks(int $taps, array $socialPercentages): array
    {
        if ($taps <= 0) {
            return [];
        }

        $jittered = [];
        foreach ($socialPercentages as $type => $pct) {
            $jittered[$type] = max(0.01, (float) $pct * exp($this->gaussianRandom() * 0.2));
        }

        return $this->distributeProportional($taps, $jittered);
    }

    /**
     * Largest-remainder allocation with per-bucket jitter (sums exactly to $total).
     *
     * @param  array<string, float|int>  $weights
     * @return array<string, int>
     */
    private function distributeProportional(int $total, array $weights): array
    {
        $sum = array_sum($weights);
        if ($sum <= 0 || $total <= 0) {
            return [];
        }

        $result = [];
        $fractions = [];
        $allocated = 0;

        foreach ($weights as $key => $weight) {
            $exact = $total * ((float) $weight / $sum);
            $result[$key] = (int) floor($exact);
            $allocated += $result[$key];
            $fractions[$key] = $exact - $result[$key];
        }

        $remainder = $total - $allocated;
        arsort($fractions);
        foreach (array_keys($fractions) as $key) {
            if ($remainder <= 0) {
                break;
            }
            $result[$key]++;
            $remainder--;
        }

        return array_filter($result, fn (int $count): bool => $count > 0);
    }

    private function buildVisitRow($card, string $dateStr, int $hour, string $type, string $deviceType, string $platform, string $browser, string $city, string $country): array
    {
        $minute = (int) round(pow(mt_rand() / mt_getrandmax(), 1.6) * 59);
        $created = Carbon::parse($dateStr)->setHour($hour)->setMinute($minute)->setSecond(mt_rand(0, 59));
        $now = now();
        return [
            'card_id'     => $card->id,
            'user_id'     => $card->user_id,
            'company_id'  => $card->company_id,
            'type'        => $type,
            'device_type' => $deviceType,
            'platform'    => $platform,
            'browser'     => $browser,
            'city'        => $city,
            'country'     => $country,
            'ip_address'  => null,
            'meta'        => null,
            'created_at'  => $created,
            'updated_at'  => $now,
        ];
    }

}
