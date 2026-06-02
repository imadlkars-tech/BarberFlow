<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class LoyaltyPointsRedeemedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $pointsUsed,
        public readonly float $discountAmount,
        public readonly int $newBalance,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $discount = number_format($this->discountAmount, 2);

        return [
            'type'        => 'loyalty_redeemed',
            'title'       => "✅ {$this->pointsUsed} points redeemed!",
            'message'     => "You saved {$discount} MAD on your booking. Remaining balance: {$this->newBalance} points.",
            'points_used' => $this->pointsUsed,
            'discount'    => $this->discountAmount,
            'new_balance' => $this->newBalance,
            'action_url'  => '/loyalty',
            'action_text' => 'View Loyalty Dashboard',
        ];
    }
}
