<?php

namespace App\Services;

use App\Events\NotificationCreated;
use App\Models\Conversation;
use App\Models\Notification;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class NotificationService
{
    public const EVENT_RESERVATION_CREATED = 'reservation.created';
    public const EVENT_RESERVATION_CONFIRMED = 'reservation.confirmed';
    public const EVENT_RESERVATION_CANCELLED = 'reservation.cancelled';
    public const EVENT_PAYMENT_COMPLETED = 'payment.completed';
    public const EVENT_REVIEW_CREATED = 'review.created';
    public const EVENT_MESSAGE_RECEIVED = 'message.received';

    public function createForUser(
        int $userId,
        string $title,
        string $message,
        ?string $type = null,
        array $data = [],
        bool $deduplicate = false
    ): Notification
    {
        $hasOrganizationColumn = Schema::hasColumn('notifications', 'organization_id');
        $organizationId = $hasOrganizationColumn
            ? $this->resolveOrganizationId($userId, $data)
            : null;

        if ($deduplicate) {
            $existing = Notification::query()
                ->where('user_id', $userId)
                ->where('title', $title)
                ->where('message', $message)
                ->when($organizationId, fn ($query) => $query->where('organization_id', $organizationId))
                ->where('created_at', '>=', now()->subMinutes(10))
                ->latest()
                ->first();

            if ($existing) {
                Log::info('Duplicate notification suppressed.', [
                    'notification_id' => $existing->id,
                    'user_id' => $userId,
                    'type' => $type,
                ]);

                return $existing;
            }
        }

        $payload = [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'is_read' => false,
        ];

        if ($organizationId) {
            $payload['organization_id'] = $organizationId;
        }

        if (Schema::hasColumn('notifications', 'type')) {
            $payload['type'] = $type;
        }

        if (Schema::hasColumn('notifications', 'data')) {
            $payload['data'] = $data;
        }

        $notification = Notification::create($payload);

        Log::info('Notification created.', [
            'notification_id' => $notification->id,
            'user_id' => $userId,
            'type' => $type,
        ]);

        event(new NotificationCreated($notification));

        return $notification;
    }

    private function resolveOrganizationId(int $userId, array $data): ?int
    {
        if (app()->has('org_id')) {
            return (int) app('org_id');
        }

        if ($organizationId = $this->organizationIdFromData(Reservation::class, $data['reservation_id'] ?? null)) {
            return $organizationId;
        }

        if ($organizationId = $this->organizationIdFromData(Payment::class, $data['payment_id'] ?? null)) {
            return $organizationId;
        }

        if ($organizationId = $this->organizationIdFromData(Conversation::class, $data['conversation_id'] ?? null)) {
            return $organizationId;
        }

        return User::query()
            ->find($userId)
            ?->organizations()
            ->where('organizations.is_active', true)
            ->orderBy('organizations.id')
            ->value('organizations.id');
    }

    private function organizationIdFromData(string $modelClass, mixed $id): ?int
    {
        if (! is_numeric($id)) {
            return null;
        }

        $organizationId = $modelClass::acrossOrganizations()
            ->whereKey((int) $id)
            ->value('organization_id');

        return $organizationId ? (int) $organizationId : null;
    }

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
