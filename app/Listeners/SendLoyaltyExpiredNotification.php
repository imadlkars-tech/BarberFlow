<?php

namespace App\Listeners;

use App\Events\LoyaltyPointsExpired;
use App\Notifications\LoyaltyExpiryWarningNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendLoyaltyExpiredNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';

    public function handle(LoyaltyPointsExpired $event): void
    {
        if ($event->expiredTransactionCount > 0) {
            $event->user->notify(new LoyaltyExpiryWarningNotification(
                0,
                $event->remainingBalance,
                expired: true,
            ));
        }
    }
}
