<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Varianse;
use App\Models\NfcInventory;
use App\Services\CardService;
use App\Services\OrderNotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use App\Traits\IssuesCards;
class OrderController extends Controller
{
    use IssuesCards;

    /** Most items in one order (orders reserve stock before any payment). */
    private const MAX_QTY = 10;

    /** Messages that are safe to show the customer. */
    private const CUSTOMER_ERRORS = ['Not enough stock for this variant', 'No available NFC tags in inventory.'];
    /**
     * List User Orders.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = Order::with(['varianse.product', 'nfcTags']) // Load related data
            ->where(function ($query) use ($request) {
                $query->where('user_id', $request->user()->id)
                      ->orWhere('email', $request->user()->email);
            })
            ->latest()
            ->get();

        return response()->json([
            'message' => 'Orders retrieved successfully',
            'data' => $orders
        ]);
    }

    /**
     * List All Orders (Super Admin).
     */
    public function superAdminIndex(Request $request): JsonResponse
    {
        $orders = Order::with(['user', 'varianse.product']) 
            ->when($request->status, function ($query, $status) {
                return $query->where('status', $status);
            })
            ->when($request->search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('id', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone_num', 'like', "%{$search}%")
                      ->orWhereHas('user', function ($userQuery) use ($search) {
                          $userQuery->where('name', 'like', "%{$search}%");
                      });
                });
            })
            ->latest();

        return response()->json([
            'message' => 'Orders retrieved successfully',
            'data'    => $orders
        ]);
    }
    /**
     * Store a new Order (Reserve Stock Only).
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        $validated = $request->validate([
            'varianse_id' => ['required', 'exists:varianses,id'],
            'qty'         => ['required', 'integer', 'min:1', 'max:'.self::MAX_QTY],
            'address'     => ['required', 'string', 'max:500'],
            'email'       => [$user ? 'nullable' : 'required', 'email', 'string', 'max:500'],
            'phone_num'   => [$user ? 'nullable' : 'required', 'string', 'max:500'],
        ]);

        $orderEmail = strtolower(trim($user ? $user->email : $validated['email']));
        $linkedUser = $user ?: User::where('email', $orderEmail)->first();

        try {
            return DB::transaction(function () use ($validated, $linkedUser, $orderEmail) {
                
                $variant = Varianse::lockForUpdate()->findOrFail($validated['varianse_id']);

                if ($variant->qty < $validated['qty']) {
                    return response()->json(['message' => 'Out of stock'], 400);
                }

                $orderPhone = $validated['phone_num'] ?? ($linkedUser ? $linkedUser->phone_num : null);

                $order = Order::create([
                    'user_id'     => $linkedUser ? $linkedUser->id : null,
                    'email'       => $orderEmail,
                    'phone_num'   => $orderPhone,
                    'varianse_id' => $variant->id,
                    'qty'         => $validated['qty'],
                    'total_cost'  => $variant->price * $validated['qty'],
                    'address'     => $validated['address'],
                    'status'      => 'pending'
                ]);

                // 4. Reserve Stock (Decrement Qty)
                $variant->decrement('qty', $validated['qty']);

                // ⚠️ NOTE: We DO NOT create cards here anymore.
                // Cards are created when the user scans them (Claiming).
                // NFC Tags are assigned by Admin later (Fulfillment).

                return response()->json([
                    'message' => 'Order created successfully',
                    'data'    => $order->load('varianse.product')
                ], 201);
            });
        } catch (\Throwable $e) {
            \Log::error('Order creation failed: '.$e->getMessage());

            return response()->json(['message' => 'Could not place the order. Please try again.'], 500);
        }
    }


    /**
     * Update an existing Order.
     */
    public function update(Request $request, $id, CardService $cardService): JsonResponse
    {
        $order = Order::findOrFail($id);
        $user = $request->user();

        // Check Authorization
        if ($user->id !== $order->user_id && !$user->is_super_admin) { 
             return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($order->status !== 'pending') {
            return response()->json(['message' => 'Only pending orders can be changed.'], 409);
        }

        $validated = $request->validate([
            'qty'     => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_QTY],
            'address' => ['sometimes', 'string', 'max:500']
        ]);

        try {
            $updatedOrder = DB::transaction(function () use ($validated, $order, $user, $cardService) {
                
                // 1. Update Address
                if (isset($validated['address'])) {
                    $order->address = $validated['address'];
                }

                // 2. Update Quantity Logic
                if (isset($validated['qty']) && $validated['qty'] != $order->qty) {
                    
                    $variant = Varianse::lockForUpdate()->find($order->varianse_id);
                    $price = $variant->price; 

                    $quantityDiff = $validated['qty'] - $order->qty;

                    // Case A: (Increase)
                    if ($quantityDiff > 0) {
                        if ($variant->qty < $quantityDiff) {
                            throw new \Exception('Not enough stock for this variant');
                        }
                        
                        $variant->decrement('qty', $quantityDiff);

                        // Create new cards based on the difference
                        for ($i = 0; $i < $quantityDiff; $i++) {
                            $dataForCard = [
                                'product_id' => $order->product_id,
                                'varianse_id' => $order->varianse_id
                            ] + $validated; 
                            
                            $cardService->createCard($user, $dataForCard, $order);
                        }
                    } 
                    // Case B: (Decrease)
                    else if ($quantityDiff < 0) {
                        $cardsToDeleteCount = abs($quantityDiff);
                        
                        // Return stock to inventory
                        $variant->increment('qty', $cardsToDeleteCount);

                        // Get latest cards created by this order to remove them
                        $cardsToDelete = Card::where('order_id', $order->id) 
                            ->latest()
                            ->take($cardsToDeleteCount)
                            ->get();

                        foreach ($cardsToDelete as $card) {
                            $card->forceDelete();
                        }
                    }

                    $order->qty = $validated['qty'];
                    $order->total_cost = $validated['qty'] * $price;
                }

                $order->save();
                return $order;
            });

            return response()->json([
                'message' => 'Order updated successfully',
                'data'    => $updatedOrder->load('varianse')
            ]);

        } catch (\Throwable $e) {
            if (in_array($e->getMessage(), self::CUSTOMER_ERRORS, true)) {
                return response()->json(['message' => $e->getMessage()], 400);
            }
            \Log::error('Order update failed: '.$e->getMessage());

            return response()->json(['message' => 'Could not update the order. Please try again.'], 500);
        }
    }

    /**
     * Cancel/Delete Order.
     */
    public function destroy(Request $request, $id): JsonResponse
    {
        try {
            return DB::transaction(function () use ($id, $request) {
                $order = Order::where('id', $id)
                    ->where('email', $request->user()->email) // Security check
                    ->firstOrFail();

                if ($order->status === 'cancelled') {
                    return response()->json(['message' => 'Order is already cancelled'], 400);
                }

                if (! in_array($order->status, ['pending', 'processing'], true)) {
                    // Shipped/delivered/completed orders have left the warehouse: no stock to restore.
                    return response()->json(['message' => 'This order can no longer be cancelled.'], 409);
                }

                // 1. Release Assigned NFC Tags (If Admin fulfilled it)
                // We fetch IDs from the pivot table
                $tagIds = $order->nfcTags()->pluck('nfc_inventories.id')->toArray();

                // 2. Refund Stock to Variant
                if ($order->varianse_id) {
                    Varianse::where('id', $order->varianse_id)->increment('qty', $order->qty);
                }

                // 3. Update Order Status to cancelled
                $order->update(['status' => 'cancelled']);

                // 4. Notify user (email + push if FCM token)
                app(OrderNotificationService::class)->notifyOrderStatusChanged($order, 'cancelled');

                return response()->json(['message' => 'Order cancelled and stock restored successfully']);
            });
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['message' => 'Order not found'], 404);
        } catch (\Throwable $e) {
            \Log::error('Order cancellation failed: '.$e->getMessage());

            return response()->json(['message' => 'Could not cancel the order. Please try again.'], 500);
        }
    }

}