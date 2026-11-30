<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Varianse;
use App\Models\NfcInventory;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB; // مهم جداً

class ProductController extends Controller
{
    /**
     * List all products with their variations.
     */
    public function index(Request $request): JsonResponse
    {
        // Eager load variances
        $products = Product::with('variances')->get(); 
        
        // Transform image paths to full URLs
        $products->transform(function ($product) {
            foreach ($product->variances as $variance) {
                if (!empty($variance->images)) {
                    $variance->images = array_map(function ($img) {
                        return filter_var($img, FILTER_VALIDATE_URL) ? $img : asset('storage/' . $img);
                    }, $variance->images);
                }
            }
            return $product;
        });
                    
        return response()->json([
            'message' => 'Products retrieved successfully',
            'data' => $products
        ]);
    }

    /**
     * Get a single product by ID or slug with its variants (public API).
     */
    public function show(string $idOrSlug): JsonResponse
    {
        $product = is_numeric($idOrSlug)
            ? Product::with('variances')->find($idOrSlug)
            : Product::with('variances')->where('slug', $idOrSlug)->first();

        if (!$product) {
            return response()->json([
                'message' => 'Product not found',
            ], 404);
        }

        // Transform image paths to full URLs
        foreach ($product->variances as $variance) {
            if (!empty($variance->images)) {
                $variance->images = array_map(function ($img) {
                    return filter_var($img, FILTER_VALIDATE_URL) ? $img : asset('storage/' . $img);
                }, $variance->images);
            }
        }

        return response()->json([
            'message' => 'Product retrieved successfully',
            'data' => $product,
        ]);
    }

