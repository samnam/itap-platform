<?php

namespace App\Http\Controllers;

use App\Models\ProfileLink;
use App\Models\LinkType;
use App\Models\Card;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProfileLinksController extends Controller
{

    /**
     * Get all links for a specific card (Ordered).
     * GET /api/links?card_id=uuid
     */

    public function index(Request $request): JsonResponse
    {
        // 1. Validate Input
        $request->validate([
            'card_id' => ['required', 'exists:cards,id']
        ]);

        $user = $request->user();
        $card = Card::findOrFail($request->card_id);

        // 2. Authorization Check
        // Allow if: User owns the card OR User manages the Company owning the card
        if (!$card->isManageableBy($user)) {
            return response()->json(['message' => 'Unauthorized access to this card'], 403);
        }

        // 3. Fetch Links
        $links = ProfileLink::where('card_id', $card->id)
            ->with('type') 
            ->orderBy('order', 'asc') 
            ->get();

        return response()->json([
            'message' => 'Links retrieved successfully',
            'data'    => $links
        ]);
    }
    
    /**
     * Store a new link for a specific Card.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'card_id'      => ['required', 'exists:cards,id'],
            'link_type_id' => ['required', 'exists:link_types,id'],
            'value'        => ['required', 'string', 'max:2048', $this->safeLinkRule()],
            'label'        => ['nullable', 'string', 'max:50'],
        ]);

        $user = $request->user();
        $card = Card::findOrFail($request->card_id);

        // 1. Authorization Check
        // Allow if: User owns the card OR User manages the Company owning the card
        if (!$card->isManageableBy($user)) {
            return response()->json(['message' => 'Unauthorized access to this card'], 403);
        }

        // 2. Format URL based on Link Type
        $linkType = \App\Models\LinkType::find($request->link_type_id);
        $finalUrl = $request->value;

        // Prepend base URL if input is a handle (e.g., 'username' -> 'instagram.com/username')
        if ($linkType->base_url && !str_starts_with($request->value, 'http')) {
             $finalUrl = $linkType->base_url . $request->value;
        }

        // 3. Determine Order & Create Link
        $maxOrder = ProfileLink::where('card_id', $card->id)->max('order') ?? 0;

        $link = ProfileLink::create([
            'card_id'      => $card->id,
            'link_type_id' => $request->link_type_id,
            'url'          => $finalUrl,
            'label'        => $request->label ?? $linkType->display, // Fallback to default type name
            'order'        => $maxOrder + 1,
            'is_active'    => true,
        ]);

        return response()->json([
            'message' => 'Link added successfully',
            'data'    => $link->load('type')
        ], 201);
    }

    /**
     * Update an existing link.
     */
    public function update(Request $request, $id): JsonResponse
    {
        // 1. Find Link (Eager load relationships for performance)
        $link = ProfileLink::with(['card', 'type'])->findOrFail($id);
        $card = $link->card;
        $user = $request->user();

        // 2. Authorization Check
        // Allow if user is the card owner OR company admin
        if (!$card->isManageableBy($user)) {
            return response()->json(['message' => 'Unauthorized access'], 403);
        }

        // 3. Validation
        $request->validate([
            'value'     => ['sometimes', 'string', 'max:2048', $this->safeLinkRule()],
            'label'     => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean']
        ]);

        // 4. Update Logic
        
        // Recalculate URL if value changed
        if ($request->has('value')) {
             $linkType = $link->type;
             $finalUrl = $request->value;
             
             // Prepend base URL if necessary (e.g. for social handles)
             if ($linkType->base_url && !str_starts_with($request->value, 'http')) {
                 $finalUrl = $linkType->base_url . $request->value;
             }
             $link->url = $finalUrl;
        }

        if ($request->has('label')) {
            $link->label = $request->label;
        }

        if ($request->has('is_active')) {
            $link->is_active = $request->is_active;
        }

        $link->save();

        return response()->json(['message' => 'Link updated', 'data' => $link]);
    }
    /**
     * Reorder links (Drag & Drop functionality).
     * Expects: { "links": [5, 12, 3, 1] } (Array of Link IDs in new order)
     */
    public function reorder(Request $request): JsonResponse
    {
        // 1. Validation
        $request->validate([
            'card_id' => ['required', 'exists:cards,id'],
            'links'   => ['required', 'array']
        ]);

        $user = $request->user();

        // 2. Security Check
        $card = Card::findOrFail($request->card_id);
        
        // Allow if: User is the card owner OR User is an admin of the company owning the card
        if (!$card->isManageableBy($user)) {
            abort(403, 'Unauthorized access');
        }

        // 3. Loop and Update
        foreach ($request->links as $index => $linkId) {
            ProfileLink::where('id', $linkId)
                ->where('card_id', $card->id) 
                ->update(['order' => $index]);
        }

        return response()->json(['message' => 'Links reordered successfully']);
    }

    /**
     * Delete a link.
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        // 1. Find Link and associated Card
        $link = ProfileLink::with('card')->findOrFail($id);
        $card = $link->card;
        $user = $request->user();

        // 2. Authorization Check
        // Allow if: User is the card owner OR User is an admin of the company owning the card
        if (!$card->isManageableBy($user)) {
            return response()->json(['message' => 'Unauthorized access'], 403);
        }
            
        // 3. Delete Operation
        $link->delete();
        
        return response()->json(['message' => 'Link deleted successfully']);
    }
    /**
     * Social Links Traking
     */
    public function trackClick(Request $request, $id, AnalyticsService $analytics)
    {
        $link = Link::with('card')->findOrFail($id);

        $analytics->recordLinkClick($link, $request);

        return response()->json([
            'message' => 'Social click recorded successfully'
        ]);
    }

    /**
     * Links are shown as clickable buttons on public profiles, so script-carrying schemes
     * (javascript:, data:, vbscript:, file:) are refused. App deep links (whatsapp:, tel:...) stay allowed.
     */
    private function safeLinkRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            $scheme = strtolower((string) parse_url(preg_replace('/[\x00-\x20]+/', '', (string) $value), PHP_URL_SCHEME));
            if (in_array($scheme, ['javascript', 'data', 'vbscript', 'file'], true)) {
                $fail('This link type is not allowed.');
            }
        };
    }
}
