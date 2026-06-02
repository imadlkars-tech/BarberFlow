<?php

namespace Tests\Feature;

use App\Jobs\ProcessReservationReminder;
use App\Models\Reservation;
use App\Models\ReservationReminder;
use App\Models\User;
use App\Models\Barber;
use App\Notifications\ReservationReminderNotification;
use App\Services\ReminderService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ReminderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_email_reminder_preferences()
    {
        $user = User::factory()->create(['role' => 'client']);

        $response = $this->actingAs($user)->put(route('profile.preferences.update'), [
            'email_reminders' => false,
            'sms_reminders' => false,
        ]);

        $response->assertRedirect();
        $this->assertFalse($user->fresh()->wantsEmailReminders());
    }

    public function test_reminder_service_dispatches_jobs_for_eligible_reservations()
    {
        Bus::fake();

        $client = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 1]);

        // Create a reservation exactly 24 hours from now
        $now = Carbon::now();
        $target24h = $now->copy()->addHours(24);

        $reservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => $target24h->toDateString(),
            'start_time' => $target24h->toTimeString(),
            'end_time' => $target24h->copy()->addHour()->toTimeString(),
            'status' => 'confirmed',
            'total_price' => 100,
        ]);

        $service = new ReminderService();
        $dispatched = $service->dispatchDueReminders();

        $this->assertEquals(1, $dispatched);
        
        $this->assertDatabaseHas('reservation_reminders', [
            'reservation_id' => $reservation->id,
            'type' => '24h',
            'status' => 'pending',
        ]);

        Bus::assertDispatched(ProcessReservationReminder::class);
    }

    public function test_process_reminder_job_sends_notification_and_updates_status()
    {
        Notification::fake();

        $client = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 1]);

        $reservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 100,
        ]);

        $reminder = ReservationReminder::create([
            'reservation_id' => $reservation->id,
            'type' => '24h',
            'status' => 'pending',
        ]);

        $job = new ProcessReservationReminder($reminder);
        $job->handle();

        Notification::assertSentTo(
            [$client], ReservationReminderNotification::class
        );

        $this->assertEquals('sent', $reminder->fresh()->status);
        $this->assertNotNull($reminder->fresh()->sent_at);
    }

    public function test_opted_out_users_do_not_get_reminders_dispatched()
    {
        Bus::fake();

        $client = User::factory()->create([
            'notification_preferences' => ['email_reminders' => false]
        ]);
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 1]);

        $now = Carbon::now();
        $target24h = $now->copy()->addHours(24);

        $reservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => $target24h->toDateString(),
            'start_time' => $target24h->toTimeString(),
            'end_time' => $target24h->copy()->addHour()->toTimeString(),
            'status' => 'confirmed',
            'total_price' => 100,
        ]);

        $service = new ReminderService();
        $dispatched = $service->dispatchDueReminders();

        $this->assertEquals(0, $dispatched);
        Bus::assertNotDispatched(ProcessReservationReminder::class);
    }
}
