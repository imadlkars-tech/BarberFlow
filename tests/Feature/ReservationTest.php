<?php

namespace Tests\Feature;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Schedule;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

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
}
