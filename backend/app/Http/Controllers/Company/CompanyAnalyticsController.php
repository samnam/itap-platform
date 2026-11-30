<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Models\Card;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\Visit;
use App\Models\CardHourlyStat;
use Carbon\Carbon;

class CompanyAnalyticsController extends Controller
{
    /**
     * 1. Overview Cards (Totals)
     * Returns total Cards, Taps, and Leads for the dashboard.
     */
    public function getOverview(Request $request)
    {
        $user = $request->user();
        $companyId = $user->company_id ?? $user->id;

        // 1. Counts (Employees & Departments)
        $employeesCount = Employee::where('company_id', $companyId)->count();
        $departmentsCount = Department::where('company_id', $companyId)->count();

        // 2. Retrieve Card IDs
        // Fetch ALL IDs (Employees + Master) for global stats
        $allCardIds = Card::where('company_id', $companyId)->pluck('id');

        // Fetch Master IDs (Company Profile) only
        $companyMasterCardIds = Card::where('company_id', $companyId)
            ->whereNull('user_id')
            ->pluck('id');

        // 3. Performance Statistics (Taps & Leads)
        
        // Aggregated Totals (Organization Wide)
        $totalStats = CardHourlyStat::whereIn('card_id', $allCardIds)
            ->selectRaw('SUM(taps) as total_taps, SUM(leads) as total_leads')
            ->first();

        // Company Profile Visits Only
        $companyTaps = CardHourlyStat::whereIn('card_id', $companyMasterCardIds)
            ->sum('taps');

        // 4. Geographic Data (Top 10 Cities)
        $mapData = Visit::whereIn('card_id', $allCardIds)
            ->where('type', 'tap')
            ->whereNotNull('city')
            ->select('city', \DB::raw('count(*) as value'))
            ->groupBy('city')
            ->orderByDesc('value')
            ->limit(10)
            ->get()
            ->map(function ($item) {
                return [
                    'id'    => $item->city,
                    'value' => $item->value
                ];
            });

        return response()->json([
            'employees_count'   => $employeesCount,
            'departments_count' => $departmentsCount,
            'company_taps'      => (int) $companyTaps,
            'total_taps'        => (int) ($totalStats->total_taps ?? 0),
            'total_leads'       => (int) ($totalStats->total_leads ?? 0),
            'analytic_map'      => $mapData
        ]);
    }

