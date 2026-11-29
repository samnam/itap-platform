<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** GET /api/admin/orders?status=&search=&per_page= */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(Order::STATUSES)],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $term = trim($data['search'] ?? '');

        $orders = Order::with('user:id,fName,lName,email,phone_num')
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('id', ltrim($term, '#'))->orWhere('email', 'like', "%$term%")->orWhere('phone_num', 'like', "%$term%")))
            ->latest()
            ->paginate($data['per_page'] ?? 20)
            ->withQueryString();

        return response()->json($orders);
    }

    /** GET /api/admin/orders-stats */
    public function stats(): JsonResponse
    {
        $by = Order::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status');

        return response()->json([
            'total_orders' => (int) $by->sum(),
            'pending' => (int) ($by['pending'] ?? 0),
            'processing' => (int) ($by['processing'] ?? 0),
            'shipped' => (int) ($by['shipped'] ?? 0),
            'completed' => (int) ($by['completed'] ?? 0),
        ]);
    }

    /** PUT /api/admin/orders/{order}/status {status} */
    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);

        $order->update([
            'status' => $data['status'],
            'out_for_delivery' => in_array($data['status'], ['shipped', 'completed'], true),
            'delivered' => $data['status'] === 'completed',
        ]);

        return response()->json(['message' => 'Order status updated', 'data' => $order->fresh('user:id,fName,lName,email,phone_num')]);
    }
}
