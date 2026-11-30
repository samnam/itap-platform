<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\AnalyticsService;
use App\Models\Card;
use App\Models\ProfileLink; 
use App\Models\CardLocationStat;
use App\Models\CardHourlyStat;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class AnalyticsController extends Controller
{
    protected AnalyticsService $analytics;

    public function __construct(AnalyticsService $analytics)
    {
        $this->analytics = $analytics;
    }

    /**
     * Get Top 5 Locations (Country & City)
     */
    public function getTopLocations($cardId): JsonResponse
    {
        $locations = CardLocationStat::where('card_id', $cardId)
            ->orderByDesc('visit_count')
            ->take(5)
            ->get(['country', 'city', 'visit_count']);

        return response()->json($locations);
    }

    /**
     * Track Interactions (Lead Form Submit OR Social Link Click)
     */
    public function trackInteraction(Request $request, $cardId): JsonResponse
    {
        // 1. Validation
        $request->validate([
            'type'    => 'required|in:lead,social',
            'link_id' => 'required_if:type,social|exists:profile_links,id'
        ]);

        // 2. Find Card (Including Trashed/Deleted ones)
        // بنستخدم find() العادية مع withTrashed عشان نتحكم في الرد
        $card = Card::withTrashed()->find($cardId);

        // 3. Handle Not Found (Invalid ID)
        if (!$card) {
            return response()->json(['message' => 'Card not found'], 404);
        }

        // 4. Handle Inactive/Deleted Cards
        if ($card->trashed() || in_array($card->status, \App\Models\Card::INACTIVE_STATUSES, true)) {
            return response()->json(['message' => 'Interaction ignored: Card is inactive'], 403);
        }

        // 5. Process Logic
        if ($request->type === 'lead') {
            $this->analytics->recordLead($card, $request);

        } elseif ($request->type === 'social') {
            $link = ProfileLink::where('id', $request->link_id)
                        ->where('card_id', $cardId)
                        ->first();
                        
            if (!$link) {
                return response()->json(['message' => 'Link not found or does not belong to this card'], 404);
            }

            $this->analytics->recordSocialClick($link, $request);
        }

        return response()->json(['message' => 'Interaction recorded successfully']);
    }

    /**
     * Get Chart Stats (Day, Week, Month, Year) & Top Links
     * Optimized for Performance
     */
    public function getCardStats(Request $request, $cardId): JsonResponse
    {
        $card = \App\Models\Card::find($cardId);
        if (!$card || !$card->isManageableBy($request->user())) {
            return response()->json(['message' => 'Card not found or access denied'], 404);
        }

        // 1. Validation
        $request->validate([
            'start_date' => 'required|date_format:Y-m-d',
            'end_date'   => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'type'       => 'nullable|in:day,week,month,year'
        ]);

        $start = Carbon::parse($request->start_date)->startOfDay();
        $end   = Carbon::parse($request->end_date)->endOfDay();
        $type  = $request->type ?? 'day';

        // 2. Fetch Data (Single Query)
        $stats = CardHourlyStat::where('card_id', $cardId)
            ->whereBetween('date', [$request->start_date, $request->end_date])
            ->get();

        // 3. Calculate Totals
        $totalLeads = $stats->sum('leads');
        $totalTaps  = $stats->sum('taps');

        // 4. Prepare Chart Data
        $chartLabels = [];
        $tapsData    = [];
        $leadsData   = [];

        // CASE 1: Hourly Breakdown (Single Day)
        if ($request->start_date === $request->end_date) {
            $groupedByHour = $stats->keyBy('hour');

            for ($i = 0; $i < 24; $i++) {
                $time = $start->copy()->setHour($i);
                $chartLabels[] = $time->format('g A');

                $record = $groupedByHour->get($i);
                $tapsData[]  = $record ? $record->taps : 0;
                $leadsData[] = $record ? $record->leads : 0;
            }
        } 
        // CASE 2: Date Ranges
        else {
            if ($type === 'day') {
                $groupedByDate = $stats->groupBy('date');
                $period = CarbonPeriod::create($start, $end);

                foreach ($period as $date) {
                    $dateStr = $date->toDateString();
                    $chartLabels[] = $date->format('d M');

                    $dayRecords = $groupedByDate->get($dateStr, collect());
                    $tapsData[]  = $dayRecords->sum('taps');
                    $leadsData[] = $dayRecords->sum('leads');
                }
            }
            elseif ($type === 'week') {
                $current = $start->copy();
                while ($current <= $end) {
                    $weekStart = $current->copy();
                    $weekEnd   = $current->copy()->addDays(6);
                    if ($weekEnd > $end) $weekEnd = $end;

                    $chartLabels[] = $weekStart->format('d M') . ' - ' . $weekEnd->format('d M');

                    $weekStats = $stats->filter(function ($row) use ($weekStart, $weekEnd) {
                        return Carbon::parse($row->date)->betweenIncluded($weekStart, $weekEnd);
                    });

                    $tapsData[]  = $weekStats->sum('taps');
                    $leadsData[] = $weekStats->sum('leads');
                    $current->addWeek();
                }
            }
            elseif ($type === 'month') {
                $current = $start->copy();
                while ($current <= $end) {
                    $monthStart = $current->copy();
                    $monthEnd   = $current->copy()->endOfMonth();
                    if ($monthEnd > $end) $monthEnd = $end;

                    $chartLabels[] = $monthStart->format('M Y');
                    $targetMonth = $monthStart->format('Y-m');

                    $monthStats = $stats->filter(function ($row) use ($targetMonth) {
                        return str_starts_with($row->date, $targetMonth);
                    });

                    $tapsData[]  = $monthStats->sum('taps');
                    $leadsData[] = $monthStats->sum('leads');

                    $current->addMonth()->startOfMonth();
                    if ($current > $end) break;
                }
            }
            elseif ($type === 'year') {
                $current = $start->copy();
                while ($current <= $end) {
                    $yearVal = $current->year;
                    $chartLabels[] = (string)$yearVal;

                    $yearStats = $stats->filter(function ($row) use ($yearVal) {
                        return str_starts_with($row->date, (string)$yearVal);
                    });

                    $tapsData[]  = $yearStats->sum('taps');
                    $leadsData[] = $yearStats->sum('leads');
                    $current->addYear();
                }
            }
        }

        // 5. Top Social Links Logic (Aggregating JSON Data)
        $socialCounts = [];
        foreach ($stats as $stat) {
            $links = is_array($stat->social_links_stats) 
                ? $stat->social_links_stats 
                : json_decode($stat->social_links_stats ?? '[]', true);

            if ($links) {
                foreach ($links as $platform => $count) {
                    $socialCounts[$platform] = ($socialCounts[$platform] ?? 0) + $count;
                }
            }
        }

        arsort($socialCounts);

        $topLinks = [];
        foreach ($socialCounts as $name => $count) {
            $topLinks[] = ['social_link' => ucfirst($name), 'clicks' => $count];
        }

        return response()->json([
            'total_leads' => $totalLeads,
            'total_taps'  => $totalTaps,
            'chart' => [
                'labels' => $chartLabels,
                'series' => [
                    'taps'  => $tapsData,
                    'leads' => $leadsData
                ]
            ],
            'top_links' => array_slice($topLinks, 0, 5)
        ]);
    }

    /**
     * Get Aggregated Locations
     */
    public function getCardLocations(Request $request, $cardId): JsonResponse
    {
        $card = \App\Models\Card::find($cardId);
        if (!$card || !$card->isManageableBy($request->user())) {
            return response()->json(['message' => 'Card not found or access denied'], 404);
        }

        $stats = CardLocationStat::where('card_id', $cardId)
            ->get(['country', 'city', 'visit_count']);

        $locations = $stats->groupBy('country')
            ->map(function ($cities, $countryName) {
                return [
                    'name'         => $countryName,
                    'total_visits' => $cities->sum('visit_count'),
                    'cities'       => $cities->map(function ($city) {
                        return [
                            'name'  => $city->city,
                            'count' => $city->visit_count
                        ];
                    })->sortByDesc('count')->values()
                ];
            })
            ->sortByDesc('total_visits')
            ->values();

        return response()->json(['locations' => $locations]);
    }
}