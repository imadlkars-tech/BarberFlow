<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Reservation;
use App\Services\ActivityLogService;
use App\Services\AnalyticsService;
use App\Services\LoyaltyService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AutoCompleteReservations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:complete';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Auto-complete confirmed reservations whose end times have passed';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();
        $today = $now->toDateString();
        $currentTime = $now->toTimeString();

        $this->info("Checking for past confirmed reservations to complete at {$now->toDateTimeString()}...");

        // Fetch confirmed reservations where reservation_date < today
        // OR (reservation_date == today AND end_time <= current_time)
        $reservations = Reservation::where('status', 'confirmed')
            ->where(function ($query) use ($today, $currentTime) {
                $query->where('reservation_date', '<', $today)
                    ->orWhere(function ($q) use ($today, $currentTime) {
                        $q->where('reservation_date', $today)
                            ->where('end_time', '<=', $currentTime);
                    });
            })
            ->get();

        if ($reservations->isEmpty()) {
            $this->info('No reservations to complete.');
            return 0;
        }

        $completedCount = 0;

        foreach ($reservations as $reservation) {
            try {
                DB::transaction(function () use ($reservation, &$completedCount) {
                    $oldStatus = $reservation->status;
                    
                    // Bypass the state machine check safely if needed or update through Eloquent
                    // The booted updating method allows transition from confirmed to completed
                    $reservation->update(['status' => 'completed']);

                    // 1. Record Activity Log
                    app(ActivityLogService::class)->record(
                        'reservation.auto_completed',
                        $reservation,
                        ['status' => $oldStatus],
                        ['status' => 'completed'],
                        null // System action
                    );

                    // 2. Award Loyalty Points
                    app(LoyaltyService::class)->awardPointsForReservation($reservation);

                    // 3. Clear Analytics Caches
                    app(AnalyticsService::class)->clearAllCacheForReservation($reservation->barber_id, $reservation->organization_id);

                    $completedCount++;
                });
            } catch (\Throwable $e) {
                $this->error("Failed to complete reservation #{$reservation->id}: " . $e->getMessage());
                Log::error("Failed to auto-complete reservation #{$reservation->id}", ['exception' => $e]);
            }
        }

        $this->info("Successfully completed {$completedCount} reservations.");
        return 0;
    }
}