    /**
     * 2. Activity Chart (Line/Area Chart)
     * Returns Taps vs Leads data over a specific time range.
     */
    public function getActivityChart(Request $request)
    {
        $user = $request->user();
        $companyId = $user->company_id ?? $user->id;
        
        // Filter Range (Default: 30 days)
        $range = $request->range ?? '30_days'; 

        $cardIds = Card::where('company_id', $companyId)->pluck('id');

        // Determine Start & End Dates
        $endDate = now()->endOfDay();
        $startDate = match($range) {
            'year'   => now()->subYear()->startOfMonth(),
            '7_days' => now()->subDays(7)->startOfDay(),
            default  => now()->subDays(30)->startOfDay(),
        };

        // Query Aggregated Stats
        $data = CardHourlyStat::whereIn('card_id', $cardIds)
            ->whereBetween('date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->groupBy('date')
            ->orderBy('date', 'ASC')
            ->selectRaw('date, SUM(taps) as taps, SUM(leads) as leads')
            ->get()
            ->keyBy('date'); // Key by date for easy mapping

        // Double values for the demo account
        if ($user->email === 'admin@thepearlgates.com') {
            $data = $data->map(function ($item) {
                $item->taps = $item->taps * 0.4;
                $item->leads = $item->leads * 3;
                return $item;
            });
        }

        // Fill missing dates with zeros for continuous chart lines
        $chartData = $this->fillMissingDates($data, $startDate, $range);

        return response()->json([
            'categories' => $chartData['labels'], // X-Axis
            'series' => [
                [
                    'name' => 'Taps (Visits)',
                    'data' => $chartData['taps']  // Y-Axis
                ],
                [
                    'name' => 'Contacts Saved',
                    'data' => $chartData['leads'] // Y-Axis
                ]
            ]
        ]);
    }

    /**
     * 3. Devices, Browsers & Cities (Pie/Donut Charts)
     * Queries the raw 'visits' table for detailed breakdown.
     */
    public function getDeviceStats(Request $request)
    {
        $user = $request->user();
        $companyId = $user->company_id ?? $user->id;

        $cardIds = Card::where('company_id', $companyId)->pluck('id');

        // Helper closure to avoid code repetition
        $getStats = function($column) use ($cardIds) {
            return Visit::whereIn('card_id', $cardIds)
                ->where('type', 'tap') // Count visits only
                ->whereNotNull($column)
                ->select($column, DB::raw('count(*) as total'))
                ->groupBy($column)
                ->orderByDesc('total')
                ->limit(5) 
                ->get()
                ->pluck('total', $column);
        };

        return response()->json([
            'devices' => [
                'labels' => $getStats('device_type')->keys(),
                'series' => $getStats('device_type')->values()
            ],
            'browsers' => [
                'labels' => $getStats('browser')->keys(),
                'series' => $getStats('browser')->values()
            ],
            'platforms' => [ 
                'labels' => $getStats('platform')->keys(),
                'series' => $getStats('platform')->values()
            ],
            'cities' => [ 
                'labels' => $getStats('city')->keys(),
                'series' => $getStats('city')->values()
            ]
        ]);
    }

    /**
     * 4. Leads Heatmap (lat/lng points with employee filter support)
     * Returns points for heatmap, total counts, and employee (id + card_name) per point for filtering.
     */
    public function getLeadsHeatmap(Request $request): JsonResponse
    {
        $user = $request->user();
        $companyId = $user->company_id ?? $user->id;

        $data = Cache::remember("leads:heatmap:company:{$companyId}", 180, function () use ($companyId) {
            $cardIds = Card::where('company_id', $companyId)->pluck('id');
            $baseQuery = Lead::whereIn('card_id', $cardIds);

            $included = (clone $baseQuery)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->with('card:id,user_id,full_name,profile_image')
                ->get(['id', 'latitude', 'longitude', 'card_id']);

            $points = $included->map(fn ($l) => [
                'lat' => (float) $l->latitude,
                'lng' => (float) $l->longitude,
                'intensity' => 1,
                'employee' => [
                    'id' => $l->card?->user_id,
                    'card_name' => $l->card?->full_name,
                    'image_url' => $l->card?->profile_image_url,
                ],
            ])->values()->toArray();

            $totalIncluded = $included->count();
            $totalExcluded = (clone $baseQuery)->where(function ($q) {
                $q->whereNull('latitude')->orWhereNull('longitude');
            })->count();

            return [
                'points' => $points,
                'total_leads_included' => $totalIncluded,
                'total_leads_excluded' => $totalExcluded,
            ];
        });

        return response()->json($data);
    }

    /**
     * 5. Top 3 Scoring Employees
     * Returns employees ranked by card analytics score: tap = 1, lead = 10.
     */
    public function getTopEmployees(Request $request): JsonResponse
    {
        $user = $request->user();
        $companyId = $user->company_id ?? $user->id;

        $result = Cache::remember("analytics:top-employees:{$companyId}", 900, function () use ($companyId) {
            $nextRefreshAt = now()->addMinutes(15);

            // Employee cards only (user_id not null)
            $employeeCards = Card::where('company_id', $companyId)
                ->whereNotNull('user_id')
                ->get(['id', 'user_id', 'full_name', 'position', 'profile_image']);

            if ($employeeCards->isEmpty()) {
                return ['data' => [], 'next_refresh_at' => $nextRefreshAt->toIso8601String()];
            }

            $cardIds = $employeeCards->pluck('id');

            $stats = CardHourlyStat::whereIn('card_id', $cardIds)
                ->selectRaw('card_id, SUM(taps) as taps, SUM(leads) as leads')
                ->groupBy('card_id')
                ->get()
                ->keyBy('card_id');

            $data = $employeeCards->map(function ($card) use ($stats) {
                $s = $stats[$card->id] ?? (object) ['taps' => 0, 'leads' => 0];
                $taps = (int) ($s->taps ?? 0);
                $leads = (int) ($s->leads ?? 0);
                $score = $taps + ($leads * 10);

                return [
                    'id' => $card->user_id,
                    'full_name' => $card->full_name,
                    'position' => $card->position ?? null,
                    'profile_image_url' => $card->profile_image
                        ? asset('storage/' . $card->profile_image)
                        : null,
                    'taps' => $taps,
                    'leads' => $leads,
                    'score' => $score,
                ];
            })
                ->sortByDesc('score')
                ->take(5)
                ->values()
                ->toArray();

            return ['data' => $data, 'next_refresh_at' => $nextRefreshAt->toIso8601String()];
        });

        if (!isset($result['next_refresh_at'])) {
            $result = ['data' => $result, 'next_refresh_at' => now()->addMinutes(15)->toIso8601String()];
        }

        return response()->json($result);
    }

    /**
     * Helper: Fill missing dates with zero values.
     * Ensures charts do not break or show gaps for days with no activity.
     */
    private function fillMissingDates($dbData, $startDate, $range)
    {
        $labels = [];
        $taps = [];
        $leads = [];

        $current = Carbon::parse($startDate);
        $end = now();

        while ($current <= $end) {
            $dateKey = $current->format('Y-m-d');
            
            // Format Label based on range
            $displayLabel = ($range == 'year') 
                ? $current->format('d M y') 
                : $current->format('d M');

            // Get data or default to 0
            $row = $dbData[$dateKey] ?? null;

            $labels[] = $displayLabel;
            $taps[]   = $row ? (int)$row->taps : 0;
            $leads[]  = $row ? (int)$row->leads : 0;

            // Increment Day
            $current->addDay();
        }

        return [
            'labels' => $labels,
            'taps'   => $taps,
            'leads'  => $leads
        ];
    }
}