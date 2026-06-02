<?php

namespace App\Jobs;

use App\Events\PredictionsCalculated;
use App\Services\PredictionService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GeneratePredictionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function handle(PredictionService $service): void
    {
        $service->snapshotPredictions();

        event(new PredictionsCalculated([
            'bookings_next_week',
            'peak_hours',
            'revenue_forecast',
            'barber_performance',
        ]));
    }
}
