<?php

namespace App\Jobs;

use App\Events\ReservationReminderFailed;
use App\Events\ReservationReminderSent;
use App\Models\ReservationReminder;
use App\Notifications\ReservationReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessReservationReminder implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public function backoff()
    {
        return [60, 300, 900];
    }

    public function __construct(
        public readonly ReservationReminder $reminder
    ) {}

    public function handle(): void
    {
        if ($this->reminder->status !== 'pending') {
            return;
        }

        $reservation = $this->reminder->reservation;
        $user = $reservation->user;

        $user->notify(new ReservationReminderNotification($reservation, $this->reminder->type));

        $this->reminder->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);

        ReservationReminderSent::dispatch($this->reminder);
    }

    public function failed(\Throwable $exception): void
    {
        $this->reminder->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
        ]);

        ReservationReminderFailed::dispatch($this->reminder, $exception);
    }
}
