<?php

namespace App\Jobs;

use App\Models\Reservation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class EnsureReservationQrCode implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $reservationId)
    {
        $this->onQueue('qr');
    }

    public function handle(): void
    {
        $reservation = Reservation::find($this->reservationId);

        if (! $reservation || $reservation->qr_code) {
            return;
        }

        $reservation->forceFill(['qr_code' => Str::random(48)])->save();
    }
}
