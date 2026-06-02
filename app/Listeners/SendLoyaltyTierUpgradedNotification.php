<?php

namespace App\Listeners;

use App\Events\LoyaltyTierUpgraded;
use App\Notifications\LoyaltyTierUpgradedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendLoyaltyTierUpgradedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';

    public function handle(LoyaltyTierUpgraded $event): void
    {
        $event->user->notify(new LoyaltyTierUpgradedNotification(
            $event->fromTier,
            $event->toTier,
        ));
    }
}
