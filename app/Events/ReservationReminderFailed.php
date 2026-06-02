<?php

namespace App\Events;

use App\Models\ReservationReminder;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReservationReminderFailed
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly ReservationReminder $reminder,
        public readonly \Throwable $exception
    ) {}
}
