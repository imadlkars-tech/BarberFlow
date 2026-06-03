<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Services\BarberRankingService;
use App\Services\AnalyticsServiceV2;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class AnalyticsController extends Controller
{
    public function summary(BarberRankingService $ranking): JsonResponse
    {
        return response()->json(Cache::remember($this->cacheKey('analytics:summary'), now()->addMinutes(10), function () use ($ranking) {
            return [
                'revenue' => [
                    'total' => (float) Payment::whereIn('status', ['completed', 'paid'])->sum('amount'),
                    'monthly' => (float) Payment::whereIn('status', ['completed', 'paid'])
                        ->where('created_at', '>=', now()->startOfMonth())
                        ->sum('amount'),
                ],
                'bookings' => [
                    'total' => Reservation::count(),
                    'pending' => Reservation::where('status', 'pending')->count(),
                    'confirmed' => Reservation::where('status', 'confirmed')->count(),
                    'completed' => Reservation::where('status', 'completed')->count(),
                    'cancelled' => Reservation::where('status', 'cancelled')->count(),
                ],
                'top_barbers' => $ranking->topBarbers(10),
            ];
        }));
    }

    public function pro(AnalyticsServiceV2 $analytics): JsonResponse
    {
        return response()->json($analytics->dashboard());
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
