<?php

namespace App\Listeners;

use App\Events\ReservationReminderFailed;
use Illuminate\Support\Facades\Log;

class HandleFailedReminder
{
    public function handle(ReservationReminderFailed $event): void
    {
        Log::error('Reservation reminder failed to send.', [
            'reservation_id' => $event->reminder->reservation_id,
            'type' => $event->reminder->type,
            'error' => $event->exception->getMessage(),
        ]);
    }
}
