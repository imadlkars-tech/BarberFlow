<?php

namespace Database\Factories;

use App\Models\Barber;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Barber>
 */
class BarberFactory extends Factory
{
    protected $model = Barber::class;

    public function definition(): array
    {
        return [
            'user_id'          => User::factory()->create(['role' => 'barber'])->id,
            'bio'              => fake()->paragraph(),
            'experience_years' => fake()->numberBetween(1, 20),
            'rating'           => fake()->randomFloat(1, 3.0, 5.0),
        ];
    }
}
