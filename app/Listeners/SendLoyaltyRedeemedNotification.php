<?php

namespace App\Listeners;

use App\Events\LoyaltyPointsRedeemed;
use App\Notifications\LoyaltyPointsRedeemedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendLoyaltyRedeemedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';

    public function handle(LoyaltyPointsRedeemed $event): void
    {
        $event->user->notify(new LoyaltyPointsRedeemedNotification(
            $event->pointsUsed,
            $event->discountAmount,
            $event->newBalance,
        ));
    }
}
