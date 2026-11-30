<?php

namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Models\User;
use App\Models\Order;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Card;
use App\Models\NfcInventory;
use App\Services\OrderNotificationService;
use App\Services\SuperAdmin\CreateFakeCompanyNfcTagsService;
use App\Services\SuperAdmin\CreateRandomLeadsService;
use App\Services\SuperAdmin\FakeAnalyticsService;
use App\Services\SuperAdmin\SuperAdminBulkDeleteService;
use App\Services\SuperAdmin\SuperAdminFullDetailsService;
use App\Services\SuperAdmin\SuperAdminMediaService;
use App\Services\SuperAdmin\SuperAdminUserUpdateService;

class SuperAdminController extends Controller
{
    public function __construct(
        private readonly SuperAdminFullDetailsService $fullDetails,
        private readonly SuperAdminUserUpdateService $userUpdates,
        private readonly SuperAdminMediaService $media,
        private readonly SuperAdminBulkDeleteService $bulkDelete,
        private readonly CreateRandomLeadsService $createRandomLeads,
        private readonly FakeAnalyticsService $fakeAnalytics,
        private readonly CreateFakeCompanyNfcTagsService $createFakeCompanyNfcTags,
    ) {
    }
    /**
     * 1. Dashboard Overview (Statistics)
     */
    public function getAllStatistics(): JsonResponse
    {
        $userCountsByRole = User::query()
            ->whereIn('type', ['individual', 'employee', 'review'])
            ->selectRaw('type, COUNT(*) as c')
            ->groupBy('type')
            ->pluck('c', 'type');

        $companyCount = Company::count();

        $weightedTotal =
            (int) ($userCountsByRole['individual'] ?? 0) * 99
            + (int) ($userCountsByRole['employee'] ?? 0) * 249
            + (int) ($userCountsByRole['review'] ?? 0) * 999
            + $companyCount * 2999;

        return response()->json([
            'counts' => [
                'users'        => User::where('type', 'individual')->count(),
                'companies'    => $companyCount,
                'employees'    => Employee::count(),
                'orders'       => Order::count(),
                'active_cards' => Card::where('status', 'ACTIVE')->count(),
                'nfc_tags'     => NfcInventory::count(),
                'products'     => \App\Models\Product::count(),
                'revenue' => $weightedTotal,
            ],
            // Top 5 Recent Orders
            'recent_orders'    => Order::latest()
                                    ->take(5)
                                    ->with('user:id,fName,lName')
                                    ->get(),
            // Top 5 Recent Users
            'recent_users'     => User::where('type', 'individual')->latest()
                                    ->take(5)
                                    ->select('id', 'fName', 'email', 'created_at')
                                    ->get(),
        ]);
    }
    //
    /**
     * 2. Manage Orders
     * Supports filtering by Status and Searching.
     */
    public function getOrders(Request $request): JsonResponse
    {
        $query = Order::with('user:id,fName,lName,email,phone_num');

        // Filter by Status (pending, completed, shipped...)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Search: Order id, email, phone_num | User fName, lName, email, phone_num
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->leftJoin('users', 'orders.user_id', '=', 'users.id')
                ->where(function ($q) use ($search) {
                    $q->where('orders.id', 'like', $search)
                        ->orWhere('orders.email', 'like', $search)
                        ->orWhere('orders.phone_num', 'like', $search)
                        ->orWhere('users.fName', 'like', $search)
                        ->orWhere('users.lName', 'like', $search)
                        ->orWhere('users.email', 'like', $search)
                        ->orWhere('users.phone_num', 'like', $search);
                })
                ->select('orders.*');
        }

