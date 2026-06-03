<?php

namespace App\Services;

use App\Models\Barber;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class BarberRankingService
{
    public function applySmartRanking(Builder $query): Builder
    {
        $orgId = $this->currentOrgId();
        $reviewOrgFilter = $orgId ? ' and reviews.organization_id = ?' : '';
        $reservationOrgFilter = $orgId ? ' and reservations.organization_id = ?' : '';
        $bindings = $orgId ? [$orgId, 'completed', $orgId] : ['completed'];

        return $query
            ->withAvg('reviews', 'rating')
            ->withCount([
                'reservations as completed_reservations_count' => fn (Builder $query) => $query->where('status', 'completed'),
            ])
            ->orderByRaw('(
                coalesce((select avg(reviews.rating) from reviews where reviews.barber_id = barbers.id' . $reviewOrgFilter . '), 0) * 100
                + (select count(*) from reservations where reservations.barber_id = barbers.id and reservations.status = ?' . $reservationOrgFilter . ') * 2
                + coalesce(barbers.experience_years, 0)
            ) desc', $bindings)
            ->orderByDesc('reviews_avg_rating')
            ->orderByDesc('completed_reservations_count')
            ->orderByDesc('experience_years');
    }

    public function topBarbers(int $limit = 10)
    {
        return Cache::remember("barbers:top:{$this->tenantCacheSegment()}:{$limit}", now()->addMinutes(10), function () use ($limit) {
            return $this->applySmartRanking(
                Barber::query()->with('user:id,name,email,avatar_url', 'barberShop.location')
            )
                ->take($limit)
                ->get()
                ->map(fn (Barber $barber) => $this->toRankingPayload($barber));
        });
    }

    public function recommendations(?string $city = null, int $limit = 6)
    {
        $city = $city !== null ? trim($city) : null;
        $city = $city !== '' ? $city : null;
        $normalizedCity = $city !== null ? strtolower($city) : null;

        $cacheKey = 'barbers:recommendations:' . $this->tenantCacheSegment() . ':' . sha1(json_encode([
            'city' => $normalizedCity,
            'limit' => $limit,
        ]));

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($normalizedCity, $limit) {
            $query = Barber::query()
                ->with('user:id,name,email,avatar_url', 'barberShop.location')
                ->withAvg('reviews', 'rating')
                ->withCount([
                    'reservations as completed_reservations_count' => fn (Builder $query) => $query->where('status', 'completed'),
                ]);

            if ($normalizedCity) {
                $orgId = $this->currentOrgId();

                $query->orderByRaw(
                    'case when exists (
                        select 1 from barber_shops
                        inner join locations on locations.id = barber_shops.location_id
                        where barber_shops.barber_id = barbers.id
                        ' . ($orgId ? 'and barber_shops.organization_id = ?' : '') . '
                        and lower(trim(locations.city)) = ?
                    ) then 0 else 1 end',
                    $orgId ? [$orgId, $normalizedCity] : [$normalizedCity]
                );
            }

            return $query
                ->orderByDesc('reviews_avg_rating')
                ->orderByDesc('completed_reservations_count')
                ->take($limit)
                ->get()
                ->map(fn (Barber $barber) => $this->toRankingPayload($barber));
        });
    }

    private function toRankingPayload(Barber $barber): array
    {
        return [
            'id' => $barber->id,
            'name' => $barber->user->name ?? 'Unknown',
            'email' => $barber->user->email ?? null,
            'avatar_url' => $barber->user->avatar_url ?? null,
            'rating' => round((float) ($barber->reviews_avg_rating ?? 0), 1),
            'completed_reservations_count' => $barber->completed_reservations_count ?? 0,
            'experience_years' => $barber->experience_years,
            'city' => $barber->barberShop?->location?->city,
        ];
    }

    private function currentOrgId(): ?int
    {
        return app()->has('org_id') ? (int) app('org_id') : null;
    }

    private function tenantCacheSegment(): string
    {
        return 'org:' . ($this->currentOrgId() ?? 'public');
    }
}
