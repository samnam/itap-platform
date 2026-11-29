<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Card;
use App\Models\Company;
use App\Models\Employee;
use App\Models\NfcTag;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class StatisticsController extends Controller
{
    /** GET /api/admin/statistics */
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'counts' => [
                'users' => User::where('type', User::TYPE_INDIVIDUAL)->count(),
                'companies' => Company::count(),
                'employees' => Employee::count(),
                'orders' => Order::count(),
                'active_cards' => Card::where('status', 'ACTIVE')->count(),
                'nfc_tags' => NfcTag::count(),
                'products' => Product::count(),
                // Legacy reports 143,594 with only 6 orders (~500 total), so its formula is unknown.
                // Here: sum of completed orders. Confirm the intended definition.
                'revenue' => (int) round((float) Order::where('status', 'completed')->sum('total_cost')),
            ],
            'recent_orders' => Order::with('user:id,fName,lName')->latest()->limit(5)->get(),
            'recent_users' => User::where('type', '!=', User::TYPE_SUPER_ADMIN)
                ->latest()->limit(5)->get(['id', 'fName', 'email', 'created_at'])
                ->map->only(['id', 'fName', 'email', 'created_at']),
        ]);
    }
}
