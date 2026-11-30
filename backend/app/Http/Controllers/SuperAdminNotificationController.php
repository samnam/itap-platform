<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SuperAdminNotificationController extends Controller
{
    public function __construct(
        protected PushNotificationService $pushService
    ) {}

    /**
     * Send notifications to users by IDs or to all individual/employee users.
     *
     * Request body:
     * - title: string (required)
     * - body: string (required)
     * - user_ids: int[] (optional) – list of user IDs to notify
     * - send_to_all: bool (optional) – if true, send to all individual/employee users with FCM tokens
     * - url: string (optional) – deep link or external URL to open when the notification is tapped.
     *   Use hosts admin.itap.qa, in.itap.qa, or app.itap.qa for in-app routes; other domains open in external browser.
     *
     * Either user_ids (non-empty) or send_to_all must be provided.
     */
    public function send(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'title'        => 'required|string|max:255',
            'body'         => 'required|string|max:5000',
            'user_ids'     => 'array',
            'user_ids.*'   => 'integer|exists:users,id',
            'send_to_all'  => 'boolean',
            'url'          => 'nullable|string|url|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $title       = $request->input('title');
        $body        = $request->input('body');
        $userIds     = $request->input('user_ids', []);
        $sendToAll   = (bool) $request->input('send_to_all', false);
        $url         = $request->filled('url') ? trim($request->input('url')) : null;

        if ($sendToAll) {
            $users = User::whereIn('type', ['individual', 'employee'])->get();
        } elseif (!empty($userIds)) {
            $users = User::whereIn('id', $userIds)->get();
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Either user_ids (non-empty) or send_to_all must be provided.',
            ], 422);
        }

        $extra = $url ? ['url' => $url] : [];

        $count = 0;
        foreach ($users as $user) {
            $this->pushService->sendToUser($user, $title, $body, 'super_admin_broadcast', $extra);
            $count++;
        }

        return response()->json([
            'success' => true,
            'message' => "Notification sent to {$count} user(s).",
            'count'   => $count,
        ]);
    }

    /**
     * Get history of all notifications sent across the system.
     * By default, only notifications to individual or employee users (excludes super_admin, companies).
     * Supports pagination, search, and read status filter.
     *
     * Query params:
     * - search: string (searches in notification title/body + notifiable user name/email/slug)
     * - per_page: int (default 20)
     * - read: 'read'|'unread' (filter by read status)
     */
    public function getHistory(Request $request): JsonResponse
    {
        // JOIN users to avoid N+1 / correlated subqueries; filter to individual/employee only
        $query = DatabaseNotification::query()
            ->join('users', function ($join) {
                $join->on('users.id', '=', 'notifications.notifiable_id')
                    ->where('notifications.notifiable_type', '=', 'App\Models\User')
                    ->whereIn('users.type', ['individual', 'employee']);
            })
            ->select('notifications.*')
            ->with('notifiable')
            ->latest('notifications.created_at');

        // Filter by read status
        $readFilter = strtolower((string) $request->input('read', ''));
        if ($readFilter === 'read') {
            $query->whereNotNull('notifications.read_at');
        } elseif ($readFilter === 'unread') {
            $query->whereNull('notifications.read_at');
        }

        // Search: notification title/body + notifiable user name, email, slug
        if ($request->filled('search')) {
            $search = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('notifications.data', 'like', $search)
                    ->orWhere('users.fName', 'like', $search)
                    ->orWhere('users.lName', 'like', $search)
                    ->orWhere('users.email', 'like', $search);
            });
        }

        $perPage = min((int) $request->input('per_page', 20), 100);

        // Cap the query at 30 seconds so a slow search can't hold the database.
        // MySQL calls the setting max_execution_time (ms); MariaDB max_statement_time (s).
        $mariadb = DB::connection()->getDriverName() === 'mariadb'
            || str_contains(strtolower((string) DB::selectOne('select version() as v')->v), 'mariadb');
        [$set, $reset] = $mariadb
            ? ['SET SESSION max_statement_time = 30', 'SET SESSION max_statement_time = 0']
            : ['SET SESSION max_execution_time = 30000', 'SET SESSION max_execution_time = 0'];
        DB::statement($set);
        try {
            $notifications = $query->paginate($perPage);
        } finally {
            DB::statement($reset);
        }

        return response()->json([
            'success' => true,
            'data'    => $notifications,
        ]);
    }
}
