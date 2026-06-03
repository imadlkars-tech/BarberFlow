<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Review;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsServiceV2
{
    public function dashboard(): array
    {
        return Cache::remember($this->cacheKey('analytics:pro:v2'), now()->addMinutes(10), function () {
            return [
                'revenue' => [
                    'last_7_days' => $this->revenueSince(now()->subDays(7)),
                    'last_30_days' => $this->revenueSince(now()->subDays(30)),
                ],
                'bookings_by_status' => collect([
                    'pending' => 0,
                    'confirmed' => 0,
                    'completed' => 0,
                    'cancelled' => 0,
                ])->merge(Reservation::query()
                    ->select('status', DB::raw('count(*) as total'))
                    ->groupBy('status')
                    ->pluck('total', 'status'))
                    ->all(),
                'bookings_by_city' => Reservation::query()
                    ->join('barbers', 'barbers.id', '=', 'reservations.barber_id')
                    ->leftJoin('barber_shops', 'barber_shops.barber_id', '=', 'barbers.id')
                    ->leftJoin('locations', 'locations.id', '=', 'barber_shops.location_id')
                    ->selectRaw("coalesce(locations.city, 'Unknown') as city, count(reservations.id) as total")
                    ->groupByRaw("coalesce(locations.city, 'Unknown')")
                    ->orderByDesc('total')
                    ->limit(20)
                    ->get(),
                'top_barbers' => app(BarberRankingService::class)->topBarbers(10),
                'rating_trends' => Review::query()
                    ->selectRaw('date(created_at) as date, round(avg(rating), 2) as average_rating, count(*) as reviews_count')
                    ->where('created_at', '>=', now()->subDays(30))
                    ->groupByRaw('date(created_at)')
                    ->orderBy('date')
                    ->get(),
            ];
        });
    }

    private function revenueSince($date): float
    {
        return (float) Payment::query()
            ->whereIn('status', ['completed', 'paid'])
            ->where('created_at', '>=', $date)
            ->sum('amount');
    }

    private function currentOrgId(): ?int
    {
        return app()->has('org_id') ? (int) app('org_id') : null;
    }

    private function cacheKey(string $key): string
    {
        return $key . ':org:' . ($this->currentOrgId() ?? 'none');
    }
}
