<?php

namespace App\Listeners;

use App\Events\ReservationReminderSent;
use App\Services\ActivityLogService;

class LogReminderSentActivity
{
    public function __construct(
        private ActivityLogService $activityLogService
    ) {}

    public function handle(ReservationReminderSent $event): void
    {
        $this->activityLogService->record(
            'reservation.reminder_sent',
            $event->reminder->reservation,
            [],
            ['type' => $event->reminder->type],
            null // system
        );
    }
}
