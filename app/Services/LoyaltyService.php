<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\LoyaltyPoint;
use Illuminate\Support\Facades\Log;

class LoyaltyService
{
    /**
     * Award loyalty points for a completed reservation.
     * Default: 100 MAD spent = 10 loyalty points (10% of total price).
     */
    public function awardPointsForReservation(Reservation $reservation): void
    {
        $userId = $reservation->user_id;
        $amount = (float) $reservation->total_price;
        $pointsToAward = (int) round($amount * 0.10);

        if ($pointsToAward <= 0) {
            return;
        }

        // Award points in database
        $loyalty = LoyaltyPoint::firstOrCreate(
            ['user_id' => $userId],
            ['points' => 0]
        );

        $loyalty->increment('points', $pointsToAward);

        Log::info("Awarded {$pointsToAward} loyalty points to User #{$userId} for completed Reservation #{$reservation->id}");
    }
}
