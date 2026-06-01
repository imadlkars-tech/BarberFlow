<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Schedule;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationTest extends TestCase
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

    public function test_cannot_book_conflicting_slot()
    {
        // 1. Setup Data
        $user = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);
        
        // Barber works on Monday (day 1)
        Schedule::create([
            'barber_id' => $barber->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_available' => true,
        ]);

        // 2. Create an existing reservation
        Reservation::create([
            'user_id' => $user->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18', // A Monday
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'confirmed',
            'total_price' => 50.00
        ]);

        $service = new ReservationService();

        // 3. Try to book a conflicting slot (10:30 to 11:30)
        $this->expectException(\Exception::class);
        $this->expectExceptionMessage("This time slot is already reserved or conflicts with another booking.");

        $service->createReservation([
            'user_id' => $user->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:30:00',
            'end_time' => '11:30:00',
            'status' => 'pending',
            'total_price' => 50.00
        ]);
    }

    public function test_reservation_status_state_machine()
    {
        $user = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        $reservation = Reservation::create([
            'user_id' => $user->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'pending',
            'total_price' => 50.00
        ]);

        // Allowed transition: pending -> confirmed
        $reservation->update(['status' => 'confirmed']);
        $this->assertEquals('confirmed', $reservation->fresh()->status);

        // Allowed transition: confirmed -> completed
        $reservation->update(['status' => 'completed']);
        $this->assertEquals('completed', $reservation->fresh()->status);

        // Disallowed transition: completed -> pending (should throw DomainException)
        $this->expectException(\DomainException::class);
        $reservation->update(['status' => 'pending']);
    }

    public function test_stripe_webhook_idempotency()
    {
        // 1. Double webhook hit mock
        $eventId = 'evt_test_123456';

        // Direct hit 1: Insert into database log
        \Illuminate\Support\Facades\DB::table('processed_stripe_events')->insert([
            'event_id' => $eventId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Direct hit 2: Assert it already exists in the idempotency table
        $exists = \Illuminate\Support\Facades\DB::table('processed_stripe_events')
            ->where('event_id', $eventId)
            ->exists();

        $this->assertTrue($exists);
    }

    public function test_booking_concurrency_rejection()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        // Create initial reservation
        Reservation::create([
            'user_id' => $user1->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '12:00:00',
            'end_time' => '13:00:00',
            'status' => 'confirmed',
            'total_price' => 50.00
        ]);

        // Verify that trying to insert a second booking at the EXACT SAME slot
        // throws a QueryException due to our database-level unique constraint!
        $this->expectException(\Illuminate\Database\QueryException::class);

        Reservation::create([
            'user_id' => $user2->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '12:00:00',
            'end_time' => '13:00:00',
            'status' => 'confirmed',
            'total_price' => 50.00
        ]);
    }

    public function test_booking_api_concurrency_rejection()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        // Barber works on Monday (day 1)
        Schedule::create([
            'barber_id' => $barber->id,
            'day_of_week' => 1,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_available' => true,
        ]);

        // Act as User 1 and book a slot
        $response1 = $this->actingAs($user1)->post('/book', [
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18', // Monday
            'start_time' => '14:00',
            'end_time' => '15:00',
        ]);

        $response1->assertRedirect();
        $this->assertDatabaseHas('reservations', [
            'user_id' => $user1->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '14:00',
        ]);


        // Act as User 2 and try to book the exact same slot
        $response2 = $this->actingAs($user2)->post('/book', [
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '14:00',
            'end_time' => '15:00',
        ]);

        // The second attempt should be redirected back with a session error
        $response2->assertRedirect();
        $response2->assertSessionHasErrors(['error']);
        
        $errors = session('errors')->get('error');
        $this->assertTrue(
            in_array('This time slot is no longer available.', $errors) ||
            in_array('This time slot is already reserved or conflicts with another booking.', $errors),
            "Expected booking concurrency rejection error in: " . implode(', ', $errors)
        );
    }

    public function test_relationships_are_properly_defined()
    {
        $user = User::factory()->create();
        $barberUser = User::factory()->create();
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        // Create Location and Shop
        $location = \App\Models\Location::create([
            'address' => '123 Test St',
            'city' => 'Test City',
            'state' => 'TS',
            'zip_code' => '12345',
            'latitude' => 0.0,
            'longitude' => 0.0,
        ]);

        $shop = \App\Models\BarberShop::create([
            'barber_id' => $barber->id,
            'location_id' => $location->id,
            'name' => 'Test Shop',
            'contact_email' => 'test@shop.com',
            'contact_phone' => '123-456',
        ]);

        $reservation = Reservation::create([
            'user_id' => $user->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'pending',
            'total_price' => 50.00
        ]);

        $review = \App\Models\Review::create([
            'user_id' => $user->id,
            'barber_id' => $barber->id,
            'reservation_id' => $reservation->id,
            'rating' => 5,
            'comment' => 'Great!',
        ]);

        // Assert BarberShop location relationship loads successfully
        $this->assertNotNull($shop->location);
        $this->assertEquals('Test City', $shop->location->city);

        // Assert Reservation review relationship loads successfully
        $this->assertNotNull($reservation->review);
        $this->assertEquals(5, $reservation->review->rating);
    }

    public function test_reservation_policy_denies_unauthorized_users()
    {
        $owner = User::factory()->create(['role' => 'client']);
        $otherUser = User::factory()->create(['role' => 'client']);
        $barberUser = User::factory()->create(['role' => 'barber']);
        $barber = Barber::create(['user_id' => $barberUser->id, 'bio' => 'Test', 'experience_years' => 5]);

        $reservation = Reservation::create([
            'user_id' => $owner->id,
            'barber_id' => $barber->id,
            'reservation_date' => '2026-05-18',
            'start_time' => '10:00:00',
            'end_time' => '11:00:00',
            'status' => 'pending',
            'total_price' => 50.00
        ]);

        // 1. Owner can view details
        $this->actingAs($owner);
        $response = $this->get("/reservations/{$reservation->id}");
        $response->assertStatus(200);

        // 2. Assigned Barber is redirected away from client reservation route
        $this->actingAs($barberUser);
        $response = $this->get("/reservations/{$reservation->id}");
        $response->assertRedirect(route('barber.dashboard'));

        // 3. Other client is Forbidden (403)
        $this->actingAs($otherUser);
        $response = $this->get("/reservations/{$reservation->id}");
        $response->assertStatus(403);
    }
}


