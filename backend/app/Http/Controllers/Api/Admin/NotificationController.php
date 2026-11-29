<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\PushNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

class NotificationController extends Controller
{
    /** GET /api/admin/notifications/history?per_page= -> {success, data: paginator} */
    public function history(Request $request): JsonResponse
    {
        $perPage = min(max((int) $request->input('per_page', 20), 1), 100);

        $page = DatabaseNotification::query()
            ->with('notifiable')
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return response()->json(['success' => true, 'data' => $page]);
    }

    /**
     * POST /api/admin/notifications/send {title, body, user_ids?: int[], all?: bool}
     * Payload field names to confirm against the legacy route list.
     */
    public function send(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'body' => ['required', 'string', 'max:1000'],
            'user_ids' => ['required_without:all', 'array', 'max:5000'],
            'user_ids.*' => ['integer'],
            'all' => ['sometimes', 'boolean'],
        ]);

        $recipients = User::query()
            ->whereNotNull('fcm_token')
            ->when(empty($data['all']), fn ($q) => $q->whereIn('id', $data['user_ids'] ?? []))
            ->get();

        Notification::send($recipients, new PushNotification($data['title'], $data['body'], ['type' => 'admin_broadcast']));

        return response()->json(['success' => true, 'message' => 'Notification sent', 'sent_count' => $recipients->count()]);
    }
}
