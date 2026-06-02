<?php

namespace App\Listeners;

use App\Events\LoyaltyPointsEarned;
use App\Notifications\LoyaltyPointsEarnedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendLoyaltyEarnedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';

    public function handle(LoyaltyPointsEarned $event): void
    {
        $event->user->notify(new LoyaltyPointsEarnedNotification(
            $event->points,
            $event->newBalance,
            $event->transaction,
        ));
    }
}
