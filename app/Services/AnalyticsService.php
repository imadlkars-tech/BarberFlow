<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\User;
use App\Models\Barber;
use App\Models\Payment;
use Carbon\Carbon;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    public function getAdminStats()
    {
        return [
            'totalUsers' => Cache::remember($this->cacheKey('admin_total_users'), 600, fn() => $this->usersForCurrentOrganization()->count()),
            'totalReservations' => Cache::remember($this->cacheKey('admin_total_reservations'), 600, fn() => Reservation::count()),
            'activeBarbers' => Cache::remember($this->cacheKey('admin_active_barbers'), 600, fn() => Barber::count()),
            'reservationsToday' => Cache::remember($this->cacheKey('admin_reservations_today'), 300, fn() => Reservation::whereDate('reservation_date', Carbon::today())->count()),
            'totalRevenue' => Cache::remember($this->cacheKey('admin_total_revenue'), 600, fn() => Payment::whereIn('status', ['completed', 'paid'])->sum('amount')),
            'monthlyRevenue' => Cache::remember($this->cacheKey('admin_monthly_revenue'), 600, fn() => Payment::whereIn('status', ['completed', 'paid'])
                ->where('created_at', '>=', Carbon::now()->startOfMonth())
                ->sum('amount')),
            'latestReservations' => Reservation::with(['user', 'barber.user'])
                ->orderByDesc('created_at')
                ->limit(8)
                ->get(),
        ];
    }

    public function getBarberStats(int $barberId)
    {
        return [
            // Dynamic data - real-time
            'todayReservations' => Reservation::where('barber_id', $barberId)
                ->whereDate('reservation_date', Carbon::today())
                ->with(['user', 'services'])
                ->get(),
            'upcomingSchedule' => Reservation::where('barber_id', $barberId)
                ->where('reservation_date', '>=', Carbon::today())
                ->with(['user', 'services'])
                ->orderBy('reservation_date')
                ->orderBy('start_time')
                ->limit(5)
                ->get(),
            
            // Historical & Aggregate data - cached
            'totalBookings' => Cache::remember($this->cacheKey("barber_total_bookings_{$barberId}"), 600, fn() => Reservation::where('barber_id', $barberId)->count()),
            'monthlyEarnings' => Cache::remember($this->cacheKey("barber_monthly_earnings_{$barberId}"), 600, fn() => Reservation::where('barber_id', $barberId)
                ->where('status', 'confirmed')
                ->where('reservation_date', '>=', Carbon::now()->startOfMonth())
                ->sum('total_price')),
            'completedReservations' => Cache::remember($this->cacheKey("barber_completed_reservations_{$barberId}"), 600, fn() => Reservation::where('barber_id', $barberId)
                ->where('status', 'confirmed')
                ->where('reservation_date', '<', Carbon::now()->toDateString())
                ->count()),
            'busiestDays' => Cache::remember($this->cacheKey("barber_busiest_days_{$barberId}"), 600, fn() => Reservation::where('barber_id', $barberId)
                ->selectRaw('reservation_date, count(*) as count')
                ->groupBy('reservation_date')
                ->orderByDesc('count')
                ->limit(3)
                ->get()),
            'topServices' => Cache::remember($this->cacheKey("barber_top_services_{$barberId}"), 600, fn() => DB::table('reservation_service')
                ->join('reservations', 'reservation_service.reservation_id', '=', 'reservations.id')
                ->join('services', 'reservation_service.service_id', '=', 'services.id')
                ->where('reservations.barber_id', $barberId)
                ->when($this->currentOrgId(), fn ($query, $orgId) => $query
                    ->where('reservations.organization_id', $orgId)
                    ->where('services.organization_id', $orgId))
                ->select('services.name', DB::raw('count(*) as count'))
                ->groupBy('services.id', 'services.name')
                ->orderByDesc('count')
                ->limit(5)
                ->get()),
        ];
    }

    public function clearAdminCache(?int $organizationId = null)
    {
        Cache::forget($this->cacheKey('admin_total_users', $organizationId));
        Cache::forget($this->cacheKey('admin_total_reservations', $organizationId));
        Cache::forget($this->cacheKey('admin_active_barbers', $organizationId));
        Cache::forget($this->cacheKey('admin_reservations_today', $organizationId));
        Cache::forget($this->cacheKey('admin_total_revenue', $organizationId));
        Cache::forget($this->cacheKey('admin_monthly_revenue', $organizationId));
        Cache::forget($this->cacheKey('admin.dashboard.stats', $organizationId));
        Cache::forget($this->cacheKey('analytics:summary', $organizationId));
        Cache::forget($this->cacheKey('analytics:pro:v2', $organizationId));
        Cache::forget('admin.dashboard.stats');
        Cache::forget('analytics:summary');
        Cache::forget('analytics:pro:v2');
        Cache::forget('barbers:list:version');
        Cache::forget('barbers:top:org:' . ($organizationId ?? $this->currentOrgId() ?? 'public') . ':10');
        Cache::forget('barbers:top:10');
    }

    public function clearBarberCache(int $barberId, ?int $organizationId = null)
    {
        Cache::forget($this->cacheKey("barber_total_bookings_{$barberId}", $organizationId));
        Cache::forget($this->cacheKey("barber_monthly_earnings_{$barberId}", $organizationId));
        Cache::forget($this->cacheKey("barber_completed_reservations_{$barberId}", $organizationId));
        Cache::forget($this->cacheKey("barber_busiest_days_{$barberId}", $organizationId));
        Cache::forget($this->cacheKey("barber_top_services_{$barberId}", $organizationId));
    }

    public function clearAllCacheForReservation(int $barberId, ?int $organizationId = null)
    {
        $this->clearAdminCache($organizationId);
        $this->clearBarberCache($barberId, $organizationId);
    }

    private function currentOrgId(): ?int
    {
        return app()->has('org_id') ? (int) app('org_id') : null;
    }

    private function cacheKey(string $key, ?int $organizationId = null): string
    {
        return $key . ':org:' . ($organizationId ?? $this->currentOrgId() ?? 'none');
    }

    private function usersForCurrentOrganization()
    {
        $query = User::query();

        if ($orgId = $this->currentOrgId()) {
            $query->whereHas('organizations', fn ($organizationQuery) => $organizationQuery
                ->where('organizations.id', $orgId));
        }

        return $query;
    }
}
