<?php

namespace Tests\Feature;

use App\Jobs\EnsureReservationQrCode;
use App\Models\ActivityLog;
use App\Models\Barber;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class ProductionHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-05-18 08:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_database_unique_constraint_rejects_duplicate_reservation_slot(): void
    {
        $barber = $this->createBarber();
        $clientA = User::factory()->create(['role' => 'client']);
        $clientB = User::factory()->create(['role' => 'client']);

        Reservation::create([
            'user_id' => $clientA->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'total_price' => 50.00,
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        Reservation::create([
            'user_id' => $clientB->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'pending',
            'total_price' => 50.00,
        ]);
    }

    public function test_booking_dispatches_retry_safe_qr_job_and_writes_activity(): void
    {
        Queue::fake();

        $client = User::factory()->create(['role' => 'client']);
        $barber = $this->createBarber();

        $this->actingAs($client)
            ->post('/book', [
                'barber_id' => $barber->id,
                'reservation_date' => '2026-05-18',
                'start_time' => '09:00',
                'end_time' => '09:30',
            ])
            ->assertRedirect();

        $reservation = Reservation::where('user_id', $client->id)->firstOrFail();

        Queue::assertPushed(EnsureReservationQrCode::class, fn ($job) => $job->reservationId === $reservation->id);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $client->id,
            'action' => 'reservation.created',
            'model_type' => Reservation::class,
            'model_id' => $reservation->id,
        ]);
    }

    public function test_qr_job_is_idempotent_and_retry_safe(): void
    {
        $reservation = $this->createReservation(User::factory()->create(['role' => 'client']), $this->createBarber());
        $reservation->forceFill(['qr_code' => null])->saveQuietly();

        $job = new EnsureReservationQrCode($reservation->id);
        $this->assertSame(3, $job->tries);

        $job->handle();
        $firstQrCode = $reservation->fresh()->qr_code;
        $job->handle();

        $this->assertNotEmpty($firstQrCode);
        $this->assertSame($firstQrCode, $reservation->fresh()->qr_code);
    }

    public function test_successful_stripe_webhook_is_signed_logged_and_idempotent(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test_secret']);

        $client = User::factory()->create(['role' => 'client']);
        $reservation = $this->createReservation($client, $this->createBarber());

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 50.00,
            'provider' => 'stripe',
            'transaction_id' => 'pi_webhook_hardened',
            'status' => 'pending',
        ]);

        $payload = json_encode([
            'id' => 'evt_hardened_success',
            'type' => 'payment_intent.succeeded',
            'data' => ['object' => ['id' => 'pi_webhook_hardened']],
        ]);
        $headers = ['Stripe-Signature' => $this->stripeSignature($payload, 'whsec_test_secret')];

        $server = [
            'HTTP_STRIPE_SIGNATURE' => $headers['Stripe-Signature'],
            'CONTENT_TYPE' => 'application/json',
        ];

        $this->call('POST', '/payments/webhook', [], [], [], $server, $payload)
            ->assertOk();
        $this->call('POST', '/payments/webhook', [], [], [], $server, $payload)
            ->assertOk();

        $this->assertDatabaseHas('webhook_events', [
            'event_id' => 'evt_hardened_success',
            'event_type' => 'payment_intent.succeeded',
            'status' => 'processed',
        ]);
        $this->assertDatabaseHas('payments', [
            'transaction_id' => 'pi_webhook_hardened',
            'status' => 'completed',
        ]);
        $this->assertDatabaseCount('webhook_events', 1);
    }

    public function test_qr_scan_rate_limit_is_enforced(): void
    {
        $barberUser = User::factory()->create(['role' => 'barber']);
        $reservation = $this->createReservation(
            User::factory()->create(['role' => 'client']),
            $this->createBarber($barberUser)
        );

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($barberUser)->get("/barber/check-in/{$reservation->qr_code}");
        }

        $this->actingAs($barberUser)
            ->get("/barber/check-in/{$reservation->qr_code}")
            ->assertTooManyRequests();
    }

    public function test_activity_log_service_records_role_changes(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'client']);

        $this->actingAs($admin);
        $user->update(['role' => 'barber']);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'user.role_changed',
            'model_type' => User::class,
            'model_id' => $user->id,
        ]);

        $this->assertSame('barber', ActivityLog::latest()->first()->new_values['role']);
    }

    private function createBarber(?User $user = null): Barber
    {
        $user ??= User::factory()->create(['role' => 'barber']);

        $barber = Barber::create([
            'user_id' => $user->id,
            'bio' => 'Hardening test barber',
            'experience_years' => 5,
        ]);

        Schedule::create([
            'barber_id' => $barber->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_available' => true,
        ]);

        return $barber;
    }

    private function createReservation(User $client, Barber $barber): Reservation
    {
        return Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'pending',
            'total_price' => 50.00,
        ]);
    }

    private function stripeSignature(string $payload, string $secret): string
    {
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);

        return "t={$timestamp},v1={$signature}";
    }
}
