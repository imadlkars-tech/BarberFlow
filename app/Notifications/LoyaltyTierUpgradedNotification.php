<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class LoyaltyTierUpgradedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    private const TIER_LABELS = [
        'bronze'   => '🥉 Bronze',
        'silver'   => '🥈 Silver',
        'gold'     => '🥇 Gold',
        'platinum' => '💎 Platinum',
    ];

    public function __construct(
        public readonly string $fromTier,
        public readonly string $toTier,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $from = self::TIER_LABELS[$this->fromTier] ?? $this->fromTier;
        $to   = self::TIER_LABELS[$this->toTier]   ?? $this->toTier;

        return [
            'type'      => 'loyalty_tier_upgraded',
            'title'     => "🎊 Tier upgrade! You reached {$to}!",
            'message'   => "Congratulations! You've advanced from {$from} to {$to}. Keep earning points for even better rewards.",
            'from_tier' => $this->fromTier,
            'to_tier'   => $this->toTier,
            'action_url'  => '/loyalty',
            'action_text' => 'View Your Rewards',
        ];
    }
}
