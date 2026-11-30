<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Lead;
use App\Models\Card;
use App\Models\Company;
use App\Models\User;
use App\Models\Employee;
use App\Models\UserLocation;
use App\Models\CardHourlyStat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use App\Exports\LeadsExport;
use App\Events\LeadCreated;
use Maatwebsite\Excel\Facades\Excel;

class LeadController extends Controller
{
    /**
     * Fetch all leads for the authenticated user's cards (Clean version).
     */
    public function getCardLeads(Request $request, $cardId)
    {
        $card = Card::find($cardId);
        if (!$card || !$card->isManageableBy($request->user())) {
            return response()->json(['message' => 'Card not found or access denied'], 404);
        }

        $leads = Lead::where('card_id', $card->id)->latest()->get();

        return response()->json($leads);
    }

    public function getAllLeads(Request $request)
    {
        $cardIds = $this->ownedCards($request->user())->pluck('id');
        $leads = Lead::whereIn('card_id', $cardIds)->latest()->get();

        return response()->json($leads);
    }

    /**
     * Store a lead from the public card page.
     */
    public function store(Request $request, $cardId)
    {
        // 1. Validation
        $validated = $request->validate([
            'name'    => 'required|string|max:255',
            'phone'   => 'nullable|string|max:20',
            'email'   => 'nullable|email|max:255',
            'company' => 'nullable|string|max:255',
            'notes'   => 'nullable|string|max:1000',
            'latitude'  => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $card = Card::find($cardId);
        if (!$card) {
            return response()->json(['message' => 'Card not found'], 404);
        }
        if ($card->status !== 'ACTIVE') {
            return response()->json(['message' => 'This card is not accepting contacts'], 403);
        }

        try {

            $latitude = $validated['latitude'] ?? null;
            $longitude = $validated['longitude'] ?? null;
            if ($latitude === null && $longitude === null) {
                [$latitude, $longitude] = $this->resolveLeadCoordinates($card);
            }

            $lead = null;
            DB::transaction(function () use ($validated, $card, $request, $latitude, $longitude, &$lead) {
                // 2. Create the Lead in Database
                $lead = Lead::create([
                    'card_id' => $card->id, // UUID
                    'name'    => $validated['name'],
                    'phone'   => $validated['phone'] ?? null,
                    'email'   => $validated['email'] ?? null,
                    'company' => $validated['company'] ?? null,
                    'notes'   => $validated['notes'] ?? null,
                    'latitude'  => $latitude,
                    'longitude' => $longitude,
                    'connected_with'  => "Card Slug",
                ]);

                // 3. Push to Redis Buffer for Analytics (Leads & Visits)
                $this->pushToAnalyticsBuffer($card, 'lead', $request);
            });

            event(new LeadCreated($lead));

            return response()->json(['message' => 'Contact shared successfully'], 201);
        } catch (\Exception $e) {
            \Log::error("Public Lead Error: " . $e->getMessage());
            return response()->json(['message' => 'Failed to save contact'], 500);
        }
    }

    /**
     * Store a manually added lead from the dashboard.
     */
    public function storeManual(Request $request, $cardId)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|max:255',
            'phone'           => 'nullable|string|max:20',
            'connected_with'  => 'nullable|string|max:255',
            'connected_email' => 'nullable|email|max:255',
            'latitude'        => 'nullable|numeric|between:-90,90',
            'longitude'       => 'nullable|numeric|between:-180,180',
        ]);

