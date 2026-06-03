<?php

namespace App\Services;

use App\Models\AiRecommendation;
use App\Models\Barber;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AIRecommendationService
{
    /**
     * Generate a full set of personalized recommendations for a user.
     */
    public function generateForUser(User $user): Collection
    {
        $recommendations = collect();

        $recommendations = $recommendations->merge($this->barberRecommendations($user));
        $recommendations = $recommendations->merge($this->serviceRecommendations($user));
        $recommendations = $recommendations->merge($this->slotRecommendations($user));

        return $recommendations->sortByDesc('score')->values();
    }

    /**
     * Persist recommendations, replacing expired ones.
     */
    public function storeRecommendations(User $user, Collection $recommendations): void
    {
        // Expire old ones
        AiRecommendation::forUser($user->id)
            ->active()
            ->update(['expires_at' => now()]);

        $expiresAt = now()->addDays(3);

        foreach ($recommendations as $rec) {
            AiRecommendation::create([
                'user_id'     => $user->id,
                'type'        => $rec['type'],
                'entity_type' => $rec['entity_type'] ?? null,
                'entity_id'   => $rec['entity_id'] ?? null,
                'score'       => min(1.0, max(0.0, (float) $rec['score'])),
                'metadata'    => $rec['metadata'] ?? null,
                'expires_at'  => $expiresAt,
            ]);
        }
    }

    /**
     * Record a recommendation click.
     */
    public function trackClick(AiRecommendation $rec): void
    {
        $rec->markClicked();
    }

    /**
     * Get active recommendations for a user by type.
     */
    public function getActiveForUser(User $user, ?string $type = null): Collection
    {
        $query = AiRecommendation::forUser($user->id)->active()->orderByDesc('score');

        if ($type) {
            $query->ofType($type);
        }

        return $query->limit(10)->get();
    }

    // ─── Private Scoring Methods ──────────────────────────────────────────────

    private function barberRecommendations(User $user): Collection
    {
        // Get user's past barber IDs and their booking counts
        $pastBarberIds = Reservation::where('user_id', $user->id)
            ->where('status', 'completed')
            ->pluck('barber_id')
            ->countBy()
            ->sortDesc();

        // Get all active barbers with avg rating
        $allBarbers = Barber::with('user:id,name,avatar_url')
            ->withAvg('reviews', 'rating')
            ->withCount('reservations')
            ->limit(50)
            ->get();

        $maxBookings = max(1, $allBarbers->max('reservations_count'));
        $maxRating   = 5.0;

        return $allBarbers->map(function (Barber $barber) use ($pastBarberIds, $maxBookings, $maxRating) {
            $bookingCount  = $pastBarberIds->get($barber->id, 0);
            $avgRating     = (float) ($barber->reviews_avg_rating ?? 3.0);

            // Score components (0–1 each)
            $loyaltyScore     = $bookingCount > 0 ? min(1.0, $bookingCount / 5) : 0.0;
            $popularityScore  = $barber->reservations_count / $maxBookings;
            $ratingScore      = $avgRating / $maxRating;

            // Weighted composite
            $score = ($loyaltyScore * 0.5) + ($popularityScore * 0.2) + ($ratingScore * 0.3);

            return [
                'type'        => 'barber',
                'entity_type' => Barber::class,
                'entity_id'   => $barber->id,
                'score'       => round($score, 4),
                'metadata'    => [
                    'barber_name'   => $barber->user?->name,
                    'avg_rating'    => round($avgRating, 1),
                    'booking_count' => $bookingCount,
                    'reason'        => $bookingCount > 0 ? 'Previously visited' : 'Highly rated',
                ],
            ];
        })->sortByDesc('score')->take(5)->values();
    }

    private function serviceRecommendations(User $user): Collection
    {
        // Most booked services by this user
        $userServiceCounts = DB::table('reservation_service')
            ->join('reservations', 'reservation_service.reservation_id', '=', 'reservations.id')
            ->join('services', 'reservation_service.service_id', '=', 'services.id')
            ->where('reservations.user_id', $user->id)
            ->when($this->currentOrgId(), fn ($query, $orgId) => $query
                ->where('reservations.organization_id', $orgId)
                ->where('services.organization_id', $orgId))
            ->select('services.id', 'services.name', 'services.price', DB::raw('count(*) as cnt'))
            ->groupBy('services.id', 'services.name', 'services.price')
            ->orderByDesc('cnt')
            ->limit(5)
            ->get();

        // If user has no history, fall back to globally popular services
        if ($userServiceCounts->isEmpty()) {
            $userServiceCounts = DB::table('reservation_service')
                ->join('services', 'reservation_service.service_id', '=', 'services.id')
                ->when($this->currentOrgId(), fn ($query, $orgId) => $query
                    ->where('services.organization_id', $orgId))
                ->select('services.id', 'services.name', 'services.price', DB::raw('count(*) as cnt'))
                ->groupBy('services.id', 'services.name', 'services.price')
                ->orderByDesc('cnt')
                ->limit(5)
                ->get();
        }

        $maxCnt = max(1, $userServiceCounts->max('cnt'));

        return $userServiceCounts->map(fn ($svc) => [
            'type'        => 'service',
            'entity_type' => \App\Models\Service::class,
            'entity_id'   => $svc->id,
            'score'       => round($svc->cnt / $maxCnt, 4),
            'metadata'    => [
                'service_name' => $svc->name,
                'price'        => $svc->price,
                'booked_times' => $svc->cnt,
                'reason'       => 'Based on your booking history',
            ],
        ])->values();
    }

    private function slotRecommendations(User $user): Collection
    {
        // Find the user's preferred booking hour from history
        $preferredHour = Reservation::where('user_id', $user->id)
            ->selectRaw('strftime("%H", start_time) as hour, count(*) as cnt')
            ->groupBy('hour')
            ->orderByDesc('cnt')
            ->value('hour');

        $preferredHour = $preferredHour ? (int) $preferredHour : 10;

        // Find next 3 available days with slots near preferred hour
        $slots = [];
        $date  = now()->addDay();

        for ($i = 0; $i < 7 && count($slots) < 3; $i++, $date = $date->copy()->addDay()) {
            if ($date->isWeekend()) {
                continue;
            }

            $slots[] = [
                'type'     => 'slot',
                'score'    => round(0.5 + ($i === 0 ? 0.3 : 0.1), 4),
                'metadata' => [
                    'date'           => $date->toDateString(),
                    'suggested_hour' => sprintf('%02d:00', $preferredHour),
                    'reason'         => 'Based on your preferred booking time',
                ],
            ];
        }

        return collect($slots);
    }

    private function currentOrgId(): ?int
    {
        return app()->has('org_id') ? (int) app('org_id') : null;
    }
}
