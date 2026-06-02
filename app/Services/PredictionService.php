<?php

namespace App\Services;

use App\Models\Barber;
use App\Models\Payment;
use App\Models\PredictionSnapshot;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PredictionService
{
    /**
     * Predict reservation counts for each day in the next 7 days.
     * Uses 8-week rolling average weighted by day-of-week.
     */
    public function predictBookingsNextWeek(): array
    {
        $days = [];
        $start = now()->addDay()->startOfDay();

        for ($i = 0; $i < 7; $i++) {
            $date       = $start->copy()->addDays($i);
            $dayOfWeek  = $date->dayOfWeek; // 0=Sun,6=Sat

            // Average bookings on this day-of-week over last 8 weeks
            $historicalAvg = Reservation::whereBetween(
                'reservation_date',
                [now()->subWeeks(8)->toDateString(), now()->toDateString()]
            )
                ->whereRaw('strftime("%w", reservation_date) = ?', [(string) $dayOfWeek])
                ->selectRaw('count(*) as cnt, strftime("%W", reservation_date) as week')
                ->groupBy('week')
                ->get()
                ->avg('cnt') ?? 0;

            // Apply small trend factor (1% growth per week)
            $predicted = round($historicalAvg * 1.01, 1);

            $days[] = [
                'date'      => $date->toDateString(),
                'day'       => $date->format('D'),
                'predicted' => max(0, $predicted),
            ];
        }

        return $days;
    }

    /**
     * Predict peak booking hours (0–23) across all barbers.
     */
    public function predictPeakHours(): array
    {
        $hourCounts = Reservation::selectRaw('strftime("%H", start_time) as hour, count(*) as cnt')
            ->where('created_at', '>=', now()->subDays(60))
            ->groupBy('hour')
            ->pluck('cnt', 'hour')
            ->toArray();

        $distribution = [];
        for ($h = 0; $h < 24; $h++) {
            $key = sprintf('%02d', $h);
            $distribution[] = [
                'hour'  => $h,
                'label' => sprintf('%02d:00', $h),
                'count' => (int) ($hourCounts[$key] ?? 0),
            ];
        }

        $max = max(1, max(array_column($distribution, 'count')));
        foreach ($distribution as &$slot) {
            $slot['intensity'] = round($slot['count'] / $max, 3);
        }

        return $distribution;
    }

    /**
     * Forecast revenue for the next N days using a linear trend on past 90 days.
     */
    public function predictRevenue(int $days = 30): float
    {
        $daily = Payment::whereIn('status', ['paid', 'completed'])
            ->where('created_at', '>=', now()->subDays(90))
            ->selectRaw('date(created_at) as day, sum(amount) as revenue')
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('revenue', 'day')
            ->toArray();

        if (count($daily) < 2) {
            return 0.0;
        }

        // Simple linear regression (y = a + bx)
        $n      = count($daily);
        $values = array_values($daily);
        $xMean  = ($n - 1) / 2;
        $yMean  = array_sum($values) / $n;

        $numerator = $denominator = 0.0;
        foreach ($values as $i => $y) {
            $numerator   += ($i - $xMean) * ($y - $yMean);
            $denominator += ($i - $xMean) ** 2;
        }

        $slope     = $denominator > 0 ? $numerator / $denominator : 0;
        $intercept = $yMean - $slope * $xMean;

        // Project forward
        $forecastedDaily = $intercept + $slope * ($n + $days / 2);
        $total           = max(0.0, $forecastedDaily * $days);

        return round($total, 2);
    }

    /**
     * Predict performance metrics for a specific barber.
     */
    public function predictBarberPerformance(Barber $barber): array
    {
        $completedCount = Reservation::where('barber_id', $barber->id)
            ->where('status', 'completed')
            ->where('reservation_date', '>=', now()->subDays(90)->toDateString())
            ->count();

        $totalCount = Reservation::where('barber_id', $barber->id)
            ->where('reservation_date', '>=', now()->subDays(90)->toDateString())
            ->count();

        $completionRate = $totalCount > 0 ? round($completedCount / $totalCount, 3) : 0;

        $avgRating = $barber->reviews()
            ->where('created_at', '>=', now()->subDays(90))
            ->avg('rating') ?? 0;

        // Booking velocity: avg reservations/week over past 4 weeks
        $recentCount = Reservation::where('barber_id', $barber->id)
            ->where('reservation_date', '>=', now()->subWeeks(4)->toDateString())
            ->count();
        $bookingVelocity = round($recentCount / 4, 1);

        // Projected bookings next month
        $projectedNextMonth = round($bookingVelocity * 4.33, 0);

        return [
            'barber_id'            => $barber->id,
            'completion_rate'      => $completionRate,
            'avg_rating'           => round((float) $avgRating, 1),
            'booking_velocity_wk'  => $bookingVelocity,
            'projected_next_month' => $projectedNextMonth,
        ];
    }

    /**
     * Take a full snapshot of all prediction types and persist them.
     */
    public function snapshotPredictions(): void
    {
        $now = now();

        // Global predictions
        foreach ([
            'bookings_next_week' => fn () => $this->predictBookingsNextWeek(),
            'peak_hours'         => fn () => $this->predictPeakHours(),
            'revenue_forecast'   => fn () => ['forecast_30d' => $this->predictRevenue(30)],
        ] as $type => $compute) {
            PredictionSnapshot::create([
                'type'          => $type,
                'barber_id'     => null,
                'prediction'    => $compute(),
                'confidence'    => 0.75,
                'valid_for_date' => now()->addDays(1)->toDateString(),
                'calculated_at' => $now,
            ]);
        }

        // Per-barber performance snapshots
        Barber::all()->each(function (Barber $barber) use ($now) {
            PredictionSnapshot::create([
                'type'           => 'barber_performance',
                'barber_id'      => $barber->id,
                'prediction'     => $this->predictBarberPerformance($barber),
                'confidence'     => 0.70,
                'valid_for_date' => now()->addDays(1)->toDateString(),
                'calculated_at'  => $now,
            ]);
        });
    }

    /**
     * Retrieve the latest snapshot of a given type.
     */
    public function getLatestSnapshot(string $type, ?int $barberId = null): ?PredictionSnapshot
    {
        return PredictionSnapshot::ofType($type)
            ->forBarber($barberId)
            ->latest('calculated_at')
            ->first();
    }
}
