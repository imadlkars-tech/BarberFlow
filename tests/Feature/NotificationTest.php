<?php

namespace Tests\Feature;

use App\Events\MessageSent;
use App\Models\Barber;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Listeners\QueueMessageSentNotification;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_service_creates_and_reads_notifications(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $service = app(NotificationService::class);

        $notification = $service->createForUser(
            $user->id,
            'Test notification',
            'This is a safe notification test.',
            NotificationService::EVENT_MESSAGE_RECEIVED
        );

        $this->assertDatabaseHas('notifications', [
            'id' => $notification->id,
            'user_id' => $user->id,
            'is_read' => false,
        ]);

        $service->markAsRead($notification);

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_notification_service_can_suppress_duplicates(): void
    {
        $user = User::factory()->create(['role' => 'client']);
        $service = app(NotificationService::class);

        $first = $service->createForUser(
            $user->id,
            'Payment completed',
            'Your BarberFlow payment has been completed.',
            NotificationService::EVENT_PAYMENT_COMPLETED,
            [],
            true
        );

        $second = $service->createForUser(
            $user->id,
            'Payment completed',
            'Your BarberFlow payment has been completed.',
            NotificationService::EVENT_PAYMENT_COMPLETED,
            [],
            true
        );

        $this->assertTrue($first->is($second));
        $this->assertDatabaseCount('notifications', 1);
    }

    public function test_message_sent_event_queues_notification_listener(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Queued notification barber',
            'experience_years' => 5,
        ]);
        $conversation = Conversation::create([
            'client_id' => $client->id,
            'barber_id' => $barber->id,
        ]);
        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $client->id,
            'body' => 'Queue-ready notification',
        ]);

        event(new MessageSent($message, $barberUser->id));

        $this->assertContains(
            ShouldQueue::class,
            class_implements(QueueMessageSentNotification::class)
        );
        $this->assertGreaterThanOrEqual(2, count(app('events')->getListeners(MessageSent::class)));
    }
}
