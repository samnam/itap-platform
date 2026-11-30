<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Card;
use App\Models\CardHourlyStat;
use App\Models\CardLocationStat;
use Illuminate\Support\Facades\DB;

class CompanyStatisticsController extends Controller
{
    /**
     * Get statistics for a specific card owned by the company.
     */
    public function getCardStats(Request $request, $card_number): JsonResponse
    {
        $company = $this->currentCompany($request);

        // 1. Verify card ownership
        $card = Card::where('card_number', $card_number)
            ->where('company_id', $company->id)
            ->first();

        if (!$card) {
            return response()->json(['message' => 'Card not found or unauthorized'], 404);
        }

        // 2. Aggregate Taps & Leads
        $summary = DB::table('card_hourly_stats')
            ->where('card_id', $card->id)
            ->selectRaw('COALESCE(SUM(taps), 0) as total_taps, COALESCE(SUM(leads), 0) as total_leads')
            ->first();

        // 3. Aggregate Location Stats
        $topLocations = DB::table('card_location_stats')
            ->where('card_id', $card->id)
            ->select('city', DB::raw('SUM(visit_count) as visit_count'))
            ->groupBy('city')
            ->orderByDesc('visit_count')
            ->get();

        $totalVisits = $topLocations->sum('visit_count');

        return response()->json([
            'card_profile' => [
                'name'           => $card->full_name,
                'position'       => $card->position ?? 'Company Profile',
                'avatar'         => $card->profile_image_url, 
                'contacts_count' => (int) ($card->contacts_count ?? 0), 
            ],
            'stats' => [
                'taps'     => (int) $summary->total_taps,
                'leads'    => (int) $summary->total_leads,
                'contacts' => (int) ($card->contacts_count ?? 0),
            ],
            'locations' => [
                'total_visits_base' => $totalVisits > 0 ? $totalVisits : 1,
                'data'              => $topLocations
            ]
        ]);
    }

    /**
     * Get aggregated statistics for all company cards combined.
     */
    public function getCompanyStats(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);

        // 1. Retrieve all card IDs (Master + Employees) linked to this company
        $cardIds = Card::where('company_id', $company->id)->pluck('id');

        if ($cardIds->isEmpty()) {
            return response()->json(['message' => 'No cards found for this company'], 404);
        }

        // 2. Aggregate total taps and leads across all cards
        $summary = CardHourlyStat::whereIn('card_id', $cardIds)
            ->selectRaw('SUM(taps) as total_taps, SUM(leads) as total_leads')
            ->first();

        // Placeholder for total contacts (if tracked globally)
        $totalContacts = 0; 

        // 3. Aggregate location stats across all cards
        $topLocations = CardLocationStat::whereIn('card_id', $cardIds)
            ->selectRaw('city, SUM(visit_count) as visit_count')
            ->groupBy('city')
            ->orderByDesc('visit_count')
            ->limit(6)
            ->get();
            
        $totalVisits = $topLocations->sum('visit_count');

        return response()->json([
            'company_profile' => [
                'name'        => $company->name,
                'industry'    => $company->industry ?? 'Business',
                'logo'        => $company->logo_url,
                'cards_count' => $cardIds->count()
            ],
            'stats' => [
                'taps'     => (int) ($summary->total_taps ?? 0),
                'leads'    => (int) ($summary->total_leads ?? 0),
                'contacts' => $totalContacts,
            ],
            'locations' => [
                'total_visits_base' => $totalVisits > 0 ? $totalVisits : 1,
                'data'              => $topLocations
            ]
        ]);
    }
}