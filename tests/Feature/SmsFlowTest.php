<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\SmsDelivery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SmsFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_sms_preferences_and_phone_number()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->put('/profile/preferences', [
            'email_reminders' => true,
            'sms_reminders' => true,
            'phone_number' => '+1234567890',
        ]);

        $response->assertRedirect();
        $this->assertEquals('+1234567890', $user->fresh()->phone_number);
        $this->assertTrue($user->fresh()->wantsSmsReminders());
    }

    public function test_confirmation_sms_job_is_dispatched()
    {
        Queue::fake();

        $user = User::factory()->create([
            'phone_number' => '+1112223333',
            'notification_preferences' => ['sms_reminders' => true],
        ]);

        $reservation = Reservation::factory()->create([
            'user_id' => $user->id,
            'status' => 'pending'
        ]);

        $reservation->update(['status' => 'confirmed']);

        Queue::assertPushed(\App\Jobs\SendSmsJob::class, function ($job) {
            return $job->delivery->type === 'confirmation' &&
                   $job->delivery->phone_number === '+1112223333';
        });
    }

    public function test_cancellation_sms_job_is_dispatched()
    {
        Queue::fake();

        $user = User::factory()->create([
            'phone_number' => '+1112223333',
            'notification_preferences' => ['sms_reminders' => true],
        ]);

        $reservation = Reservation::factory()->create([
            'user_id' => $user->id,
            'status' => 'confirmed'
        ]);

        $reservation->update(['status' => 'cancelled']);

        Queue::assertPushed(\App\Jobs\SendSmsJob::class, function ($job) {
            return $job->delivery->type === 'cancellation';
        });
    }

    public function test_mock_provider_sends_sms_successfully()
    {
        $user = User::factory()->create();
        $reservation = Reservation::factory()->create(['user_id' => $user->id]);

        $delivery = SmsDelivery::create([
            'user_id' => $user->id,
            'reservation_id' => $reservation->id,
            'type' => 'test',
            'phone_number' => '+1234567890',
            'status' => 'pending',
        ]);

        $job = new \App\Jobs\SendSmsJob($delivery, 'Test message');
        $provider = new \App\Services\Sms\MockSmsProvider();
        
        $job->handle($provider);

        $this->assertEquals('sent', $delivery->fresh()->status);
        $this->assertNotNull($delivery->fresh()->provider_message_id);
    }
}
