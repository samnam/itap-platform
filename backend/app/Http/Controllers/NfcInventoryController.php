<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;
use App\Models\NfcInventory;
use App\Models\Varianse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class NfcInventoryController extends Controller
{
    /**
     * List physical tags (Available, Linked, Damaged).
     * GET /api/admin/nfc-tags
     */
    public function index(Request $request): JsonResponse
    {
        // 1. Prepare List Query (Filtered)
        $query = NfcInventory::query();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('variant_id')) {
            $query->where('variant_id', $request->variant_id);
        }

        if ($request->filled('batch')) {
            $query->where('batch', 'like', '%' . $request->batch . '%');
        }

        if ($request->filled('assigned')) {
            $query->where('assigned', $request->assigned);
        }

        // Search by id or slug (claimed_slug from user.profile_url_slug / company.slug)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhereHas('user', fn($u) => $u->where('profile_url_slug', 'like', "%{$search}%"))
                    ->orWhereHas('company', fn($c) => $c->where('slug', 'like', "%{$search}%"));
            });
        }

        $items = $query
            ->with([
                'user:id,profile_url_slug',
                'company:id,slug',
            ])
            ->latest()
            ->paginate(50);

        // Map claimed_slug from user or company (no N+1: relationships eager-loaded)
        $items->getCollection()->transform(function ($item) {
            $item->claimed_slug = $item->user_id
                ? ($item->user?->profile_url_slug)
                : ($item->company_id ? $item->company?->slug : null);
            return $item;
        });

        // 2. Calculate Global Statistics
        // Fetch counts grouped by status to avoid filtering effects
        $statusCounts = NfcInventory::query()
            ->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status'); // Returns: ['AVAILABLE' => 50, 'CLAIMED' => 20]

        // 3. Return Response
        return response()->json([
            'statistics' => [
                // Optimization: Sum the specific counts instead of running a new DB query
                'total'     => $statusCounts->sum(),
                'by_status' => $statusCounts
            ],
            'items' => $items
        ]);
    }

    /**
     * Generate a random UUID not present in the NfcInventory 'id' column.
     * GET /api/admin/nfc-tag/generate-unique
     */
    public function getNfcTag(Request $request): JsonResponse
    {
        $uuid = $this->generateUniqueNfcTagId();
        return response()->json(['unique_id' => $uuid]);
    }

    /**
     * Helper: Generate a UUID not present in the NFC inventory IDs.
     */
    private function generateUniqueNfcTagId(): string
    {
        do {
            $uuid = (string) Str::uuid();
        } while (NfcInventory::where('id', $uuid)->exists());

        return $uuid;
    }

    /**
     * Add a burned NFC tag to the inventory.
     * The tag is assumed to already be programmed ("burned") and is immediately marked as assigned.
     * POST /api/admin/nfc-tags/add-burned
     */
    public function addBurnedNfcTag(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id'         => ['required', 'string', 'uuid'],
            'batch'      => ['nullable', 'string'],
            'variant_id' => ['required', 'integer', 'exists:varianses,id'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
        ]);

        $tag = [
            'id'         => $validated['id'],
            'variant_id' => $validated['variant_id'],
            'assigned'   => 1,
            'status'     => 'IN_STOCK',
            'batch'      => $validated['batch'] ?? 'General',
            'company_id' => $validated['company_id'] ?? null,
        ];

        // Prevent duplicate insert (id should be unique)
        if (NfcInventory::where('id', $tag['id'])->exists()) {
            return response()->json([
                'message' => 'Tag with this ID already exists.',
                'tag_id'  => $tag['id']
            ], 409);
        }

        NfcInventory::create($tag);

        return response()->json([
            'message' => 'Successfully added burned NFC tag.',
            'batch'   => $tag['batch'],
            'tag_id'  => $tag['id'],
        ], 201);
    }

    /**
     * Get all unique batch names as an array of strings.
     * GET /api/admin/nfc-tags/batches
     */
    public function getBatches(Request $request): JsonResponse
    {
        $batches = NfcInventory::query()
            ->distinct()
            ->pluck('batch')
            ->filter()
            ->toArray();

        return response()->json($batches);
    }


    /**
     * Get a single NFC tag by ID.
     * GET /api/admin/nfc-tags/{id}
     */
    public function show($id): JsonResponse
    {
        $tag = NfcInventory::with(['user', 'company'])->findOrFail($id);

        $response = $tag->toArray();
        $response['user_name'] = $tag->user?->name;
        $response['company_name'] = $tag->company?->name;

        return response()->json($response);
    }
    /**
     * Get companies information.
     * GET /api/admin/nfc-tags/companies
     */
    public function showCompanies(): JsonResponse
    {
        $companies = Company::whereIn('id', function ($query) {
            $query->select('company_id')
                ->from('nfc_inventories')
                ->whereNotNull('company_id')
                ->distinct();
        })->get(['id', 'name', 'logo']);

        $response = $companies->map(function ($company) {
            return [
                'id' => $company->id,
                'name' => $company->name,
                'image' => $company->logo_url,
            ];
        });

        return response()->json($response);
    }
    /**
     * Get counts of assigned and claimed NFC tags, grouped by batch and variant.
     * POST /api/admin/nfc-tags/counts
     */
    public function indexCounts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'batch' => ['nullable', 'string'],
        ]);
        $batchFilter = $validated['batch'] ?? null;

        $assigned_count = NfcInventory::where('assigned', 1)
            ->whereNull('user_id')
            ->whereNull('company_id')
            ->where('status', 'IN_STOCK')
            ->count();

        $assignedVariantsByBatch = NfcInventory::where('assigned', 1)
            ->where('status', 'IN_STOCK')
            ->whereNotNull('variant_id')
            ->when($batchFilter, function ($query) use ($batchFilter) {
                $query->whereRaw("COALESCE(batch, 'General') = ?", [$batchFilter]);
            })
            ->selectRaw("COALESCE(batch, 'General') as batch, variant_id, COUNT(*) as assigned_count")
            ->groupByRaw("COALESCE(batch, 'General'), variant_id")
            ->get()
            ->groupBy('batch')
            ->map(function ($items) {
                return $items->map(function ($item) {
                    return [
                        'variant_id' => $item->variant_id,
                        'assigned_count' => (int) $item->assigned_count,
                    ];
                })->values();
            });

        $batch_counts = NfcInventory::query()
            ->when($batchFilter, function ($query) use ($batchFilter) {
                $query->whereRaw("COALESCE(batch, 'General') = ?", [$batchFilter]);
            })
            ->selectRaw("
                COALESCE(batch, 'General') as batch,
                SUM(CASE WHEN status = 'IN_STOCK' AND assigned = 1 AND user_id IS NULL AND company_id IS NULL THEN 1 ELSE 0 END) as assigned_count
            ")
            ->groupByRaw("COALESCE(batch, 'General')")
            ->orderBy('batch')
            ->get()
            ->map(function ($item) use ($assignedVariantsByBatch) {
                return [
                    'batch' => $item->batch,
                    'assigned_count' => (int) $item->assigned_count,
                    'assigned_variants' => $assignedVariantsByBatch->get($item->batch, collect()),
                ];
            });

        // Get variants in pending orders with their quantities
        $pending_order_variants = \App\Models\Order::where('status', 'PENDING')
            ->whereNotNull('varianse_id')
            ->selectRaw('varianse_id as variant_id, COUNT(*) as order_count, SUM(qty) as total_qty')
            ->groupBy('varianse_id')
            ->get()
            ->map(function ($item) {
                return [
                    'variant_id' => $item->variant_id,
                    'order_count' => $item->order_count,
                    'total_qty' => $item->total_qty
                ];
            });

        return response()->json([
            'assigned_count' => $assigned_count,
            'claimed_count' => NfcInventory::where('status', 'CLAIMED')->count(),
            'batch_counts' => $batch_counts,
            'pending_order_variants' => $pending_order_variants
        ]);
    }

    /**
     * Update an NFC inventory tag's variant_id and company_id.
     * PUT /api/admin/nfc-tags/{tag_id}
     */
    public function update(Request $request, string $tag_id): JsonResponse
    {
        $validated = $request->validate([
            'variant_id' => ['nullable', 'integer', 'exists:varianses,id'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
        ]);

        $tag = NfcInventory::findOrFail($tag_id);

        $updateData = [];
        if (array_key_exists('variant_id', $validated)) {
            $updateData['variant_id'] = $validated['variant_id'];
        }
        if (array_key_exists('company_id', $validated)) {
            $updateData['company_id'] = $validated['company_id'];
        }

        if (empty($updateData)) {
            return response()->json([
                'message' => 'No valid fields provided for update.',
            ], 422);
        }

        $tag->update($updateData);

        return response()->json([
            'message' => 'Tag updated successfully.',
            'tag' => $tag->fresh(),
        ]);
    }

    /**
     * Increase stock for a variant by setting a higher quantity.
     * PUT /api/admin/nfc-tags/variants/{variant_id}/stock
     */
    public function updateVariantStock(Request $request, int $variant_id): JsonResponse
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        try {
            return DB::transaction(function () use ($validated, $variant_id) {
                $variant = Varianse::lockForUpdate()->findOrFail($variant_id);
                $currentQty = (int) $variant->qty;
                $newQty = (int) $validated['qty'];

                if ($newQty <= $currentQty) {
                    return response()->json([
                        'message' => 'New stock quantity must be greater than current stock quantity.',
                        'current_qty' => $currentQty,
                        'requested_qty' => $newQty,
                    ], 422);
                }

                $variant->update(['qty' => $newQty]);

                return response()->json([
                    'message' => 'Stock updated successfully.',
                    'variant_id' => $variant->id,
                    'previous_qty' => $currentQty,
                    'updated_qty' => $newQty,
                ]);
            });
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Variant not found.',
            ], 404);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Failed to update stock.',
                'error' => $e->getMessage(),
            ], 400);
        }
    }
}
