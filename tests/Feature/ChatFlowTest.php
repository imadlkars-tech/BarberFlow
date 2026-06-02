<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_and_barber_can_use_existing_conversation(): void
    {
        [$client, $barberUser, $conversation] = $this->createConversation();

        $this->actingAs($client)
            ->getJson('/chat/conversations')
            ->assertOk()
            ->assertJsonPath('conversations.data.0.id', $conversation->id);

        $this->actingAs($client)
            ->postJson("/chat/{$conversation->id}/message", ['body' => 'Hello from client'])
            ->assertCreated()
            ->assertJsonPath('message.body', 'Hello from client');

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $client->id,
            'body' => 'Hello from client',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $barberUser->id,
            'title' => 'New message',
        ]);

        $this->actingAs($barberUser)
            ->getJson("/chat/{$conversation->id}")
            ->assertOk()
            ->assertJsonPath('conversation.id', $conversation->id);
    }

    public function test_non_participants_cannot_read_conversation(): void
    {
        [, , $conversation] = $this->createConversation();
        $otherClient = User::factory()->create(['role' => 'client']);

        $this->actingAs($otherClient)
            ->getJson("/chat/{$conversation->id}")
            ->assertForbidden();
    }

    public function test_duplicate_message_submits_return_existing_message(): void
    {
        [$client, , $conversation] = $this->createConversation();

        $this->actingAs($client)
            ->postJson("/chat/{$conversation->id}/message", ['body' => 'Double click guard'])
            ->assertCreated();

        $this->actingAs($client)
            ->postJson("/chat/{$conversation->id}/message", ['body' => 'Double click guard'])
            ->assertOk();

        $this->assertSame(1, $conversation->messages()->count());
    }

    private function createConversation(): array
    {
        $client = User::factory()->create(['role' => 'client']);
        
        $proPlan = \App\Models\Plan::create([
            'name' => 'Pro',
            'slug' => 'pro',
            'price' => 19.99,
            'features' => ['chat_access' => true, 'max_bookings_month' => -1],
        ]);
        
        \App\Models\Subscription::create([
            'user_id' => $client->id,
            'plan_id' => $proPlan->id,
            'stripe_status' => 'active',
            'ends_at' => null,
        ]);

        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create([
            'user_id' => $barberUser->id,
            'bio' => 'Chat test barber',
            'experience_years' => 4,
        ]);

        $conversation = Conversation::create([
            'client_id' => $client->id,
            'barber_id' => $barber->id,
        ]);

        return [$client, $barberUser, $conversation];
    }
}
