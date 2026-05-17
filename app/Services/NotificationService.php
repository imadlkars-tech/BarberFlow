<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Collection;

class NotificationService
{
    public const EVENT_RESERVATION_CREATED = 'reservation.created';
    public const EVENT_RESERVATION_CONFIRMED = 'reservation.confirmed';
    public const EVENT_RESERVATION_CANCELLED = 'reservation.cancelled';
    public const EVENT_PAYMENT_COMPLETED = 'payment.completed';
    public const EVENT_REVIEW_CREATED = 'review.created';

    public function unreadForUser(int $userId): Collection
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();
    }

    public function markAsRead(Notification $notification): void
    {
        if (! $notification->is_read) {
            $notification->update(['is_read' => true]);
        }
    }

    public function markAllAsRead(int $userId): void
    {
        Notification::query()
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true]);
    }
}
