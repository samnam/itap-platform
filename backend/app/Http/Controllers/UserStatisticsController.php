<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\Card;
use App\Models\CardHourlyStat;
use App\Models\CardLocationStat;
use Illuminate\Support\Facades\DB;


class UserStatisticsController extends Controller
{
    public function getCardStats(Request $request, $card_number): JsonResponse
    {
        $user = $request->user();

        // 1. Find the specific card AND verify ownership
        // لازم نتأكد إن user_id هو صاحب الطلب عشان محدش يشوف إحصائيات غيره
        $card = Card::where('card_number', $card_number)
            ->where('user_id', $user->id)
            ->first();

        if (!$card) {
            return response()->json(['message' => 'Card not found or unauthorized'], 404);
        }

        // 2. Aggregate Stats (Taps & Leads) for THIS specific card
        $summary = DB::table('card_hourly_stats')
            ->where('card_id', $card->id)
            ->selectRaw('COALESCE(SUM(taps), 0) as total_taps, COALESCE(SUM(leads), 0) as total_leads')
            ->first();

        // 3. Location Stats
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
                'job_title'      => $card->position ?? 'Digital Member',
                'avatar'         => $card->profile_image_url, 
                'contacts_count' => (int) ($card->contacts_count ?? 0), 
            ],
            'stats' => [
                'taps'     => (int) $summary->total_taps,
                'leads'    => (int) $summary->total_leads,
                'contacts' => (int) ($card->contacts_count ?? 0),
            ],
            'locations' => [
                'total_visits_base' => $totalVisits > 0 ? $totalVisits : 1, // Base for UI progress bars
                'data'              => $topLocations
            ]
        ]);
    }
    public function getUserStats(Request $request): JsonResponse
    {
        $user = $request->user();

        // 1. Retrieve all card IDs associated with the user
        $cardIds = Card::where('user_id', $user->id)->pluck('id');

        if ($cardIds->isEmpty()) {
            return response()->json(['message' => 'No cards found'], 404);
        }

        // 2. Aggregate total taps and leads across all cards
        $summary = CardHourlyStat::whereIn('card_id', $cardIds)
            ->selectRaw('SUM(taps) as total_taps, SUM(leads) as total_leads')
            ->first();

        // Placeholder for contacts count
        $totalContacts = 0;

        // 3. Retrieve and aggregate location stats (group by city)
        $topLocations = CardLocationStat::whereIn('card_id', $cardIds)
            ->selectRaw('city, SUM(visit_count) as visit_count')
            ->groupBy('city')
            ->orderByDesc('visit_count')
            ->limit(6)
            ->get();
            
        // Calculate total visits for progress bar scaling
        $totalVisits = $topLocations->sum('visit_count');

        return response()->json([
            'card_profile' => [
                'name'           => $user->name,
                'job_title'      => $user->job_title ?? 'Developer',
                'avatar'         => $user->avatar_url,
                'contacts_count' => 0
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