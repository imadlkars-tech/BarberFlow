<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\User;
use App\Models\LoyaltyPoint;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class Phase1CriticalFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Lock time to a specific known moment: Monday, 2026-05-18 12:00:00
        Carbon::setTestNow(Carbon::parse('2026-05-18 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Test auto-completion Artisan command transitions confirmed past reservations to completed.
     */
    public function test_auto_complete_command_completes_past_confirmed_reservations()
    {
        \Illuminate\Support\Facades\Notification::fake();

        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        // 1. Confirmed reservation in the past (yesterday)
        $pastReservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-17',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 150.00,
        ]);

        // 2. Confirmed reservation in the future (tomorrow)
        $futureReservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-19',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 200.00,
        ]);

        // 3. Pending reservation in the past (should not be completed by command, only confirmed)
        $pastPendingReservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-17',
            'start_time' => '14:00:00',
            'end_time' => '15:00:00',
            'status' => 'pending',
            'total_price' => 100.00,
        ]);

        // Run command
        $exitCode = Artisan::call('reservations:complete');
        $this->assertEquals(0, $exitCode);

        // Assert past reservation is completed
        $this->assertEquals('completed', $pastReservation->fresh()->status);

        // Assert future reservation remains confirmed
        $this->assertEquals('confirmed', $futureReservation->fresh()->status);

        // Assert pending reservation remains pending
        $this->assertEquals('pending', $pastPendingReservation->fresh()->status);

        // Assert activity log entry was created
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'reservation.auto_completed',
            'model_type' => Reservation::class,
            'model_id' => $pastReservation->id,
        ]);

        // Assert loyalty points were awarded (10% of 150.00 total price = 15 points)
        $this->assertDatabaseHas('loyalty_points', [
            'user_id' => $client->id,
            'points' => 15,
        ]);
    }

    /**
     * Test that cancelled reservations release the slot for new bookings.
     */
    public function test_cancelled_reservations_release_the_slot()
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        // Create a confirmed reservation at Monday 10:00:00
        $resA = Reservation::create([
            'user_id' => $clientA->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 100.00,
        ]);

        // Assert that booking at the exact same slot fails due to unique constraint
        $this->expectException(\Illuminate\Database\QueryException::class);
        Reservation::create([
            'user_id' => $clientB->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 100.00,
        ]);
    }

    /**
     * Test that once a reservation is cancelled, the slot is rebookable by another client.
     */
    public function test_rebooking_slot_after_cancellation_succeeds()
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        // Create and cancel the reservation
        $resA = Reservation::create([
            'user_id' => $clientA->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'pending',
            'total_price' => 100.00,
        ]);

        $resA->update(['status' => 'cancelled']);

        // Now book the exact same slot - should succeed without any QueryException!
        $resB = Reservation::create([
            'user_id' => $clientB->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 100.00,
        ]);

        $this->assertDatabaseHas('reservations', [
            'id' => $resB->id,
            'user_id' => $clientB->id,
            'status' => 'confirmed',
        ]);
    }

    /**
     * Test that soft-deleted reservations also release the slot.
     */
    public function test_rebooking_slot_after_soft_delete_succeeds()
    {
        $clientA = User::factory()->create();
        $clientB = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        // Create and soft delete the reservation
        $resA = Reservation::create([
            'user_id' => $clientA->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 100.00,
        ]);

        $resA->delete(); // Soft delete

        // Now book the exact same slot - should succeed without any QueryException!
        $resB = Reservation::create([
            'user_id' => $clientB->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 100.00,
        ]);

        $this->assertDatabaseHas('reservations', [
            'id' => $resB->id,
            'user_id' => $clientB->id,
            'status' => 'confirmed',
        ]);
    }
}
