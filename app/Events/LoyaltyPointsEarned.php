<?php

namespace App\Events;

use App\Models\LoyaltyTransaction;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LoyaltyPointsEarned
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly int $points,
        public readonly int $newBalance,
        public readonly LoyaltyTransaction $transaction,
    ) {}
}
