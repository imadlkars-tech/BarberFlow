<?php

namespace App\Listeners;

use App\Events\NotificationCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class LogNotificationCreated implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';

    public function handle(NotificationCreated $event): void
    {
        Log::info('NotificationCreated event processed.', [
            'notification_id' => $event->notification->id,
            'user_id' => $event->notification->user_id,
        ]);
    }
}
