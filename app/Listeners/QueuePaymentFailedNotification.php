<?php

namespace App\Listeners;

use App\Events\PaymentFailed;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class QueuePaymentFailedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';
    public int $tries = 3;

    public function handle(PaymentFailed $event): void
    {
        $payment = $event->payment;

        app(NotificationService::class)->createForUser(
            $payment->user_id,
            'Payment failed',
            'Your BarberFlow payment could not be completed.',
            NotificationService::EVENT_PAYMENT_COMPLETED,
            ['payment_id' => $payment->id, 'reservation_id' => $payment->reservation_id],
            true
        );
    }
}
