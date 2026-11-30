<?php

namespace App\Services;

use App\Mail\OrderStatusChangedMail;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Sends email and push notifications when order status changes.
 */
class OrderNotificationService
{
    public function __construct(
        protected PushNotificationService $pushService
    ) {}

    /**
     * Notify the order recipient (email + push if user has FCM token) about status change.
     *
     * @param Order $order The order with updated status
     * @param string $newStatus The new status (pending, processing, shipped, completed, cancelled)
     */
    public function notifyOrderStatusChanged(Order $order, string $newStatus): void
    {
        // 1. Send email to order email
        if (!empty($order->email)) {
            try {
                Mail::to($order->email)->send(new OrderStatusChangedMail($order, $newStatus));
            } catch (\Exception $e) {
                \Log::error("OrderNotificationService: failed to send email for order {$order->id} - " . $e->getMessage());
            }
        }

        // 2. Send push notification if user has FCM token
        $user = $this->resolveUser($order);
        if ($user) {
            $statusLabel = ucfirst(strtolower($newStatus));
            $title = 'Order Status Updated';
            $body = "Your order #{$order->id} status has been changed to {$statusLabel}.";
            $this->pushService->send(
                $user,
                $title,
                $body,
                'order_status_changed',
                ['order_id' => (string) $order->id, 'status' => $newStatus]
            );
        }
    }

    /**
     * Resolve the User for push notification (order.user_id or lookup by email).
     */
    protected function resolveUser(Order $order): ?User
    {
        if ($order->user_id) {
            return User::find($order->user_id);
        }
        if (!empty($order->email)) {
            return User::where('email', $order->email)->first();
        }
        return null;
    }
}
