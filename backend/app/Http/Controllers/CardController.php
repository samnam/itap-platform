<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Card;
use App\Models\Company;
use App\Models\NfcInventory;
use App\Services\AnalyticsService;
use App\Services\WalletPassService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str; 
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Traits\IssuesCards; 
use Illuminate\Http\JsonResponse;



class CardController extends Controller
{ 
    use IssuesCards; 
    
    /**
     * User scans physical card -> links NFC tag to primary digital card.
     * Route: POST /api/cards/claim (JSON body: tagId)
     */
    public function claim(Request $request)
    {
        try {
            $user = $request->user();
            $tagId = $request->tagId;

            // Review users don't have cards — assign NFC tag directly
            if ($user instanceof User && $user->type === 'review') {
                $tagId = basename($tagId);
                $tagId = strtok($tagId, '?');
                $inventoryItem = NfcInventory::where('id', $tagId)->lockForUpdate()->first();
                if (!$inventoryItem) {
                    return response()->json(['message' => 'Invalid NFC tag ID.'], 404);
                }
                if (($inventoryItem->assigned || $inventoryItem->status === 'CLAIMED') && $inventoryItem->user_id !== null && $inventoryItem->user_id !== $user->id) {
                    return response()->json(['message' => 'This physical card is already linked to another profile.'], 403);
                }
                $inventoryItem->update([
                    'assigned' => true,
                    'status'   => 'CLAIMED',
                    'user_id'  => $user->id,
                ]);

                return response()->json([
                    'message' => 'NFC tag activated successfully!',
                    'data'    => $inventoryItem->fresh(),
                ]);
            }

            if ($user instanceof User) {
                $card = Card::where('user_id', $user->id)
                            ->where('is_primary', true)
                            ->first();
            } 
            
            elseif ($user instanceof Company) {
                $card = Card::where('company_id', $user->id)
                            ->whereNull('user_id')
                            ->where('is_primary', true)
                            ->first();
            }

            if (!isset($card) || !$card) {
                return response()->json(['message' => 'No primary card found.'], 404);
            }

            // 2. Link Physical Tag to the primary card
            $this->linkPhysicalTag($card, $tagId);

            return response()->json([
                'message' => 'Card activated successfully!', 
                'data' => $card->fresh()
            ]);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Get all employee cards for the authenticated company.
     */
    public function getCompanyCards(Request $request): JsonResponse
    {
        $user = $request->user();
        $companyId = $user->company_id ?? $user->id;

        // 1. Initialize Query
        // Filter: Company cards assigned to users (exclude master company card)
        $query = Card::where('company_id', $companyId)
            ->whereNotNull('user_id');

        // 2. Search Filter (Name, Position, Email)
        $query->when($request->search, function ($q, $search) {
            $q->where(function ($subQ) use ($search) {
                $subQ->where('full_name', 'like', "%{$search}%")
                     ->orWhere('position', 'like', "%{$search}%")
                     ->orWhereHas('user', function ($u) use ($search) {
                         $u->where('email', 'like', "%{$search}%");
                     });
            });
        });

        // 3. Fetch Data with Relationships
        $cards = $query->with(['user' => function ($q) {
                $q->select('id', 'fName', 'lName', 'email', 'phone_num', 'profile_image');
            }])
            ->latest()
            ->paginate(15);

        // 4. Transform Data
        $formattedCards = $cards->getCollection()->map(function ($card) {
            return [
                'card_id'     => $card->id,
                'uuid'        => $card->uuid,
                'employee_id' => $card->user_id,
                
                // Display Info
                'name'        => $card->full_name,
                'position'    => $card->position,
                'email'       => $card->email,
                'phone'       => $card->phone_num,
                'status'      => $card->status, // Returns raw status (e.g. ACTIVE, FROZEN)
                
                // Image Logic (Card image > User image > Null)
                'image'       => $card->profile_image 
                                    ? asset('storage/' . $card->profile_image) 
                                    : ($card->user && $card->user->profile_image ? asset('storage/' . $card->user->profile_image) : null),

                'created_at'  => $card->created_at->format('Y-m-d'),
            ];
        });

        return response()->json([
            'message' => 'Employee cards retrieved successfully',
            'data'    => $cards->setCollection($formattedCards)
        ]);
    }

    /**
     * Get My Cards
     */

    public function myCards(Request $request)
    {

        $user = $request->user();
        if ($user instanceof User) {
            $cards = Card::where('user_id', $user->id)
                        ->with([
                            'nfcTag',
                            'links' => function ($query) {
                                $query->orderBy('order')
                                    // Select 'icon' to ensure the icon_url accessor works
                                    ->with('type:id,base_url,icon'); 
                            }
                        ])
                        ->get();
        } 
        
        elseif ($user instanceof Company) {
            $cards = Card::where('company_id', $user->id)
                        ->with([
                            'nfcTag',
                            'links' => function ($query) {
                                $query->orderBy('order')
                                    // Select 'icon' to ensure the icon_url accessor works
                                    ->with('type:id,base_url,icon'); 
                            }
                        ])
                        ->whereNull('user_id')
                        ->get();
        }

        if($cards->isEmpty()){
            return response()->json([], 404);
        }


        // Flatten and clean up response data
        $cards->each(function ($card) {
            $card->links->each(function ($link) {
                if ($link->type) {
                    // Map type properties directly to the link object
                    $link->base_url = $link->type->base_url;
                    $link->icon_url = $link->type->icon_url; 
                }
                
                // Remove nested relationship for cleaner JSON output
                $link->unsetRelation('type'); 
            });
        });

        if ($user instanceof Company) {
            return response()->json($cards->first());
        }

        return response()->json($cards);
    }

    /**
     * Public Profile Scan (View)
     */
    public function showByCardNumber(Request $request, $card_number, $user_slug, AnalyticsService $analytics)
    {
        // Find User by slug
        $user = User::where('profile_url_slug', $user_slug)->first() 
            ?? Company::where('slug', $user_slug)->first();

        if(!$user){
            return response()->json(['User Not Found!'], 404);
        }

        // Retrieve Card with relationships

        if ($user instanceof User) {
            $card = Card::where('card_number', $card_number)
                        ->where('user_id', $user->id)
                        ->with([
                            'company', 
                            'nfcTag',
                            'links' => function ($query) {
                                $query->orderBy('order')
                                    // Select 'icon' to ensure the icon_url accessor works
                                    ->with('type:id,base_url,icon'); 
                            }
                        ])
                        ->first();
        } 
        
        elseif ($user instanceof Company) {
            $card = Card::where('card_number', $card_number)
                        ->where('company_id', $user->id)
                        ->whereNull('user_id')
                        ->with([
                            'company', 
                            'nfcTag',
                            'links' => function ($query) {
                                $query->orderBy('order')
                                    // Select 'icon' to ensure the icon_url accessor works
                                    ->with('type:id,base_url,icon'); 
                            }
                        ])
                        ->first();
        }

        if(!$card){
            return response()->json('Card Not Found!', 404);
        }
            
        
        // Validate card existence and status
        if (!$card || in_array($card->status, ['FROZEN', 'SUSPENDED', 'DEACTIVATED'])) {
            return response()->json(['message' => 'Card not available'], 404);
        }

        // Flatten link data for frontend consumption
        $card->links->each(function ($link) {
            if ($link->type) {
                // Map type properties to link object
                $link->base_url = $link->type->base_url;
                $link->icon_url = $link->type->icon_url; 
            }
            // Remove nested relationship
            $link->unsetRelation('type');
        });

        // Record visit analytics
        $analytics->recordVisit($card, $request);

        return response()->json($card);
    }

    /**
     * SEO Metadata
     */
    public function showMetadataByCard($card_number, $user_slug)
    {
        // Find User by slug
        $user = User::where('profile_url_slug', $user_slug)->first() 
            ?? Company::where('slug', $user_slug)->first();

        if(!$user){
            return response()->json(['User Not Found!'], 404);
        }

        // Retrieve Card with relationships

        if ($user instanceof User) {
            $card = Card::where('card_number', $card_number)
                        ->where('user_id', $user->id)
                        ->with([
                            'company', 
                            'nfcTag',
                            'links' => function ($query) {
                                $query->orderBy('order')
                                    // Select 'icon' to ensure the icon_url accessor works
                                    ->with('type:id,base_url,icon'); 
                            }
                        ])
                        ->first();
        } 
        
        elseif ($user instanceof Company) {
            $card = Card::where('card_number', $card_number)
                        ->where('company_id', $user->id)
                        ->whereNull('user_id')
                        ->with([
                            'company', 
                            'nfcTag',
                            'links' => function ($query) {
                                $query->orderBy('order')
                                    // Select 'icon' to ensure the icon_url accessor works
                                    ->with('type:id,base_url,icon'); 
                            }
                        ])
                        ->first();
        }

        if(!$card){
            return response()->json(['Card Not Found!'], 404);
        }

        $title = $card->full_name . " | " . ($card->position ?? 'Digital Profile');
        $description = $card->bio ?? "Contact info & Links";

        // Fix Image URL
        $image = $card->profile_image_url ?? 'https://app.itap.qa/images/default-avatar.png';

        // Redirect to Frontend
        $redirectUrl = "https://admin.itap.qa/{$card_number}/{$user->profile_url_slug}";

        return view('seo_profile', compact('title', 'description', 'image', 'user', 'redirectUrl'));
    }

    
    /**
     * GET CARD DETAILS (Internal use or Edit Mode)
     */
    public function show($id)
    {
        // Use cache to improve performance for public profile visits
        $card = Cache::remember("card_profile_{$id}", 60, function () use ($id) {
            return Card::where('id', $id)
                ->with(['links' => function($query) {
                    // Ensure links are retrieved according to their custom order
                    $query->orderBy('order', 'asc')->with('type');
                }])
                ->first();
        });

        // Check if card exists and is active
        if (!$card || $card->status !== 'ACTIVE') {
            return response()->json(['message' => 'Card is not active or not found'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data'   => $card
        ]);
    }


    
    public function showPrimary(Request $request)
    {
        $user = $request->user();

        // Retrieve Card with relationships

        if ($user instanceof User) {
            $cards = Card::where('user_id', $user->id)
                        ->where('is_primary', true)
                        ->with([
                            'nfcTag', 
                            'links' => function($query) {
                                $query->orderBy('order', 'asc')->with('type');
                            }
                        ])
                        ->get();
        } 
        
        elseif ($user instanceof Company) {
            $cards = Card::where('company_id', $user->id)
                        ->whereNull('user_id')
                        ->where('is_primary', true)
                        ->with([
                            'nfcTag', 
                            'links' => function($query) {
                                $query->orderBy('order', 'asc')->with('type');
                            }
                        ])
                        ->get();
        }

        

        // Directly return the collection to avoid nested "data" keys if your frontend expects a simple array
        return response()->json($cards);
    }

    public function downloadWalletPass(Request $request, Card $card, WalletPassService $walletPassService)
    {
        if ($card->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Unauthorized card access'], 403);
        }

        if ($card->status !== 'ACTIVE') {
            return response()->json(['message' => 'Wallet pass available only for active cards'], 422);
        }

        $pkpass = $walletPassService->create($card);
        $fileName = 'iTap-' . Str::slug($card->full_name ?? 'card') . '.pkpass';

        return response()->download($pkpass, $fileName, [
            'Content-Type' => 'application/vnd.apple.pkpass',
        ])->deleteFileAfterSend(true);
    }

    /**
     * 3. UPDATE PROFILE (Bio, Cover, Video, Theme)
     *  Links are updated via ProfileLinksController now
     */
    public function updateProfile(Request $request, $id)
    {
        $user = $request->user();

        if ($user instanceof User) {
            $card = Card::where('id', $id)
                        ->where('user_id', $user->id)
                        ->first();
        } 
        
        elseif ($user instanceof Company) {
            $card = Card::where('id', $id)
                        ->where('company_id', $user->id)
                        ->whereNull('user_id')
                        ->first();
        }
        
        // 1. Authorization & Employee Checks
        if ($card->type === 'EMPLOYEE' && !($card->settings['can_employee_edit'] ?? false)) {
            return response()->json(['message' => 'Editing disabled.'], 403);
        }

        // 2. Validation
        $card_data = $request->validate([
            'full_name'    => 'nullable|string|max:255',
            'bio'          => 'nullable|string|max:1000',
            'position'     => 'nullable|string|max:100',
            'company_name' => 'nullable|string|max:100',
            'theme_id'     => 'in:MODERN,CLASSIC',
            'color_scheme' => 'nullable|string',
            'video_url'    => 'nullable|url',     
            'cover_image'  => 'nullable|string',  
            'phone_num'    => 'nullable|string',  
            'email'        => 'nullable|string|email|max:255', 
        ]);

        // 3. Update
        $card->update($card_data);

        // Optional: Update Inventory Metadata if needed

        return response()->json([
            'message' => 'Details updated successfully',
            'data' => $card->fresh(['links.type']) // Return fresh data with links
        ]);
    }

    /**
     * 4. UPLOAD IMAGES (Profile OR Cover)
     */
    public function uploadCardImage(Request $request, $id)
    {
        $user = $request->user();

        if ($user instanceof User) {
            $card = Card::where('id', $id)
                        ->where('user_id', $user->id)
                        ->first();
        } 
        
        elseif ($user instanceof Company) {
            $card = Card::where('id', $id)
                        ->where('company_id', $user->id)
                        ->whereNull('user_id')
                        ->first();
        }

        if(!$card){
            return response()->json(['Card Not Found!'], 404);
        }
        // 1. Employee Check
        if ($card->type === 'EMPLOYEE' && !($card->settings['can_employee_edit'] ?? false)) {
            return response()->json(['message' => 'Editing disabled.'], 403);
        }

        $request->validate([
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif', 'max:5120'], // 5MB
            'type'  => ['nullable', 'in:profile,cover'] // Determine which image to update
        ]);

        if ($request->hasFile('image')) {
            $type = $request->type;
            $column = $type === 'cover' ? 'cover_image' : 'profile_image';
            $folder = $type === 'cover' ? 'covers' : 'avatars';

            // Upload new (old image is automatically deleted by the Card model trait on update)
            $path = $request->file('image')->store($folder, 'public');

            $card->update([$column => $path]);

            return response()->json([
                'message'   => ucfirst($type) . ' image updated successfully',
                'image_url' => asset('storage/' . $path)
            ]);
        }

        return response()->json(['message' => 'No file uploaded'], 400);
    }

    /**
     * 8. SET PRIMARY
     */
    public function setPrimary(Request $request, $id)
    {
        $user = $request->user();
        if ($user instanceof User) {
            $card = Card::where('id', $id)
                        ->where('user_id', $user->id)
                        ->first();
        } 
        
        elseif ($user instanceof Company) {
            $card = Card::where('id', $id)
                        ->where('company_id', $user->id)
                        ->whereNull('user_id')
                        ->first();
        }

        if ($card->status !== 'ACTIVE') {
            return response()->json(['message' => 'Cannot set inactive card as primary'], 400);
        }

        DB::transaction(function () use ($user, $id) {
            Card::where('user_id', $user->id)->update(['is_primary' => false]);
            Card::where('id', $id)->update(['is_primary' => true]);
        });

        return response()->json(['message' => 'Card set as primary']);
    }

    /**
     * 9. FREEZE
     */
    public function freeze(Request $request, $id)
    {
        $user = $request->user();
        if ($user instanceof User) {
            $card = Card::where('id', $id)
                        ->where('user_id', $user->id)
                        ->first();
        } 
        
        elseif ($user instanceof Company) {
            $card = Card::where('id', $id)
                        ->where('company_id', $user->id)
                        ->whereNull('user_id')
                        ->first();
        }

        $newStatus = ($card->status === 'ACTIVE') ? 'FROZEN' : 'ACTIVE';
        $card->update(['status' => $newStatus]);

        return response()->json([
            'message' => $newStatus === 'FROZEN' ? 'Card frozen ❄️' : 'Card active 🔥', 
            'new_status' => $newStatus
        ]);
    }

    /**
     * Create a Virtual Card (Digital Profile Only).
     * No NFC Tag required.
     */
    public function storeVirtual(Request $request)
    {
        $user = $request->user();
        try {
            $card = DB::transaction(function () use ($user, $request) {
                $fullname = $user->fName;
                if ($user->mName && $user->lName) {
                    $fullname .= ' ' . $user->mName . ' ' . $user->lName;
                } elseif ($user->lName) {
                    $fullname .= ' ' . $user->lName;
                }
                

                $card = Card::create([
                    'user_id'         => $user->id,
                    'full_name'       => $fullname,
                    'card_number'     => 1, // Will be auto-calculated in Model Boot
                    'email'           => $request->email,
                    'phone_num'       => $request->phone_num,
                    'profile_image'   => $request->profile_image ?? $user->profile_image,
                    'type'            => 'PERSONAL',
                    'status'          => 'ACTIVE',
                    'theme_id'        => 'MODERN'
                ]);

                return $card;
            });

            return response()->json([
                'message' => 'Card issued successfully.',
                'data'    => $card->load('nfcTag')
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Checkout failed.',
                'error'   => $e->getMessage()
            ], 400);
        }
    }
    /**
     * Get the Primary Card associated with an NFC Tag owner.
     * Route: GET /api/{tag_id}
     */


    public function getPrimaryByTag(Request $request, $tag_id)
    {
        // 1. Sanitize Input
        // Extract UUID from URL path and remove query parameters
        $tag_id = strtok(basename($tag_id), '?');
        $tag = NfcInventory::where('id', $tag_id)->first();
        // 2. Validate Tag Existence (Hardware check)
        if (!$tag || $tag->status == 'BLACKLISTED') {
            return response()->view('nfc_tag_error', [
                'title' => 'Invalid NFC Tag',
                'message' => 'Invalid NFC Tag ID',
            ], 404);
        }

        // Check if tag owner is a review account and redirect to claimed URL
        if ($tag->user_id) {
            $tagOwner = User::find($tag->user_id);
            if ($tagOwner && $tagOwner->type === 'review') {
                $claimedUrl = \App\Models\ReviewClaimedUrl::where('user_id', $tagOwner->id)->first();
                if ($claimedUrl) {
                    $agent = new \Jenssegers\Agent\Agent();
                    $agent->setUserAgent($request->userAgent());
                    $mobileDeeplink = $claimedUrl->mobile_claimed_url;

                    if ($agent->isMobile() && $mobileDeeplink && !$agent->isiOS()) {
                        return response()->view('review_claimed_mobile_deeplink', [
                            'deeplink' => $mobileDeeplink,
                            'claimed_url' => $claimedUrl->claimed_url,
                        ]);
                    }

                    if ($claimedUrl->claimed_url) {
                        return redirect($claimedUrl->claimed_url);
                    }
                }
            }
        }

        // 3. Identify the Owner via the Linked Card
 
        $linkedCard = Card::where('company_id', $tag->company_id)
            ->where('user_id', $tag->user_id)
            ->where('is_primary', true)
            ->first();
        // if ($tag->company_id) {
        //     $linkedCard = Card::where('company_id', $tag->company_id)
        //         // ->whereNull('user_id')
        //         ->where('is_primary', true)
        //         ->first();
        // } elseif ($tag->user_id) {
        //     $linkedCard = Card::where('user_id', $tag->user_id)
        //         ->where('is_primary', true)
        //         ->first();
        // } else {
        //     return response()->view('nfc_tag_error', [
        //         'title' => 'Tag Not Linked',
        //         'message' => 'Tag is not linked to any profile',
        //     ], 404);
        // }

        if (!$linkedCard) {
            return response()->view('nfc_tag_error', [
                'title' => 'Tag Not Linked',
                'message' => 'Tag is not linked to any profile',
            ], 404);
        }

        // 4. Resolve the "Target" Card
        // Logic: Try to find the OWNER'S PRIMARY active card. 
        // If no primary exists, fallback to the specific scanned card.
        $targetCard = null;
        $primaryQuery = Card::where('is_primary', true)->where('status', 'ACTIVE');

        if ($linkedCard->user_id) {
            // Case A: Owner is a User
            $targetCard = $primaryQuery->where('user_id', $linkedCard->user_id)
                ->with('user')
                ->first();
        } elseif ($linkedCard->company_id) {
            // Case B: Owner is a Company
            $targetCard = $primaryQuery->where('company_id', $linkedCard->company_id)
                ->whereNull('user_id')
                ->with('company')
                ->first();
        }

        // Fallback: If no Active Primary found, load the scanned card itself
        if (!$targetCard) {
            $targetCard = Card::with(['user', 'company'])->find($linkedCard->id);
        }

        // 5. Final Status Validation
        if (!$targetCard || $targetCard->status !== 'ACTIVE') {
            return response()->view('nfc_tag_error', [
                'title' => 'Profile Unavailable',
                'message' => 'Profile is not active or suspended',
            ], 404);
        }

        // 6. Prepare View Data
        // Handle Slug (User has 'profile_url_slug', Company has 'slug')
        $slug = $targetCard->user->profile_url_slug ?? $targetCard->company->slug ?? null;

        if (!$slug) {
            return response()->view('nfc_tag_error', [
                'title' => 'Configuration Error',
                'message' => 'Profile configuration error: Missing unique slug',
            ], 500);
        }

        $title = $targetCard->full_name . " | " . ($targetCard->position ?? 'Digital Profile');
        $description = $targetCard->bio ?? "Connect with {$targetCard->full_name}";
        
        // Handle Image URL
        $image = $targetCard->profile_image 
            ? asset('storage/' . $targetCard->profile_image) 
            : 'https://app.itap.qa/images/default-avatar.png';

        // Construct Frontend URL
        $redirectUrl = "https://admin.itap.qa/{$targetCard->card_number}/{$slug}";

        return view('seo_profile', compact('title', 'description', 'image', 'redirectUrl'));
    }
    /**
     * Delete Card (Supports Users & Companies)
     * Route: DELETE /api/cards/{id}
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        $user = $request->user();

        // 1. Determine Owner Type (User vs Company)
        $isCompany = $user instanceof Company;
        $ownerColumn = $isCompany ? 'company_id' : 'user_id';
        
        
        // 2. Find Card & Verify Ownership
        $card = Card::where('id', $id)
            ->where($ownerColumn, $user->id)
            ->firstOrFail();

        if ($card->type === 'EMPLOYEE' && !($card->settings['can_employee_edit'] ?? false)) {
            return response()->json(['message' => 'Deleting disabled.'], 403);
        }
        
        try {
            return DB::transaction(function () use ($card, $user, $ownerColumn, $isCompany) { 

                $wasPrimary = $card->is_primary;

                // A. Delete Operation
                // Check recursively if SoftDeletes trait is used
                if (in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses_recursive($card))) {
                    $card->forceDelete(); 
                } else {
                    $card->delete();
                }

                // B. Fetch Remaining Cards (Ordered by creation date)
                $remainingCards = Card::where($ownerColumn, $user->id)
                    ->orderBy('created_at')
                    ->get();

                // C. Scenario 1: List is Empty -> Create Default Card
                if ($remainingCards->isEmpty()) {
                    if ($user instanceof User) {
                        Card::createDefaultForUser($user);
                    } else {
                        $this->issueCompanyDigitalCard($user, ['theme_id' => 'MODERN']);
                    }

                    return response()->json([
                        'message' => 'Card deleted. A new default card was created because the account must have at least one card.',
                        'action'  => 'created_new'
                    ]);

                } else {
                    // D. Scenario 2: Re-index numbers and Assign Primary
                    
                    // Re-index card numbers (1, 2, 3...)
                    foreach ($remainingCards as $index => $c) {
                        if ($c->card_number !== ($index + 1)) {
                            $c->update(['card_number' => $index + 1]);
                        }
                    }

                    // If primary was deleted, set the first available card as primary
                    if ($wasPrimary) {
                        $newPrimary = $remainingCards->first();
                        if ($newPrimary) {
                            $newPrimary->update(['is_primary' => true]);
                        }
                    }

                    return response()->json([
                        'message' => 'Card deleted permanently and list reordered.',
                        'action'  => 'reordered'
                    ]);
                }
            });

        } catch (\Exception $e) {
            return response()->json(['message' => 'An error occurred while deleting the card.'], 500);
        }
    }
}