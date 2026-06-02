<?php

namespace Database\Factories;

use App\Models\LoyaltyPoint;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LoyaltyPoint>
 */
class LoyaltyPointFactory extends Factory
{
    protected $model = LoyaltyPoint::class;

    public function definition(): array
    {
        return [
            'user_id'        => User::factory(),
            'points'         => 0,
            'total_earned'   => 0,
            'total_redeemed' => 0,
            'total_expired'  => 0,
            'tier'           => 'bronze',
        ];
    }
}