        return response()->json($query->latest()->paginate(20));
    }

    /**
     * Get Order Statistics
     * Returns counts for Total Orders, Pending, Processing, Shipped, and Completed.
     */
    public function getOrdersStats(): JsonResponse
    {
        return response()->json([
            'total_orders' => Order::count(),
            'pending'     => Order::whereRaw('LOWER(status) = ?', ['pending'])->count(),
            'processing'  => Order::whereRaw('LOWER(status) = ?', ['processing'])->count(),
            'shipped'     => Order::whereRaw('LOWER(status) = ?', ['shipped'])->count(),
            'completed'   => Order::whereRaw('LOWER(status) = ?', ['completed'])->count(),
        ]);
    }

    /**
     * 3. Manage Users
     * List all users with search and type filter.
     */
    public function getUsers(Request $request): JsonResponse
    {
        $query = User::query();

        // Search Name, Email, or Phone
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('fName', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone_num', 'like', "%{$search}%");
            });
        }

        // Filter by User Type (e.g., individual, admin)
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        return response()->json($query->latest()->paginate(20));
    }

    /**
     * Full snapshot for super admin.
     * User: GET /admin/users/{id}/full (default)
     * Company (same path, company primary key): GET /admin/users/{id}/full?account=company
     */
    public function getUserFullDetails(Request $request, string $id): JsonResponse
    {
        $request->validate([
            'account' => ['sometimes', 'string', 'in:user,company'],
        ]);

        $numericId = (int) $id;

        if ($request->query('account', 'user') === 'company') {
            return $this->fullDetails->companyFullDetails($numericId);
        }

        return $this->fullDetails->userFullDetails($numericId);
    }

    /**
     * Super admin: partial update of user profile fields; if the user is an employee,
     * also updates employee position (when sent), role, and status. Does not modify Company rows.
     * PUT /api/admin/users/{id}
     */
    public function updateUser(Request $request, string $id): JsonResponse
    {
        return $this->userUpdates->updateUser($request, (int) $id);
    }

    /**
     * Super admin: partial update of one card owned by the user (by card UUID).
     * PUT /api/admin/users/{id}/cards/{cardId}
     */
    public function updateUserCard(Request $request, string $userId, string $cardId): JsonResponse
    {
        return $this->userUpdates->updateUserCard($request, (int) $userId, $cardId);
    }

    /**
     * Super admin: set or remove user profile image (multipart: `image` file, or `remove`=true to clear).
     * POST /api/admin/users/{id}/profile-image
     */
    public function updateUserProfileImage(Request $request, string $id): JsonResponse
    {
        $user = User::query()->findOrFail((int) $id);

        return $this->media->updateUserProfileImage($request, $user);
    }

    /**
     * Super admin: set or remove company logo (multipart: `logo` file, or `remove`=true).
     * POST /api/admin/companies/{id}/logo
     */
    public function updateCompanyLogo(Request $request, string $id): JsonResponse
    {
        $company = Company::query()->findOrFail((int) $id);

        return $this->media->updateCompanyLogo($request, $company);
    }

    /**
     * Super admin: set or remove card profile/cover images for a user-owned card.
     * POST /api/admin/users/{userId}/cards/{cardId}/images
     */
    public function updateUserCardImages(Request $request, string $userId, string $cardId): JsonResponse
    {
        $card = Card::query()
            ->whereKey($cardId)
            ->where('user_id', (int) $userId)
            ->firstOrFail();

        return $this->media->updateCardImages($request, $card);
    }

    /**
     * Super admin: set or remove card profile/cover for a company master card (user_id null).
     * POST /api/admin/companies/{companyId}/cards/{cardId}/images
     */
    public function updateCompanyCardImages(Request $request, string $companyId, string $cardId): JsonResponse
    {
        $card = Card::query()
            ->whereKey($cardId)
            ->where('company_id', (int) $companyId)
            ->whereNull('user_id')
            ->firstOrFail();

        return $this->media->updateCardImages($request, $card);
    }

    /**
     * 4. Unified Search: Companies, Employees, Individuals
     * Search: email, name, phone_num
     * Filter by type: companies | employees | individuals (omit for all)
     * Route: GET /search?search=...&type=...&company_id=...&with_has_notification=true
     *
     * with_has_notification=true appends has_notification (bool) to each result,
     * indicating whether the user has push notifications enabled on the mobile app
     * (i.e. they have a registered FCM token). Not applicable to companies.
     */
    public function getUnifiedSearch(Request $request): JsonResponse
    {
        $search              = $request->filled('search') ? '%' . trim($request->search) . '%' : null;
        $companyId           = $request->filled('company_id') ? $request->company_id : null;
        $type                = $request->filled('type') ? strtolower($request->type) : null;
        $perPage             = $request->input('per_page', 20);
        $withHasNotification = $request->boolean('with_has_notification');

        $response = [];

        if (!$type || $type === 'companies') {
            $companiesQuery = Company::withCount(['employees', 'cards']);
            if ($search) {
                $companiesQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', $search)
                        ->orWhere('email', 'like', $search)
                        ->orWhere('phone_num', 'like', $search);
                });
            }
            $response = $companiesQuery->latest()->paginate($perPage);
        }

        if (!$type || $type === 'employees') {
            $userSelect     = 'id,fName,lName,email,phone_num,profile_image,profile_url_slug';
            $userSelectFcm  = $userSelect . ',fcm_token';

            $employeesQuery = Employee::with([
                'user:' . ($withHasNotification ? $userSelectFcm : $userSelect),
                'company:id,name,slug',
            ]);

            $employeesQuery->with('user.metadata');

            if ($companyId) {
                $employeesQuery->where('company_id', $companyId);
            }
            if ($search) {
                $employeesQuery->where(function ($q) use ($search) {
                    $q->whereHas('user', function ($u) use ($search) {
                        $u->where('fName', 'like', $search)
                            ->orWhere('lName', 'like', $search)
                            ->orWhere('email', 'like', $search)
                            ->orWhere('phone_num', 'like', $search);
                    })
                    ->orWhereHas('company', function ($c) use ($search) {
                        $c->where('name', 'like', $search);
                    });
                });
            }

            $result = $employeesQuery->latest()->paginate($perPage);

            if ($withHasNotification) {
                $result->getCollection()->transform(function ($employee) {
                    $employee->has_notification = !is_null($employee->user?->fcm_token);
                    if ($employee->user) {
                        unset($employee->user->fcm_token);
                    }
                    return $employee;
                });
            }

            $response = $result;
        }

        if (!$type || $type === 'individuals' || $type === 'review') {
            $individualsQuery = User::where('type', $type === 'individuals' ? 'individual' : 'review');

            $individualsQuery->selectRaw('*, (fcm_token IS NOT NULL) as has_notification')
                ->with('metadata');

            if ($search) {
                $individualsQuery->where(function ($q) use ($search) {
                    $q->where('fName', 'like', $search)
                        ->orWhere('email', 'like', $search)
                        ->orWhere('phone_num', 'like', $search);
                });
            }

            $response = $individualsQuery->latest()->paginate($perPage);
        }

        return response()->json($response);
    }

    /**
     * Get total counts for companies, employees, individuals.
     * Route: GET /search/counts
     */
    public function getSearchCounts(Request $request): JsonResponse
    {
        return response()->json([
            'companies'   => Company::count(),
            'employees'   => Employee::count(),
            'individuals' => User::where('type', 'individual')->count(),
            'review' => User::where('type', 'review')->count(),
        ]);
    }

    /**
     * 5. Toggle User Status (Ban/Unban)
     * Revokes API tokens immediately if user is banned.
     */
    public function toggleUserStatus($id): JsonResponse
    {
        $user = User::findOrFail($id);

        // Toggle Logic
        $newStatus = ($user->status === 'active') ? 'banned' : 'active';
        $user->update(['status' => $newStatus]);

        // Security: Kill active sessions if banned
        if ($newStatus === 'banned') {
            $user->tokens()->delete();
        }

        return response()->json([
            'message' => "User is now {$newStatus}",
            'data'    => $user
        ]);
    }

    /**
     * 6. Update Order Status
     * Workflow: pending -> processing -> shipped -> completed
     * Sends email and push notification (FCM) when user has fcm_token.
     */
    public function updateOrderStatus(Request $request, $id, OrderNotificationService $notificationService): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:pending,processing,shipped,completed,cancelled'
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);

        $notificationService->notifyOrderStatusChanged($order, $request->status);

        return response()->json([
            'message' => 'Order status updated',
            'data'    => $order
        ]);
    }

    /**
     * 7. Bulk-delete users (individual, employee, review) by list of IDs.
     * Default: each id matches employees.id first (employee list rows), else users.id.
     * Optional id_kind=user or id_kind=employee to force one interpretation.
     * POST /admin/users/bulk-delete  { ids: [1, 2, 3], id_kind?: "user"|"employee" }
     */
    public function bulkDeleteUsers(Request $request): JsonResponse
    {
        return $this->bulkDelete->bulkDeleteUsers($request);
    }

    /**
     * 8. Bulk-delete companies by list of IDs.
     * POST /admin/companies/bulk-delete  { ids: [1, 2, 3] }
     */
    public function bulkDeleteCompanies(Request $request): JsonResponse
    {
        return $this->bulkDelete->bulkDeleteCompanies($request);
    }

    /**
     * Create random demo leads for a company (Qatar coordinates, card slugs).
     * POST /admin/leads/random  { company_id, number_of_leads }
     */
    public function createRandomLeads(Request $request): JsonResponse
    {
        if (! config('itap.allow_demo_data')) {
            return response()->json(['message' => 'Demo data tools are disabled on this server.'], 403);
        }

        return $this->createRandomLeads->createFromRequest($request);
    }

    /**
     * Generate fake spiky analytics for a company (hourly stats, visits, locations).
     * POST /admin/analytics/fake  { company_id, days?, clear? }
     */
    public function createFakeAnalytics(Request $request): JsonResponse
    {
        if (! config('itap.allow_demo_data')) {
            return response()->json(['message' => 'Demo data tools are disabled on this server.'], 403);
        }

        return $this->fakeAnalytics->createFromRequest($request);
    }

    /**
     * Create NFC inventory tags pre-assigned to a company (demo / fake stock).
     * POST /admin/nfc-tags/fake-claimed  { company_id, number_of_nfc_tags }
     */
    public function createFakeClaimedNfcTags(Request $request): JsonResponse
    {
        if (! config('itap.allow_demo_data')) {
            return response()->json(['message' => 'Demo data tools are disabled on this server.'], 403);
        }

        return $this->createFakeCompanyNfcTags->createFromRequest($request);
    }
}