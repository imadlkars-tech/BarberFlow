<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class LoyaltyExpiryWarningNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $expiringPoints,
        public readonly int $remainingBalance,
        public readonly bool $expired = false,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        if ($this->expired) {
            return [
                'type'             => 'loyalty_expired',
                'title'            => '⚠️ Some loyalty points have expired.',
                'message'          => "Your remaining balance is {$this->remainingBalance} points. Book more appointments to earn new points.",
                'remaining_balance'=> $this->remainingBalance,
                'action_url'       => '/loyalty',
                'action_text'      => 'View Loyalty Dashboard',
            ];
        }

        return [
            'type'            => 'loyalty_expiry_warning',
            'title'           => "⏳ {$this->expiringPoints} loyalty points expiring soon!",
            'message'         => "Redeem your points before they expire. Current balance: {$this->remainingBalance} points.",
            'expiring_points' => $this->expiringPoints,
            'balance'         => $this->remainingBalance,
            'action_url'      => '/loyalty',
            'action_text'     => 'Redeem Points Now',
        ];
    }
}
