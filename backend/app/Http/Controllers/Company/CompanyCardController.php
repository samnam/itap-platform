<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Models\Card;
use App\Models\NfcInventory;
use App\Traits\ResolvesCompany; 

class CompanyCardController extends Controller
{
    use ResolvesCompany;

    /**
     * 1. LIST CARDS (GET)
     */
    public function index(Request $request): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $query = Card::where('company_id', $companyId)
            ->with(['user' => function ($q) {
                $q->select('id', 'fName', 'lName', 'email', 'profile_image', 'phone_num');
            }]);

        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $query->where(function ($q) use ($searchTerm) {
                $q->where('card_number', 'like', "%{$searchTerm}%")
                  ->orWhere('full_name', 'like', "%{$searchTerm}%")
                  ->orWhereHas('user', function ($userQuery) use ($searchTerm) {
                      $userQuery->where('fName', 'like', "%{$searchTerm}%")
                                ->orWhere('lName', 'like', "%{$searchTerm}%")
                                ->orWhere('email', 'like', "%{$searchTerm}%");
                  });
            });
        }

        $cards = $query->latest()->paginate(15);

        // Transformation (Optional if you rely on Accessors)
        $cards->getCollection()->transform(function ($card) {
            // Using Accessor is better, but this works too
            return $card;
        });

        return response()->json([
            'message' => 'Company cards retrieved successfully',
            'data'    => $cards,
        ]);
    }

    /**
     * 2. ISSUE NEW CARD (POST)
     * Assign a physical NFC tag to an Employee.
     */
    public function issue(Request $request): JsonResponse
    {
        
        $companyId = $this->getCompanyIdForAction($request->user());

        $request->validate([
            'user_id' => [
                'required', 
                Rule::exists('employees', 'user_id')->where(function ($query) use ($companyId) {
                    return $query->where('company_id', $companyId);
                }),
            ],
            'tag_id' => [
                'required',
                'exists:nfc_inventories,id',
            ],
            'can_employee_edit' => 'boolean'
        ]);

        return DB::transaction(function () use ($request, $companyId) {
            
            // A. Check Inventory Status & Lock
            // Only tags this company owns (not iTap's unsold stock or another company's tags).
            $tag = NfcInventory::where('id', $request->tag_id)->where('company_id', $companyId)->lockForUpdate()->first();
            if (!$tag) {
                return response()->json(['message' => 'NFC tag not found'], 404);
            }

            if ($tag->status !== 'IN_STOCK') {
                return response()->json(['message' => 'This NFC Tag is not available (Assigned or Blacklisted)'], 400);
            }

            $card = Card::create([
                'user_id'           => $request->user_id,
                'company_id'        => $companyId,
                'type'              => 'EMPLOYEE',
                'status'            => 'ACTIVE',
                'is_primary'        => true,
                'settings'          => ['can_employee_edit' => $request->can_employee_edit ?? false],
                'social_links'      => [], 
                'theme_id'          => 'MODERN',
                'color_scheme'      => 'LIGHT',
                'full_name'         => 'Employee Card', 
            ]);

            // C. Update Inventory (Link Tag to User)
            $tag->update([
                'status'     => 'CLAIMED',
                'user_id'    => $request->user_id,
                'company_id' => $companyId 
            ]);

            return response()->json([
                'message' => 'Card issued successfully', 
                'data' => $card
            ], 201);
        });
    }

    /**
     * 3. REASSIGN CARD (POST)
     * Move an existing card AND TAG from Employee A to Employee B.
     */
    public function reassign(Request $request): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());
        
        // 1. Validate Inputs
        $request->validate([
            'nfc_tag_id'  => 'required|exists:nfc_inventories,id',
            'new_user_id' => 'required|exists:users,id',
        ]);

        return DB::transaction(function () use ($request, $companyId) {
            
            // 2. Fetch Tag and Current Owner
            $tag = NfcInventory::where('id', $request->nfc_tag_id)->first();
            
            if (!$tag->user_id) {
                return response()->json(['message' => 'This tag is not currently assigned to anyone.'], 400);
            }

            $oldUserId = $tag->user_id;

            // 3. Verify Current Owner belongs to Company
            $isOldUserEmployee = Employee::where('user_id', $oldUserId)
                ->where('company_id', $companyId)
                ->exists();

            if (!$isOldUserEmployee) {
                return response()->json(['message' => 'The current tag owner does not belong to your company.'], 403);
            }

            // 4. Verify New User belongs to Company
            $isNewUserEmployee = Employee::where('user_id', $request->new_user_id)
                ->where('company_id', $companyId)
                ->exists();

            if (!$isNewUserEmployee) {
                return response()->json(['message' => 'The new user is not an employee in your company.'], 400);
            }

            // 5. Transfer Ownership
            
            // A. Update Tag Inventory
            $tag->update(['user_id' => $request->new_user_id]);

            // B. Transfer Digital Card(s)
            // Moves cards from the old employee to the new employee within this company
            Card::where('user_id', $oldUserId)
                ->where('company_id', $companyId)
                ->update(['user_id' => $request->new_user_id]);

            return response()->json([
                'message'   => 'Ownership transferred successfully.',
                'old_owner' => $oldUserId,
                'new_owner' => $request->new_user_id
            ]);
        });
    }

    /**
     * 4. SWAP PHYSICAL TAG (POST)
     * Lost Card Scenario: Keep digital profile, change physical link.
     */
    public function swap(Request $request): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());
        
        $request->validate([
            'tag_id'     => 'required|exists:nfc_inventories,id', // Old Tag
            'new_tag_id' => 'required|exists:nfc_inventories,id|different:tag_id' // New Tag
        ]);

        return DB::transaction(function () use ($request, $companyId) {
            
            // 1. Retrieve and verify Old Tag
            // Must belong to the company and be currently assigned
            $oldTag = NfcInventory::where('id', $request->tag_id)
                                    ->lockForUpdate()
                                    ->first();

            if (!$oldTag || !$oldTag->user_id) {
                return response()->json(['message' => 'Old tag is not valid or not assigned to any user.'], 400);
            }

            $userId = $oldTag->user_id;

            // 2. Retrieve and verify New Tag
            $newTag = NfcInventory::where('id', $request->new_tag_id)
                ->lockForUpdate()
                ->first();
            
            if ($newTag->status !== 'IN_STOCK') {
                return response()->json(['message' => 'New tag is not available (Not IN_STOCK).'], 400);
            }

            // 3. Decommission Old Tag
            $oldTag->update([
                'status'     => 'BLACKLISTED',
                'user_id'    => null, 
                'company_id' => null
            ]);

            // 4. Assign New Tag
            $newTag->update([
                'status'     => 'CLAIMED',
                'user_id'    => $userId,
                'company_id' => $companyId
            ]);

            return response()->json([
                'message' => 'Physical tag swapped successfully.',
                'user_id' => $userId
            ]);
        });
    }
    /**
     * Create Digital Company Card
     */
    public function store(Request $request): JsonResponse
    {
        $company = $this->currentCompany($request);
        
        if (Card::where('company_id', $company->id)->where('type', 'COMPANY')->exists()) {
             return response()->json(['message' => 'Company card already exists'], 409);
        }

        try {
            $card = DB::transaction(function () use ($company) {
                return Card::create([
                    'type'          => 'COMPANY',
                    'status'        => 'ACTIVE',
                    'company_id'    => $company->id,
                    'user_id'       => null,       
                    'theme_id'      => 'MODERN',   
                    'card_number'   => 1,
                    'full_name'     => $company->name,
                    'email'         => $company->email,
                    'phone_num'     => $company->phone,
                    'profile_image' => $company->logo, 
                    'bio'           => substr($company->description, 0, 150),
                    'position'      => 'Company Profile',
                    'is_primary'    => true
                ]);
            });

            return response()->json([
                'message' => 'Company card created successfully.',
                'data'    => $card
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Operation failed.',
                'error'   => $e->getMessage()
            ], 400);
        }
    }
}
