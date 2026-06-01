<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-05-18 08:00:00'));
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_client_can_create_reservation_with_qr_and_only_barber_gets_booking_notification(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = $this->createBarber($barberUser);

        $response = $this->actingAs($client)
            ->post('/book', [
                'barber_id' => $barber->id,
                'reservation_date' => '2026-05-18',
                'start_time' => '09:00',
                'end_time' => '09:30',
            ]);
        $reservation = Reservation::where('user_id', $client->id)->firstOrFail();

        $response
            ->assertRedirect(route('payment.checkout', $reservation))
            ->assertSessionHas('success', 'Appointment booked successfully!');

        $this->assertSame($barber->id, $reservation->barber_id);
        $this->assertSame('pending', $reservation->status);
        $this->assertEquals(25.00, (float) $reservation->total_price);
        $this->assertNotEmpty($reservation->qr_code);
        $this->assertSame(48, strlen($reservation->qr_code));

        $this->assertDatabaseHas('notifications', [
            'user_id' => $barberUser->id,
            'title' => 'New reservation',
            'is_read' => false,
        ]);

        $this->assertDatabaseMissing('notifications', [
            'user_id' => $client->id,
            'title' => 'New reservation',
        ]);
    }

    public function test_client_can_only_see_cancel_and_reschedule_their_own_reservations(): void
    {
        $owner = User::factory()->create(['role' => 'client']);
        $otherClient = User::factory()->create(['role' => 'client']);
        $barber = $this->createBarber();
        $ownReservation = $this->createReservation($owner, $barber);
        $otherReservation = Reservation::create([
            'user_id' => $otherClient->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '13:00:00',
            'end_time' => '13:30:00',
            'status' => 'pending',
            'total_price' => 35.00,
        ]);

        $this->actingAs($owner)
            ->get('/reservations')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Reservations')
                ->has('reservations', 1)
                ->where('reservations.0.id', $ownReservation->id)
            );

        $this->actingAs($owner)
            ->put("/reservations/{$otherReservation->id}/cancel")
            ->assertForbidden();

        $this->actingAs($owner)
            ->put("/reservations/{$ownReservation->id}/reschedule", [
                'reservation_date' => '2026-05-18',
                'start_time' => '14:00',
                'end_time' => '14:30',
            ])
            ->assertRedirect();

        $this->assertSame('14:00:00', $ownReservation->fresh()->start_time->format('H:i:s'));

        $this->actingAs($owner)
            ->put("/reservations/{$ownReservation->id}/cancel")
            ->assertRedirect();

        $this->assertSame('cancelled', $ownReservation->fresh()->status);
        $this->assertSame('pending', $otherReservation->fresh()->status);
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

    public function test_reservation_gets_qr_code_and_assigned_barber_can_check_client_in(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = $this->createBarber($barberUser);
        $reservation = $this->createReservation($client, $barber);

        $this->assertNotEmpty($reservation->qr_code);
        $this->assertSame(48, strlen($reservation->qr_code));

        $this->actingAs($barberUser)
            ->get("/barber/check-in/{$reservation->qr_code}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Barber/CheckIn')
                ->where('reservation.id', $reservation->id)
                ->where('reservation.user.name', $client->name)
                ->where('reservation.total_price', '35.00')
            );

        $this->actingAs($barberUser)
            ->put("/barber/reservations/{$reservation->id}/check-in", [
                'qr_code' => $reservation->qr_code,
            ])
            ->assertRedirect();

        $reservation->refresh();

        $this->assertNotNull($reservation->checked_in_at);
        $this->assertSame($barberUser->id, $reservation->checked_in_by);
    }

    public function test_client_reservations_include_absolute_qr_check_in_url(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barber = $this->createBarber();
        $reservation = $this->createReservation($client, $barber);

        $this->actingAs($client)
            ->get('/reservations')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Client/Reservations')
                ->where('reservations.0.id', $reservation->id)
                ->where('reservations.0.check_in_url', fn ($url) => is_string($url)
                    && str_contains($url, "/check-in/{$reservation->qr_code}")
                    && str_contains($url, 'signature=')
                    && URL::hasValidSignature(\Illuminate\Http\Request::create($url)))
                ->where('reservations.0.qr_image_url', fn ($url) => is_string($url)
                    && str_contains($url, 'api.qrserver.com')
                    && str_contains($url, urlencode("/check-in/{$reservation->qr_code}")))
            );
    }

    public function test_tampered_or_expired_qr_gateway_fails_safely(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barber = $this->createBarber();
        $reservation = $this->createReservation($client, $barber);

        $validUrl = URL::temporarySignedRoute('reservations.qr-check-in', now()->addMinutes(5), [
            'qrCode' => $reservation->qr_code,
        ]);

        $this->get(str_replace($reservation->qr_code, strrev($reservation->qr_code), $validUrl))
            ->assertForbidden();

        $expiredUrl = URL::temporarySignedRoute('reservations.qr-check-in', now()->subMinute(), [
            'qrCode' => $reservation->qr_code,
        ]);

        $this->get($expiredUrl)->assertForbidden();
    }

    public function test_barber_scan_page_shows_card_payment_status(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = $this->createBarber($barberUser);
        $reservation = $this->createReservation($client, $barber);

        Payment::create([
            'reservation_id' => $reservation->id,
            'user_id' => $client->id,
            'amount' => 35.00,
            'provider' => 'stripe_checkout',
            'transaction_id' => 'cs_test_scan_paid',
            'status' => 'paid',
        ]);

        $this->actingAs($barberUser)
            ->get("/barber/check-in/{$reservation->qr_code}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Barber/CheckIn')
                ->where('reservation.payment.status', 'paid')
                ->where('reservation.payment.provider', 'stripe_checkout')
            );
    }

    public function test_booked_overlapping_slot_is_returned_as_unavailable_for_client(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $otherClient = User::factory()->create(['role' => 'client']);
        $barber = $this->createBarber();

        Reservation::create([
            'user_id' => $otherClient->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 35.00,
        ]);

        $this->actingAs($client)
            ->get("/book/{$barber->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Booking/SelectSlot')
                ->where('availableDates.0.date', '2026-05-18')
                ->where('availableDates.0.time_slots', fn ($slots) => collect($slots)->contains(fn ($slot) => (
                    $slot['time'] === '10:30'
                    && $slot['available'] === false
                    && $slot['status'] === 'booked'
                )))
            );

        $this->actingAs($client)
            ->post('/book', [
                'barber_id' => $barber->id,
                'reservation_date' => '2026-05-18',
                'start_time' => '10:30',
                'end_time' => '11:00',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors(['error']);
    }

    public function test_unassigned_barber_cannot_scan_or_check_in_reservation(): void
    {
        $client = User::factory()->create(['role' => 'client']);
        $assignedBarber = $this->createBarber();
        $otherBarberUser = User::factory()->create(['role' => 'barber']);
        $this->createBarber($otherBarberUser);
        $reservation = $this->createReservation($client, $assignedBarber);

        $this->actingAs($otherBarberUser)
            ->get("/barber/check-in/{$reservation->qr_code}")
            ->assertForbidden();

        $this->actingAs($otherBarberUser)
            ->put("/barber/reservations/{$reservation->id}/check-in", [
                'qr_code' => $reservation->qr_code,
            ])
            ->assertForbidden();

        $this->assertNull($reservation->fresh()->checked_in_at);
    }

    public function test_late_reservation_is_red_and_barber_can_mark_no_show_after_thirty_minutes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-05-18 11:00:00'));

        $client = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = $this->createBarber($barberUser);
        $reservation = Reservation::create([
            'user_id' => $client->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:30:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 35.00,
        ]);

        $this->actingAs($barberUser)
            ->get('/barber/reservations')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Barber/Reservations')
                ->where('reservations.0.id', $reservation->id)
                ->where('reservations.0.is_late', true)
                ->where('reservations.0.can_mark_no_show', true)
            );

        $this->actingAs($barberUser)
            ->put("/barber/reservations/{$reservation->id}/no-show")
            ->assertRedirect();

        $this->assertNotNull($reservation->fresh()->no_show_marked_at);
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
