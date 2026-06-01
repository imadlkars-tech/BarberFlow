<?php

namespace App\Listeners;

use App\Events\MessageSent;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class QueueMessageSentNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';
    public int $tries = 3;

    public function handle(MessageSent $event): void
    {
        app(NotificationService::class)->createForUser(
            $event->recipientId,
            'New message',
            'You have a new BarberFlow message.',
            NotificationService::EVENT_MESSAGE_RECEIVED,
            [
                'conversation_id' => $event->message->conversation_id,
                'message_id' => $event->message->id,
            ],
            true
        );
    }
}