        try {
            // Ensure security: Card must belong to the user
            $card = $this->ownedCards($request->user())
                ->where('id', $cardId)
                ->firstOrFail();

            $latitude = $validated['latitude'] ?? null;
            $longitude = $validated['longitude'] ?? null;
            if ($latitude === null && $longitude === null) {
                [$latitude, $longitude] = $this->resolveLeadCoordinates($card);
            }

            $lead = null;
            DB::transaction(function () use ($validated, $card, $request, $latitude, $longitude, &$lead) {
                // 2. Create the Manual Lead
                $lead = Lead::create([
                    'card_id'         => $card->id,
                    'name'            => $validated['name'],
                    'email'           => $validated['email'],
                    'phone'           => $validated['phone'] ?? null,
                    'connected_with'  => $validated['connected_with'] ?? null,
                    'connected_email' => $validated['connected_email'] ?? null,
                    'latitude'        => $latitude,
                    'longitude'       => $longitude,
                ]);

                // 3. Push to Redis Buffer
                $this->pushToAnalyticsBuffer($card, 'lead', $request);
            });

            event(new LeadCreated($lead));

            return response()->json(['message' => 'Contact added successfully'], 201);
        } catch (\Exception $e) {
            \Log::error("Manual Lead Entry Failed: " . $e->getMessage());
            return response()->json(['message' => 'Failed to add contact'], 500);
        }
    }

    public function update(Request $request, $cardId, $leadId)
    {
        // 1. Validate incoming data
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'email'           => 'required|email|max:255',
            'phone'           => 'nullable|string|max:20',
            'connected_with'  => 'nullable|string|max:255',
            'connected_email' => 'nullable|email|max:255',
        ]);

        try {
            // 2. Verify Card Ownership
            $card = $this->ownedCards($request->user())
                ->where('id', $cardId)
                ->firstOrFail();

            // 3. Verify Lead belongs to this Card
            $lead = Lead::where('id', $leadId)
                ->where('card_id', $card->id)
                ->firstOrFail();

            // 4. Update Record
            // Using $validated directly allows for cleaner code and supports partial updates
            $lead->update($validated);

            return response()->json([
                'message' => 'Contact updated successfully', 
                'data'    => $lead
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Record not found or access denied'], 404);
        } catch (\Exception $e) {
            \Log::error("Lead Update Failed: " . $e->getMessage());
            return response()->json(['message' => 'Failed to update contact'], 500);
        }
    }

    public function destroy(Request $request, $cardId, $leadId)
    {
        try {
            // 1. Verify Card Ownership
            $card = $this->ownedCards($request->user())
                ->where('id', $cardId)
                ->firstOrFail();

            // 2. Verify Lead belongs to this Card
            $lead = Lead::where('id', $leadId)
                ->where('card_id', $card->id)
                ->firstOrFail();

            DB::transaction(function () use ($lead, $card, $request) {
                // Delete Lead record
                $lead->delete();

                // Send 'lead_remove' event to buffer
                $this->pushToAnalyticsBuffer($card, 'lead_remove', $request);
            });

            return response()->json(['message' => 'Lead deleted successfully'], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Record not found or access denied'], 404);
        } catch (\Exception $e) {
            \Log::error("Lead Deletion Failed: " . $e->getMessage());
            return response()->json(['message' => 'Failed to delete lead'], 500);
        }
    }

    public function export(Request $request, $cardId)
    {
        // 1. Validation
        $request->validate([
            'format' => 'required|in:excel,vcf',
        ]);

        try {
            // 2. Security Check
            $card = $this->ownedCards($request->user())
                ->where('id', $cardId)
                ->firstOrFail();

            $format = $request->query('format');

            // 3. Switch based on format
            if ($format === 'excel') {
                // Excel Logic
                return Excel::download(new LeadsExport($cardId), 'leads.xlsx');
            } 
            elseif ($format === 'vcf') {
                // VCF Logic
                return $this->generateVcfResponse($cardId);
            }

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Card not found or access denied'], 404);
        }
    }



    /**
     * Get ALL leads belonging to the company (Company Master Card + Employee Cards).
     * Supports optional proximity search via lat, lng, radius_km, and limit.
     */
    public function getCompanyAllLeads(Request $request)
    {
        // Company account or company admin, resolved by the `company` middleware.
        $companyId = $this->currentCompany($request)->id;

        // 2. Validate proximity params when lat/lng provided
        $useProximity = $request->has('lat') && $request->has('lng');
        if ($useProximity) {
            $validated = $request->validate([
                'lat'       => 'required|numeric|between:-90,90',
                'lng'       => 'required|numeric|between:-180,180',
                'radius_km' => 'sometimes|numeric|min:0.1|max:100',
                'limit'     => 'sometimes|integer|min:1|max:100',
            ]);
        }

        $lat = $useProximity ? (float) $request->lat : null;
        $lng = $useProximity ? (float) $request->lng : null;
        $radiusKm = $useProximity ? (float) ($request->radius_km ?? 10) : 10;
        $limit = $useProximity ? (int) ($request->limit ?? 20) : null;

        // Parse employee_ids: array or comma-separated string
        $employeeIds = [];
        if ($request->employee_ids) {
            $raw = $request->employee_ids;
            $employeeIds = is_array($raw)
                ? array_map('intval', array_filter($raw))
                : array_map('intval', array_filter(explode(',', $raw)));
        }

        // 3. Query Leads
        $query = Lead::whereHas('card', function ($q) use ($companyId, $employeeIds) {
                $q->where('company_id', $companyId);
                if (!empty($employeeIds)) {
                    $q->whereIn('user_id', $employeeIds);
                }
            })
            ->with([
                'card' => function ($q) {
                    $q->select('id', 'full_name', 'position', 'profile_image', 'user_id', 'type');
                }
            ])
            ->when($request->search, function ($q, $search) {
                $q->where(function ($subQ) use ($search) {
                    $subQ->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%")
                         ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->employee_card_id, function ($q, $id) {
                $q->where('card_id', $id);
            });

        if ($useProximity) {
            $leads = $query->nearby($lat, $lng, $radiusKm)->limit($limit)->get();
        } else {
            $leads = $query->latest()->get();
        }

        $leads->each(fn ($lead) => $lead->setAttribute('employee_id', $lead->card?->user_id));

        return response()->json($leads);
    }

    /**
     * Transfer leads to a different card (employee).
     * Updates card_id and connected_with for each lead.
     * Requires: lead_ids (array), employee_id (target employee's user_id).
     */
    public function transferLeads(Request $request)
    {
        // Company account or company admin, resolved by the `company` middleware.
        $companyId = $this->currentCompany($request)->id;

        $validated = $request->validate([
            'lead_ids'       => 'required|array',
            'lead_ids.*'     => 'required|integer|exists:leads,id',
            'employee_id'    => 'required|integer|exists:users,id',
            'connected_with' => 'nullable|string|max:255',
        ]);

        $leadIds = array_unique($validated['lead_ids']);
        $employeeUserId = (int) $validated['employee_id'];
        $connectedWith = $validated['connected_with'] ?? 'Transferred';

        // Ensure employee belongs to company
        $employee = Employee::where('user_id', $employeeUserId)
            ->where('company_id', $companyId)
            ->first();

        if (!$employee) {
            return response()->json(['message' => 'Employee not found or does not belong to your company.'], 404);
        }

        // Find target card (employee's primary or first card for this company)
        $targetCard = Card::where('user_id', $employeeUserId)
            ->where('company_id', $companyId)
            ->first();

        if (!$targetCard) {
            return response()->json(['message' => 'Target employee has no card in this company.'], 404);
        }

        // Fetch leads that belong to company cards only
        $leads = Lead::whereIn('id', $leadIds)
            ->whereHas('card', fn ($q) => $q->where('company_id', $companyId))
            ->get();

        if ($leads->isEmpty()) {
            return response()->json(['message' => 'No valid leads found to transfer.'], 404);
        }

        $transferred = 0;
        foreach ($leads as $lead) {
            $lead->update([
                'card_id'       => $targetCard->id,
                'connected_with' => $connectedWith,
            ]);
            $transferred++;
        }

        return response()->json([
            'message'    => "Successfully transferred {$transferred} lead(s) to {$targetCard->full_name}.",
            'transferred' => $transferred,
        ], 200);
    }

    private function generateVcfResponse($cardId)
    {
        $leads = Lead::where('card_id', $cardId)->get();
        $vcfContent = '';

        foreach ($leads as $lead) {
            $vcfContent .= "BEGIN:VCARD\r\n";
            $vcfContent .= "VERSION:3.0\r\n";
            $vcfContent .= "FN:" . $this->vcfEscape($lead->name) . "\r\n";
            $vcfContent .= "N:;" . $this->vcfEscape($lead->name) . ";;;\r\n";
            
            if ($lead->email) {
                $vcfContent .= "EMAIL;TYPE=INTERNET:" . $this->vcfEscape($lead->email) . "\r\n";
            }
            if ($lead->phone) {
                $vcfContent .= "TEL;TYPE=CELL:" . $this->vcfEscape($lead->phone) . "\r\n";
            }
            if ($lead->connected_with) {
                $vcfContent .= "NOTE:Connected via " . $this->vcfEscape($lead->connected_with) . "\r\n";
            }
            
            $vcfContent .= "END:VCARD\r\n";
        }

        return response($vcfContent, 200, [
            'Content-Type' => 'text/vcard',
            'Content-Disposition' => 'attachment; filename="leads.vcf"',
        ]);
    }

    /**
     * Resolve lead coordinates from employee's last known location when both are null.
     * Only uses location if updated within the last 4 hours.
     * Returns [latitude, longitude] - both may be null if no recent employee location exists.
     */
    private function resolveLeadCoordinates(Card $card): array
    {
        if (!$card->user_id) {
            return [null, null];
        }

        $userLocation = UserLocation::where('user_id', $card->user_id)
            ->where('updated_at', '>=', now()->subHours(4))
            ->first();

        if (!$userLocation) {
            return [null, null];
        }

        return [$userLocation->latitude, $userLocation->longitude];
    }

    /**
     * Queue an analytics event for `analytics:process`.
     *
     * Best-effort and only after the surrounding transaction commits: an analytics outage
     * (e.g. Redis down) must never roll back or fail the lead itself.
     */
    private function pushToAnalyticsBuffer($card, $type, $request)
    {
        $analyticsData = [
            'card_id'   => $card->id, // UUID char(36)
            'user_id'   => $card->user_id,
            'type'      => $type,     // 'lead' type triggers lead count in command
            'timestamp' => now()->timestamp,
            'ip'        => $request->ip(),
            'ua'        => $request->userAgent(),
        ];

        DB::afterCommit(function () use ($analyticsData) {
            try {
                Redis::rpush('analytics:buffer', json_encode($analyticsData));
            } catch (\Throwable $e) {
                \Log::warning('Analytics buffer unavailable; lead event not counted: '.$e->getMessage());
            }
        });
    }

    /** Cards whose leads the account owns: a user's cards, or a company's own (non-employee) cards. */
    private function ownedCards(User|Company $account)
    {
        return $account instanceof Company
            ? Card::where('company_id', $account->id)->whereNull('user_id')
            : Card::where('user_id', $account->id);
    }

    /** vCard text value (RFC 6350 3.4): escape \ , ; and turn line breaks into \n so input can't add fields. */
    private function vcfEscape(?string $value): string
    {
        return str_replace(["\\", ',', ';', "\r\n", "\r", "\n"], ['\\\\', '\\,', '\\;', '\\n', '\\n', '\\n'], (string) $value);
    }
}
