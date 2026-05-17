<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_client_can_create_reschedule_and_cancel_reservation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barber = $this->createBarber();

        $this->actingAs($client)
            ->post('/book', [
                'barber_id' => $barber->id,
                'reservation_date' => '2026-05-18',
                'start_time' => '09:00',
                'end_time' => '09:30',
            ])
            ->assertRedirect(route('dashboard'));

        $reservation = Reservation::where('user_id', $client->id)->firstOrFail();

        $this->assertSame($barber->id, $reservation->barber_id);
        $this->assertSame('pending', $reservation->status);
        $this->assertEquals(25.00, (float) $reservation->total_price);

        $this->actingAs($client)
            ->put("/reservations/{$reservation->id}/reschedule", [
                'reservation_date' => '2026-05-18',
                'start_time' => '10:00',
                'end_time' => '10:30',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('reservations', [
            'id' => $reservation->id,
            'start_time' => '10:00',
            'end_time' => '10:30',
        ]);

        $this->actingAs($client)
            ->put("/reservations/{$reservation->id}/cancel")
            ->assertRedirect();

        $this->assertSame('cancelled', $reservation->fresh()->status);
    }

    public function test_assigned_barber_can_confirm_reservation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = $this->createBarber($barberUser);
        $reservation = $this->createReservation($client, $barber);

        $this->actingAs($barberUser)
            ->put("/barber/reservations/{$reservation->id}/confirm")
            ->assertRedirect();

        $this->assertSame('confirmed', $reservation->fresh()->status);
    }

    public function test_unassigned_barber_cannot_confirm_reservation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $assignedBarber = $this->createBarber();
        $otherBarberUser = User::factory()->create(['role' => 'barber']);
        $this->createBarber($otherBarberUser);
        $reservation = $this->createReservation($client, $assignedBarber);

        $this->actingAs($otherBarberUser)
            ->put("/barber/reservations/{$reservation->id}/confirm")
            ->assertForbidden();

        $this->assertSame('pending', $reservation->fresh()->status);
    }

    private function createBarber(?User $user = null): Barber
    {
        $user ??= User::factory()->create(['role' => 'barber']);

        $barber = Barber::create([
            'user_id' => $user->id,
            'bio' => 'Production test barber',
            'experience_years' => 5,
        ]);

        Schedule::create([
            'barber_id' => $barber->id,
            'day_of_week' => Carbon::parse('2026-05-18')->dayOfWeek,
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
            'total_price' => 35.00,
        ]);
    }
}
