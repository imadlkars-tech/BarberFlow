<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use App\Services\BarberRankingService;
use App\Services\PredictionService;
use App\Services\CustomerSegmentationService;
use App\Jobs\GeneratePredictionsJob;
use App\Jobs\GenerateRecommendationsJob;
use App\Jobs\RecalculateCustomerSegmentsJob;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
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

    public function chatMonitoring(): Response
    {
        return Inertia::render('Admin/ChatMonitoring');
    }

    private function getDashboardStats(): array
    {
        return Cache::remember($this->cacheKey('admin.dashboard.stats'), self::STATS_TTL, function () {
            $latestReservations = Reservation::with([
                    'user:id,name,email',
                    'barber.user:id,name,email',
                    'payment:id,reservation_id,amount,status',
                    'hairstyle:id,name',
                    'reminders:id,reservation_id,type,status,sent_at',
                    'smsDeliveries:id,reservation_id,status,sent_at',
                ])
                ->orderByDesc('created_at')
                ->limit(8)
                ->get();

            return [
                'totalUsers' => $this->usersForCurrentOrganization()->count(),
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

    /**
     * Renders predictions and hourly heatmap analytics.
     */
    public function aiAnalytics(Request $request): Response
    {
        $predictionService = app(PredictionService::class);
        
        $bookingsSnapshot = $predictionService->getLatestSnapshot('bookings_next_week');
        $peakHoursSnapshot = $predictionService->getLatestSnapshot('peak_hours');
        $revenueSnapshot = $predictionService->getLatestSnapshot('revenue_forecast');
        
        if (!$bookingsSnapshot || !$peakHoursSnapshot || !$revenueSnapshot) {
            $predictionService->snapshotPredictions();
            $bookingsSnapshot = $predictionService->getLatestSnapshot('bookings_next_week');
            $peakHoursSnapshot = $predictionService->getLatestSnapshot('peak_hours');
            $revenueSnapshot = $predictionService->getLatestSnapshot('revenue_forecast');
        }

        $barbers = Barber::with('user:id,name')->get();
        $barberPerformance = [];
        foreach ($barbers as $barber) {
            $perf = $predictionService->getLatestSnapshot('barber_performance', $barber->id);
            if ($perf) {
                $barberPerformance[] = [
                    'barber_name' => $barber->user?->name,
                    'metrics' => $perf->prediction,
                ];
            }
        }

        return Inertia::render('Admin/AIAnalytics', [
            'bookingsNextWeek' => $bookingsSnapshot?->prediction ?? [],
            'peakHours' => $peakHoursSnapshot?->prediction ?? [],
            'revenueForecast' => $revenueSnapshot?->prediction ?? [],
            'barberPerformance' => $barberPerformance,
        ]);
    }

    /**
     * Renders customer segment breakdown with RFM values.
     */
    public function customerSegments(Request $request): Response
    {
        $segmentService = app(CustomerSegmentationService::class);
        
        $summary = $segmentService->getSegmentSummary();
        if (($summary['total'] ?? 0) === 0) {
            $segmentService->recalculateAll();
            $summary = $segmentService->getSegmentSummary();
        }

        $churnRiskUsers = $segmentService->getChurnRiskUsers();

        return Inertia::render('Admin/CustomerSegments', [
            'summary' => $summary,
            'churnRiskUsers' => $churnRiskUsers,
        ]);
    }

    /**
     * Manually triggers AI updates.
     */
    public function triggerJobs(Request $request)
    {
        RecalculateCustomerSegmentsJob::dispatch();
        GeneratePredictionsJob::dispatch();
        
        $this->usersForCurrentOrganization()
            ->where('role', 'client')
            ->chunk(100, function ($users) {
            foreach ($users as $user) {
                GenerateRecommendationsJob::dispatch($user->id);
            }
        });

        return redirect()->back()->with('success', 'AI jobs dispatched successfully. Snapshots will update in the background.');
    }

    private function currentOrgId(): ?int
    {
        return app()->has('org_id') ? (int) app('org_id') : null;
    }

    private function cacheKey(string $key): string
    {
        return $key . ':org:' . ($this->currentOrgId() ?? 'none');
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
