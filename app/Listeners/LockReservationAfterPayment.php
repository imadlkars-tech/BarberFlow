<?php

namespace App\Listeners;

use App\Events\PaymentCompleted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class LockReservationAfterPayment implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(PaymentCompleted $event): void
    {
        $payment = $event->payment;
        $reservation = $payment->reservation;

        if ($reservation && !$reservation->locked_at) {
            $reservation->lock('payment_confirmed');
            Log::info("Reservation #{$reservation->id} locked successfully after Payment #{$payment->id} completion.");
        }
    }
}
