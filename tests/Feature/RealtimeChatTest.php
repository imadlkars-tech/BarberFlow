<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Conversation;
use App\Models\User;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\NotificationService;
use App\Events\MessageSent;
use App\Events\ChatTyping;
use App\Events\MessagesRead;
use App\Events\MessageReactionUpdated;
use App\Events\ConversationStatusUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RealtimeChatTest extends TestCase
{
    use RefreshDatabase;

    private User $client;
    private User $barberUser;
    private Conversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = User::factory()->create(['role' => 'client']);
        
        $proPlan = Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 19.99,
            'features' => ['chat_access' => true, 'max_bookings_month' => -1],
        ]);
        
        Subscription::create([
            'user_id' => $this->client->id,
            'plan_id' => $proPlan->id,
            'stripe_status' => 'active',
            'ends_at' => null,
        ]);

        $this->barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $this->barberUser->id,
            'bio' => 'Chat test barber',
            'experience_years' => 4,
        ]);

        $this->conversation = Conversation::create([
            'client_id' => $this->client->id,
            'barber_id' => $barber->id,
        ]);
    }

    public function test_client_can_send_message_and_broadcasts_sent_event(): void
    {
        Event::fake([MessageSent::class]);

        $response = $this->actingAs($this->client)
            ->postJson("/chat/{$this->conversation->id}/message", [
                'body' => 'Hello Real-Time World!',
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $this->conversation->id,
            'sender_id' => $this->client->id,
            'body' => 'Hello Real-Time World!',
        ]);

        Event::assertDispatched(MessageSent::class, function ($event) {
            return $event->message->body === 'Hello Real-Time World!'
                && $event->recipientId === $this->barberUser->id;
        });
    }

    public function test_typing_indicators_broadcast_successfully(): void
    {
        Event::fake([ChatTyping::class]);

        $response = $this->actingAs($this->client)
            ->postJson("/chat/{$this->conversation->id}/typing", [
                'typing' => true,
            ]);

        $response->assertOk();

        Event::assertDispatched(ChatTyping::class, function ($event) {
            return $event->conversationId === $this->conversation->id
                && $event->userId === $this->client->id
                && $event->typing === true;
        });
    }

    public function test_marking_messages_as_read_broadcasts_and_updates_receipts(): void
    {
        Event::fake([MessagesRead::class]);

        // Create an incoming message from the barber
        $incomingMessage = $this->conversation->messages()->create([
            'sender_id' => $this->barberUser->id,
            'body' => 'Incoming message',
        ]);

        $response = $this->actingAs($this->client)
            ->postJson("/chat/{$this->conversation->id}/read");

        $response->assertOk();
        $this->assertNotNull($incomingMessage->fresh()->read_at);

        Event::assertDispatched(MessagesRead::class, function ($event) use ($incomingMessage) {
            return $event->conversationId === $this->conversation->id
                && in_array($incomingMessage->id, $event->messageIds);
        });
    }

    public function test_attachment_upload_creates_record_and_associates_file(): void
    {
        Storage::fake('public');
        Event::fake([MessageSent::class]);

        $file = UploadedFile::fake()->create('style_fade.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($this->client)
            ->postJson("/chat/{$this->conversation->id}/message", [
                'body' => 'Check this new haircut suggestion!',
                'attachment' => $file,
            ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('message_attachments', [
            'file_name' => 'style_fade.jpg',
            'file_type' => 'image',
        ]);

        $message = $this->conversation->messages()->latest()->first();
        $attachment = $message->attachments()->first();
        Storage::disk('public')->assertExists($attachment->file_path);
    }

    public function test_message_reactions_can_be_toggled_and_broadcasted(): void
    {
        Event::fake([MessageReactionUpdated::class]);

        $message = $this->conversation->messages()->create([
            'sender_id' => $this->client->id,
            'body' => 'React to me!',
        ]);

        // Add Reaction
        $response = $this->actingAs($this->barberUser)
            ->postJson("/chat/message/{$message->id}/reaction", [
                'reaction' => '🔥',
            ]);

        $response->assertOk();
        $this->assertDatabaseHas('message_reactions', [
            'message_id' => $message->id,
            'user_id' => $this->barberUser->id,
            'reaction' => '🔥',
        ]);

        // Remove Reaction by toggling it again
        $response = $this->actingAs($this->barberUser)
            ->postJson("/chat/message/{$message->id}/reaction", [
                'reaction' => '🔥',
            ]);

        $response->assertOk();
        $this->assertDatabaseMissing('message_reactions', [
            'message_id' => $message->id,
            'user_id' => $this->barberUser->id,
            'reaction' => '🔥',
        ]);

        Event::assertDispatched(MessageReactionUpdated::class);
    }

    public function test_conversation_archiving_and_status_events(): void
    {
        Event::fake([ConversationStatusUpdated::class]);

        $response = $this->actingAs($this->client)
            ->putJson("/chat/{$this->conversation->id}/status", [
                'status' => 'archived',
            ]);

        $response->assertOk();
        $this->assertEquals('archived', $this->conversation->fresh()->status);

        Event::assertDispatched(ConversationStatusUpdated::class, function ($event) {
            return $event->conversationId === $this->conversation->id
                && $event->status === 'archived';
        });
    }

    public function test_non_participants_are_unauthorized_to_access_conversation(): void
    {
        $intruder = User::factory()->create(['role' => 'client']);

        $response = $this->actingAs($intruder)
            ->getJson("/chat/{$this->conversation->id}");

        $response->assertForbidden();
    }

    public function test_spam_protection_blocks_flagged_messages(): void
    {
        $response = $this->actingAs($this->client)
            ->postJson("/chat/{$this->conversation->id}/message", [
                'body' => 'Click this spam link to win viagra',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('body');
    }

    public function test_admin_can_monitor_conversations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->getJson("/admin/chat/conversations");

        $response->assertOk()
            ->assertJsonStructure(['conversations']);
    }
}
