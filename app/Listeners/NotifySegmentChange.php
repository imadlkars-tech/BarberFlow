<?php

namespace App\Listeners;

use App\Events\CustomerSegmentUpdated;
use App\Services\NotificationService;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;

class NotifySegmentChange implements ShouldQueue
{
    public function __construct(private NotificationService $notifications) {}

    public function handle(CustomerSegmentUpdated $event): void
    {
        // Only notify admins when a customer moves into a high-risk segment
        if (! in_array($event->newSegment, ['at_risk', 'churned'])) {
            return;
        }

        $user = User::find($event->userId);
        if (! $user) {
            return;
        }

        // Notify all admins
        $admins = User::where('role', 'admin')->get();
        foreach ($admins as $admin) {
            $this->notifications->createForUser(
                $admin->id,
                'Customer at churn risk',
                "{$user->name} moved from '{$event->oldSegment}' to '{$event->newSegment}'. Consider a retention campaign.",
                NotificationService::EVENT_MESSAGE_RECEIVED,
                ['user_id' => $event->userId, 'segment' => $event->newSegment]
            );
        }
    }
}
