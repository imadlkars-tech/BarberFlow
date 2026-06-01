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
            'totalUsers' => Cache::remember('admin_total_users', 600, fn() => User::count()),
            'totalReservations' => Cache::remember('admin_total_reservations', 600, fn() => Reservation::count()),
            'activeBarbers' => Cache::remember('admin_active_barbers', 600, fn() => Barber::count()),
            'reservationsToday' => Cache::remember('admin_reservations_today', 300, fn() => Reservation::whereDate('reservation_date', Carbon::today())->count()),
            'totalRevenue' => Cache::remember('admin_total_revenue', 600, fn() => Payment::whereIn('status', ['completed', 'paid'])->sum('amount')),
            'monthlyRevenue' => Cache::remember('admin_monthly_revenue', 600, fn() => Payment::whereIn('status', ['completed', 'paid'])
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
            'totalBookings' => Cache::remember("barber_total_bookings_{$barberId}", 600, fn() => Reservation::where('barber_id', $barberId)->count()),
            'monthlyEarnings' => Cache::remember("barber_monthly_earnings_{$barberId}", 600, fn() => Reservation::where('barber_id', $barberId)
                ->where('status', 'confirmed')
                ->where('reservation_date', '>=', Carbon::now()->startOfMonth())
                ->sum('total_price')),
            'completedReservations' => Cache::remember("barber_completed_reservations_{$barberId}", 600, fn() => Reservation::where('barber_id', $barberId)
                ->where('status', 'confirmed')
                ->where('reservation_date', '<', Carbon::now()->toDateString())
                ->count()),
            'busiestDays' => Cache::remember("barber_busiest_days_{$barberId}", 600, fn() => Reservation::where('barber_id', $barberId)
                ->selectRaw('reservation_date, count(*) as count')
                ->groupBy('reservation_date')
                ->orderByDesc('count')
                ->limit(3)
                ->get()),
            'topServices' => Cache::remember("barber_top_services_{$barberId}", 600, fn() => DB::table('reservation_service')
                ->join('reservations', 'reservation_service.reservation_id', '=', 'reservations.id')
                ->join('services', 'reservation_service.service_id', '=', 'services.id')
                ->where('reservations.barber_id', $barberId)
                ->select('services.name', DB::raw('count(*) as count'))
                ->groupBy('services.id', 'services.name')
                ->orderByDesc('count')
                ->limit(5)
                ->get()),
        ];
    }

    public function clearAdminCache()
    {
        Cache::forget('admin_total_users');
        Cache::forget('admin_total_reservations');
        Cache::forget('admin_active_barbers');
        Cache::forget('admin_reservations_today');
        Cache::forget('admin_total_revenue');
        Cache::forget('admin_monthly_revenue');
        Cache::forget('admin.dashboard.stats');
        Cache::forget('analytics:summary');
        Cache::forget('analytics:pro:v2');
        Cache::forget('barbers:list:version');
        Cache::forget('barbers:top:10');
    }

    public function clearBarberCache(int $barberId)
    {
        Cache::forget("barber_total_bookings_{$barberId}");
        Cache::forget("barber_monthly_earnings_{$barberId}");
        Cache::forget("barber_completed_reservations_{$barberId}");
        Cache::forget("barber_busiest_days_{$barberId}");
        Cache::forget("barber_top_services_{$barberId}");
    }

    public function clearAllCacheForReservation(int $barberId)
    {
        $this->clearAdminCache();
        $this->clearBarberCache($barberId);
    }
}
