<?php

namespace App\Http\Controllers\Api\Company;

use App\Models\CardEvent;
use App\Models\Lead;
use App\Support\Storage;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Company analytics. Response shapes follow what the legacy dashboard parses:
 * overview {employees_count, departments_count, company_taps, total_taps, total_leads, analytic_map}
 * activity {categories, series[{name, data}]}, devices {devices|browsers|platforms|cities: {labels, series}},
 * leads-heatmap {data: {points[{lat,lng,intensity}], total_leads_included, total_leads_excluded}},
 * top-employees {data: [...], next_refresh_at}.
 */
class AnalyticsController extends CompanyController
{
    /** Interactions that count as a "tap" (NFC tap or QR/link open of a profile). */
    private const TAP_EVENTS = ['tap', 'view'];

    public function overview(Request $request): JsonResponse
    {
        $company = $this->company($request);
        $taps = CardEvent::where('company_id', $company->id)->whereIn('event', self::TAP_EVENTS);

        return response()->json([
            'employees_count' => $company->employees()->count(),
            'departments_count' => $company->departments()->count(),
            // Taps on the company profile itself (no individual card), vs. all taps across the team.
            'company_taps' => (clone $taps)->whereNull('card_id')->count(),
            'total_taps' => (clone $taps)->count(),
            'total_leads' => Lead::where('company_id', $company->id)->count(),
            // Taps by country, for the "users by region" map.
            'analytic_map' => (clone $taps)->whereNotNull('country')
                ->select('country', DB::raw('COUNT(*) as count'))->groupBy('country')->orderByDesc('count')->get()
                ->map(fn ($r) => ['country' => $r->country, 'count' => (int) $r->count]),
        ]);
    }

    /** GET /api/company/analytics/activity?days=30: daily taps and leads. */
    public function activity(Request $request): JsonResponse
    {
        $company = $this->company($request);
        $days = min(max($request->integer('days', 30), 7), 365);
        $from = CarbonImmutable::today()->subDays($days - 1);
        $dates = collect(range(0, $days - 1))->map(fn ($i) => $from->addDays($i)->toDateString());

        $daily = fn ($query) => $query->where('created_at', '>=', $from)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')->groupBy('d')->pluck('c', 'd');

        $taps = $daily(CardEvent::where('company_id', $company->id)->whereIn('event', self::TAP_EVENTS));
        $leads = $daily(Lead::where('company_id', $company->id));

        return response()->json([
            'categories' => $dates->values(),
            'series' => [
                ['name' => 'Taps', 'data' => $dates->map(fn ($d) => (int) ($taps[$d] ?? 0))->values()],
                ['name' => 'Leads', 'data' => $dates->map(fn ($d) => (int) ($leads[$d] ?? 0))->values()],
            ],
        ]);
    }

    public function devices(Request $request): JsonResponse
    {
        $base = CardEvent::where('company_id', $this->company($request)->id)->whereIn('event', self::TAP_EVENTS);
        $breakdown = function (string $column) use ($base): array {
            $rows = (clone $base)->whereNotNull($column)->select($column.' as label', DB::raw('COUNT(*) as c'))
                ->groupBy($column)->orderByDesc('c')->limit(8)->get();

            return ['labels' => $rows->pluck('label')->values(), 'series' => $rows->pluck('c')->map(fn ($c) => (int) $c)->values()];
        };

        return response()->json([
            'devices' => $breakdown('device'),
            'browsers' => $breakdown('browser'),
            'platforms' => $breakdown('platform'),
            'cities' => $breakdown('city'),
        ]);
    }

    /** Leads with coordinates, bucketed to ~1 km so individual locations aren't exposed. */
    public function leadsHeatmap(Request $request): JsonResponse
    {
        $leads = Lead::where('company_id', $this->company($request)->id);
        $located = (clone $leads)->whereNotNull('lat')->whereNotNull('lng')->get(['lat', 'lng']);

        $points = $located->groupBy(fn ($l) => round($l->lat, 2).'_'.round($l->lng, 2))
            ->map(fn (Collection $g) => ['lat' => round($g->first()->lat, 2), 'lng' => round($g->first()->lng, 2), 'intensity' => $g->count()])
            ->values();

        return response()->json(['success' => true, 'data' => [
            'points' => $points,
            'total_leads_included' => $located->count(),
            'total_leads_excluded' => (clone $leads)->count() - $located->count(),
        ]]);
    }

    /** Team leaderboard (this month), cached for an hour; `next_refresh_at` tells the UI when it updates. */
    public function topEmployees(Request $request): JsonResponse
    {
        $company = $this->company($request);
        $key = "company:{$company->id}:top-employees";
        $ttl = now()->addHour()->startOfHour();

        $payload = Cache::remember($key, $ttl, function () use ($company, $ttl) {
            $since = now()->startOfMonth();
            $taps = CardEvent::where('company_id', $company->id)->whereIn('event', self::TAP_EVENTS)->where('created_at', '>=', $since)
                ->whereNotNull('user_id')->selectRaw('user_id, COUNT(*) as c')->groupBy('user_id')->pluck('c', 'user_id');
            $leads = Lead::where('company_id', $company->id)->where('created_at', '>=', $since)
                ->whereNotNull('user_id')->selectRaw('user_id, COUNT(*) as c')->groupBy('user_id')->pluck('c', 'user_id');

            $rows = $company->employees()->with('user:id,fName,lName,profile_image')->get()
                ->map(fn ($e) => [
                    'employee_id' => $e->id,
                    'user_id' => $e->user_id,
                    'name' => trim(($e->user->fName ?? '').' '.($e->user->lName ?? '')),
                    'position' => $e->position,
                    'profile_image' => Storage::url($e->user->profile_image),
                    'taps' => (int) ($taps[$e->user_id] ?? 0),
                    'leads' => (int) ($leads[$e->user_id] ?? 0),
                ])
                // Leads weigh more than taps: a lead is a real connection.
                ->map(fn ($r) => $r + ['score' => $r['taps'] + 5 * $r['leads']])
                ->filter(fn ($r) => $r['score'] > 0)
                ->sortByDesc('score')->take(10)->values()
                ->map(fn ($r, $i) => $r + ['rank' => $i + 1]);

            return ['data' => $rows, 'next_refresh_at' => $ttl->toISOString()];
        });

        return response()->json(['success' => true] + $payload);
    }
}
