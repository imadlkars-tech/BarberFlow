<?php

namespace App\Notifications;

use App\Models\LoyaltyTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoyaltyPointsEarnedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $points,
        public readonly int $newBalance,
        public readonly LoyaltyTransaction $transaction,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'        => 'loyalty_earned',
            'title'       => "🎉 You earned {$this->points} loyalty points!",
            'message'     => "Your new balance is {$this->newBalance} points. Keep booking to unlock better rewards.",
            'points'      => $this->points,
            'new_balance' => $this->newBalance,
            'action_url'  => '/loyalty',
            'action_text' => 'View Loyalty Dashboard',
        ];
    }
}
