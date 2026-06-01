<?php

namespace App\Listeners;

use App\Events\ReservationCreated;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class QueueReservationCreatedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    public string $queue = 'notifications';
    public int $tries = 3;

    public function handle(ReservationCreated $event): void
    {
        $reservation = $event->reservation->loadMissing('barber', 'user');

        if (! $reservation->barber?->user_id) {
            return;
        }

        app(NotificationService::class)->createForUser(
            $reservation->barber->user_id,
            'New reservation',
            sprintf(
                '%s booked reservation #%d for %s at %s.',
                $reservation->user?->name ?: 'A client',
                $reservation->id,
                $reservation->reservation_date?->toDateString() ?: 'the selected date',
                $reservation->start_time?->format('H:i') ?: 'the selected time'
            ),
            NotificationService::EVENT_RESERVATION_CREATED,
            ['reservation_id' => $reservation->id],
            true
        );
    }
}
