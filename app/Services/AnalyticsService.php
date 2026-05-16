<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\User;
use App\Models\Barber;
use App\Models\Payment;
use Carbon\Carbon;

class AnalyticsService
{
    public function getAdminStats()
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        
        return [
            'totalUsers' => User::count(),
            'activeBarbers' => Barber::count(),
            'reservationsToday' => Reservation::whereDate('reservation_date', Carbon::today())->count(),
            'monthlyRevenue' => Payment::where('status', 'completed')
                ->where('created_at', '>=', $startOfMonth)
                ->sum('amount'),
        ];
    }

    public function getBarberStats(int $barberId)
    {
        return [
            'todayReservations' => Reservation::where('barber_id', $barberId)
                ->whereDate('reservation_date', Carbon::today())
                ->with(['user', 'services'])
                ->get(),
            'monthlyEarnings' => Reservation::where('barber_id', $barberId)
                ->where('status', 'confirmed')
                ->where('reservation_date', '>=', Carbon::now()->startOfMonth())
                ->sum('total_price'),
            'upcomingSchedule' => Reservation::where('barber_id', $barberId)
                ->where('reservation_date', '>=', Carbon::today())
                ->with(['user', 'services'])
                ->orderBy('reservation_date')
                ->orderBy('start_time')
                ->limit(5)
                ->get(),
        ];
    }
}
