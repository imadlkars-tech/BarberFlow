<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\BarberRankingService;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{
    private const STATS_TTL = 300;

    public function __construct(private BarberRankingService $rankingService)
    {
    }

    public function index(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->getDashboardStats(),
        ]);
    }

    private function getDashboardStats(): array
    {
        return Cache::remember('admin.dashboard.stats', self::STATS_TTL, function () {
            $latestReservations = Reservation::with([
                    'user:id,name,email',
                    'barber.user:id,name,email',
                    'payment:id,reservation_id,amount,status',
                    'hairstyle:id,name',
                ])
                ->orderByDesc('created_at')
                ->limit(8)
                ->get();

            return [
                'totalUsers' => User::count(),
                'totalReservations' => Reservation::count(),
                'activeBarbers' => Barber::count(),
                'reservationsToday' => Reservation::whereDate('reservation_date', now()->toDateString())->count(),
                'totalRevenue' => Payment::whereIn('status', ['completed', 'paid'])->sum('amount'),
                'monthlyRevenue' => Payment::whereIn('status', ['completed', 'paid'])
                    ->where('created_at', '>=', now()->startOfMonth())
                    ->sum('amount'),
                'pendingReservations' => Reservation::where('status', 'pending')->count(),
                'confirmedReservations' => Reservation::where('status', 'confirmed')->count(),
                'completedReservations' => Reservation::where('status', 'completed')->count(),
                'cancelledReservations' => Reservation::where('status', 'cancelled')->count(),
                'latestReservations' => $latestReservations,
                'revenueChart' => $this->getRevenueChart(),
                'topBarbers' => $this->rankingService->topBarbers(10),
            ];
        });
    }

    private function getRevenueChart()
    {
        $start = now()->startOfMonth()->subMonths(5);

        $payments = Payment::whereIn('status', ['completed', 'paid'])
            ->where('created_at', '>=', $start)
            ->get(['amount', 'created_at'])
            ->groupBy(fn (Payment $payment) => $payment->created_at->format('Y-m'))
            ->map(fn ($rows) => (float) $rows->sum('amount'));

        return collect(CarbonPeriod::create($start, '1 month', now()->startOfMonth()))
            ->map(fn ($date) => [
                'month' => $date->format('Y-m'),
                'total' => $payments->get($date->format('Y-m'), 0.0),
            ])
            ->values();
    }

    public function reservations(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->getDashboardStats(),
        ]);
    }

    public function users(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->getDashboardStats(),
        ]);
    }

    public function barbers(): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->getDashboardStats(),
        ]);
    }

    public function barberStats(Barber $barber): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'stats' => $this->getDashboardStats(),
            'selectedBarber' => $barber->load('user'),
        ]);
    }
}
