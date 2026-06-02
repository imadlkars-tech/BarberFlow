<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reservation>
 */
class ReservationFactory extends Factory
{
    protected $model = Reservation::class;

    public function definition(): array
    {
        return [
            'user_id'          => User::factory(),
            'barber_id'        => Barber::factory(),
            'hairstyle_id'     => null,
            'reservation_date' => fake()->dateTimeBetween('-1 month', '+1 month')->format('Y-m-d'),
            'start_time'       => '10:00:00',
            'end_time'         => '10:30:00',
            'status'           => 'pending',
            'total_price'      => fake()->randomFloat(2, 50, 500),
            'qr_code'          => \Illuminate\Support\Str::random(48),
        ];
    }

    public function completed(): static
    {
        return $this->state(['status' => 'completed']);
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending']);
    }
}