    /**
     * Store a new product without adding any variant.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'          => ['required', 'string', 'max:255'],
            'subtitle'      => ['nullable', 'string'],
            'description'   => ['nullable', 'string'],
            'compatibility' => ['nullable', 'string'],

        ]);

        try {
            return DB::transaction(function () use ($validated, $request) {
                // 1. Create/Get Product
                $product = Product::firstOrCreate(
                    ['name' => $validated['name']],
                    [
                        'subtitle'      => $validated['subtitle'] ?? null,
                        'description'   => $validated['description'] ?? null,
                        'compatibility' => $validated['compatibility'] ?? null,
                    ]
                );

                // Note: Variant (variation) and NFC generation are NOT handled here.

                return response()->json([
                    'message' => 'Product created successfully',
                    'data'    => $product->load('variances') // send with empty variances relation
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Add a new Variant to existing Product OR update Qty of existing Variant.
     */
    public function addVariant(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'price'   => ['sometimes', 'numeric', 'min:0'],
            'qty'     => ['sometimes', 'integer', 'min:1'],
            'colors'  => ['nullable', 'string', 'hex_color'],
            'images'  => ['nullable', 'array'],
            'images.*' => ['image', 'max:4096'],
        ]);

        try {
            return DB::transaction(function () use ($validated, $request) {
                $product = Product::findOrFail($validated['product_id']);

                $imagePaths = [];
                if ($request->hasFile('images')) {
                    foreach ($request->file('images') as $image) {
                        $imagePaths[] = $image->store('product_images', 'public');
                    }
                }

                $variant = $product->variances()->firstOrCreate(
                    [
                        'price'  => $validated['price'],
                        'colors' => $validated['colors'] ?? null,
                    ],
                    ['qty' => 0]
                );

                $variant->increment('qty', $validated['qty']);
                if (!empty($imagePaths)) {
                    $variant->update([
                        'images' => array_merge($variant->images ?? [], $imagePaths)
                    ]);
                }

                // Generate NFC Records
                $nfcData = [];
                for ($i = 0; $i < $validated['qty']; $i++) {
                    $nfcData[] = [
                        'id'         => (string) \Illuminate\Support\Str::uuid(),
                        // 'variant_id' => $variant->id,
                        'status'     => 'IN_STOCK',
                        'assigned'   => false,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                NfcInventory::insert($nfcData);

                return response()->json([
                    'message' => 'Shipment added to physical inventory successfully',
                    'data'    => $product->load('variances')
                ], 200);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update Variant (Safe Update with Stock Logic).
     * Replaces the old 'updateVariance'.
     */
    public function updateVariant(Request $request, $id): JsonResponse
    {
        $validated = $request->validate([
            'price'   => ['sometimes', 'numeric', 'min:0'],
            'qty'     => ['sometimes', 'integer', 'min:0'],
            'colors'  => ['nullable', 'string', 'hex_color'],
            'images'  => ['nullable', 'array'],
            'images.*' => [
                'nullable',
                function ($attribute, $value, $fail) {
                    if ($value instanceof \Illuminate\Http\UploadedFile) {
                        $v = \Illuminate\Support\Facades\Validator::make(
                            ['file' => $value],
                            ['file' => ['image', 'max:4096']]
                        );
                        if ($v->fails()) {
                            $fail($v->errors()->first());
                        }
                    } elseif (!is_string($value) || $value === '') {
                        $fail('Each image must be an uploaded file or a non-empty string path.');
                    }
                },
            ],
        ]);

        try {
            return DB::transaction(function () use ($validated, $request, $id) {
                $variant = Varianse::lockForUpdate()->findOrFail($id);
                $oldQty = $variant->qty;

                $updateData = [];
                if (isset($validated['price']))  $updateData['price'] = $validated['price'];
                if (isset($validated['colors'])) $updateData['colors'] = $validated['colors'];
                
                // Image Replacement Logic
                // Old images that are no longer in the new set are automatically
                // deleted by the Varianse model trait on update.
                if ($request->hasFile('images')) {
                    $imagePaths = [];
                    foreach ($request->file('images') as $image) {
                        $imagePaths[] = $image->store('product_images', 'public');
                    }

                    $updateData['images'] = $imagePaths;
                } elseif (!empty($validated['images']) && is_string(reset($validated['images']))) {
                    // String paths (reorder or subset) – save as-is;
                    // trait will delete paths removed from the array.
                    $updateData['images'] = array_values(array_filter($validated['images'], fn ($v) => is_string($v) && $v !== ''));
                }

                // Inventory Stock Logic
                if (isset($validated['qty']) && $validated['qty'] != $oldQty) {
                    $newQty = $validated['qty'];
                    
                    if ($newQty > $oldQty) {
                        // Increase stock: Generate new UUID tags
                        $diff = $newQty - $oldQty;
                        $nfcData = [];
                        for ($i = 0; $i < $diff; $i++) {
                            $nfcData[] = [
                                'id'           => (string) \Illuminate\Support\Str::uuid(),
                                'variant_id'   => $variant->id,
                                'status'       => 'IN_STOCK',
                                'assigned'     => false,
                                'created_at'   => now(),
                                'updated_at'   => now(),
                            ];
                        }
                        NfcInventory::insert($nfcData);

                    } elseif ($newQty < $oldQty) {
                        // Decrease stock: Remove unsold tags
                        $diff = $oldQty - $newQty;
                        
                        $availableToDelete = NfcInventory::where('variant_id', $variant->id)
                            ->where('status', 'IN_STOCK')
                            ->where('assigned', false)
                            ->count();

                        if ($diff > $availableToDelete) {
                            throw new \Exception("Cannot reduce quantity to {$newQty}. Items already sold/assigned.");
                        }

                        // Remove newest unsold items first (LIFO)
                        NfcInventory::where('variant_id', $variant->id)
                            ->where('status', 'IN_STOCK')
                            ->where('assigned', false)
                            ->limit($diff)
                            ->orderBy('created_at', 'desc') 
                            ->delete();
                    }
                    $updateData['qty'] = $newQty;
                }

                $variant->update($updateData);

                return response()->json([
                    'message' => 'Variant updated successfully',
                    'data'    => $variant->fresh()->load('product')
                ]);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Delete Variant (Safe Delete).
     */
    public function deleteVariant($id): JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $variant = Varianse::lockForUpdate()->findOrFail($id);

                // Check for sold items
                $hasSoldItems = NfcInventory::where('variant_id', $id)
                    ->where(function ($query) {
                        $query->where('status', '!=', 'IN_STOCK')
                            ->orWhere('assigned', true);
                    })
                    ->exists();

                if ($hasSoldItems) {
                    return response()->json([
                        'message' => 'Cannot delete variant. Items have been sold.'
                    ], 403);
                }

                // Delete unsold inventory & variant
                NfcInventory::where('variant_id', $id)->delete();
                $variant->delete();

                return response()->json(['message' => 'Variant deleted successfully']);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => 'Error: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update basic product information (Name, Description...).
     */
    public function update(Request $request, $id): JsonResponse
    {
        $product = Product::findOrFail($id);

        $validated = $request->validate([
            'name'          => ['sometimes', 'string', 'max:255'],
            'subtitle'      => ['sometimes', 'nullable', 'string'],
            'description'   => ['sometimes', 'nullable', 'string'],
            'compatibility' => ['sometimes', 'nullable', 'string'],
        ]);

        $product->update($validated);

        return response()->json([
            'message' => 'Product basic info updated successfully',
            'data'    => $product
        ]);
    }

    /**
     * Destroy Product (SAFE VERSION).
     * Deletes product only if NONE of its variants have sold items.
     */
    public function destroy($id): JsonResponse
    {
        try {
            return DB::transaction(function () use ($id) {
                $product = Product::with('variances')->findOrFail($id);

                // 1. Check all variants for sold items
                foreach ($product->variances as $variant) {
                    $hasSoldItems = NfcInventory::where('variant_id', $variant->id)
                        ->where(function ($query) {
                            $query->where('status', '!=', 'IN_STOCK')
                                ->orWhere('assigned', true);
                        })
                        ->exists();

                    if ($hasSoldItems) {
                        throw new \Exception("Cannot delete Product. Variant ID {$variant->id} has sold items.");
                    }
                }

                // 2. Safe to delete: Clear Inventory and Variants, then Product
                // (Variant images are automatically deleted by the Varianse model trait on delete)
                foreach ($product->variances as $variant) {
                    NfcInventory::where('variant_id', $variant->id)->delete();
                    $variant->delete();
                }

                // Product delete cascades to variants (due to DB constraints), 
                // but manual cleanup is safer if constraints aren't perfect.
                $product->delete();

                return response()->json(['message' => 'Product and all stock deleted successfully']);
            });
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }
    }



    /**
     * Get NFC Tags for a specific Variant
     * Useful for Admin to pick IN_STOCK tags for fulfillment.
     * * Filter by status: ?status=IN_STOCK
     */
    public function getVariantInventory(Request $request, $id): JsonResponse
    {
        // 1. Check if Variant exists
        $variant = Varianse::findOrFail($id);

        // 2. Build Query
        $query = NfcInventory::where('variant_id', $id);

        // Optional: Filter by Status (e.g., ?status=IN_STOCK)
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // 3. Get Data (Paginated is better for performance)
        $tags = $query->latest()
            ->select('id', 'status', 'ASSIGNED', 'created_at') // Select specific fields
            ->paginate(50);

        return response()->json([
            'message' => 'Inventory retrieved successfully',
            'variant_name' => $variant->product->name ?? 'Unknown',
            'data' => $tags
        ]);
    }
}