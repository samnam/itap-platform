<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\NfcInventory;
use App\Traits\ResolvesCompany;

class NFCCompanyController extends Controller
{
    use ResolvesCompany;

    /**
     * Append image_url to tag data and user profile_image
     */
    private function appendImageUrl($tag)
    {
        if ($tag && $tag->varianse && isset($tag->varianse->images) && is_array($tag->varianse->images) && count($tag->varianse->images) > 0) {
            $tag->image_url = $tag->varianse->images[0];
        }
        $tag->makeHidden('varianse');

        if ($tag && $tag->user && $tag->user->profile_image) {
            $tag->user->profile_image = Storage::url($tag->user->profile_image);
        }

        return $tag;
    }

    /**
     * Get NFC tags inventory for the company
     */
    public function index(Request $request): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $query = NfcInventory::where('company_id', $companyId)
            ->with(['varianse' => function ($q) {
                $q->select('id', 'images');
            }])
            ->with(['user' => function ($q) {
                $q->select('id', 'fname', 'lname', 'email', 'profile_image');
            }]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $searchTerm = $request->search;

            // Extract UUID from URL if search term contains a domain/path
            if (str_contains($searchTerm, '/')) {
                $searchTerm = basename($searchTerm);
            }

            $query->where(function ($q) use ($searchTerm) {
                $q->where('id', 'like', "%{$searchTerm}%")
                    ->orWhere(function ($subQ) use ($searchTerm) {
                        $subQ->whereNotNull('user_id')
                            ->whereHas('user', function ($userQ) use ($searchTerm) {
                                $userQ->where('fname', 'like', "%{$searchTerm}%")
                                    ->orWhere('lname', 'like', "%{$searchTerm}%")
                                    ->orWhere('email', 'like', "%{$searchTerm}%");
                            });
                    });
            });
        }

        $tags = $query->latest()->paginate(15);

        $tags->getCollection()->transform(function ($tag) {
            $tag = $this->appendImageUrl($tag);
            return $tag;
        });

        return response()->json([
            'message' => 'Company NFC tags retrieved successfully',
            'data'    => $tags,
        ]);
    }

    /**
     * Get a specific NFC tag details
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $tag = NfcInventory::where('id', $id)
            ->where('company_id', $companyId)
            ->with(['user' => function ($q) {
                $q->select('id', 'fName', 'lName', 'email', 'profile_image');
            }])
            ->with(['varianse' => function ($q) {
                $q->select('id', 'images');
            }])
            ->first();

        if (!$tag) {
            return response()->json(['message' => 'NFC tag not found'], 404);
        }

        $tag = $this->appendImageUrl($tag);

        return response()->json([
            'message' => 'NFC tag retrieved successfully',
            'data'    => $tag,
        ]);
    }

    /**
     * Assign NFC tag to employee
     */
    public function assign(Request $request): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $request->validate([
            'tag_id'  => 'required|exists:nfc_inventories,id',
            // Only this company's employees.
            'user_id' => ['required', \Illuminate\Validation\Rule::exists('employees', 'user_id')->where('company_id', $companyId)],
        ]);

        return DB::transaction(function () use ($request, $companyId) {
            $tag = NfcInventory::where('id', $request->tag_id)
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->first();

            if (!$tag) {
                return response()->json(['message' => 'NFC tag not found'], 404);
            }
            if (in_array($tag->status, NfcInventory::UNCLAIMABLE_STATUSES, true)) {
                return response()->json(['message' => 'This NFC tag is not available.'], 400);
            }

            $tag->update([
                'status'  => 'CLAIMED',
                'user_id' => $request->user_id,
            ]);

            $tag->load('varianse');
            $tag->load(['user' => function ($q) {
                $q->select('id', 'fName', 'lName', 'email', 'profile_image');
            }]);
            $tag = $this->appendImageUrl($tag);

            return response()->json([
                'message' => 'NFC tag assigned successfully',
                'data'    => $tag,
            ]);
        });
    }

    /**
     * Unassign NFC tag from employee
     */
    public function unassign(Request $request, string $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $tag = NfcInventory::where('id', $id)
            ->where('company_id', $companyId)
            ->first();

        if (!$tag) {
            return response()->json(['message' => 'NFC tag not found'], 404);
        }

        return DB::transaction(function () use ($tag) {
            $tag->update([
                'status'  => 'IN_STOCK',
                'user_id' => null,
            ]);

            $tag->load('varianse');
            $tag->load(['user' => function ($q) {
                $q->select('id', 'fName', 'mName', 'lName', 'email', 'profile_image');
            }]);
            $tag = $this->appendImageUrl($tag);

            return response()->json([
                'message' => 'NFC tag unassigned successfully',
                'data'    => $tag,
            ]);
        });
    }

    /**
     * Blacklist NFC tag
     */
    public function blacklist(Request $request, string $id): JsonResponse
    {
        $companyId = $this->getCompanyIdForAction($request->user());

        $tag = NfcInventory::where('id', $id)
            ->where('company_id', $companyId)
            ->first();

        if (!$tag) {
            return response()->json(['message' => 'NFC tag not found'], 404);
        }

        $tag->update([
            'status'     => 'BLACKLISTED',
        ]);

        $tag->load('varianse');
        $tag->load(['user' => function ($q) {
            $q->select('id', 'fName', 'mName', 'lName', 'email', 'profile_image');
        }]);
        $tag = $this->appendImageUrl($tag);

        return response()->json([
            'message' => 'NFC tag blacklisted successfully',
            'data'    => $tag,
        ]);
    }
}
