<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Reservation;
use App\Services\BarberRankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class AnalyticsController extends Controller
{
    public function summary(BarberRankingService $ranking): JsonResponse
    {
        return response()->json(Cache::remember('analytics:summary', now()->addMinutes(10), function () use ($ranking) {
            return [
                'revenue' => [
                    'total' => (float) Payment::where('status', 'completed')->sum('amount'),
                    'monthly' => (float) Payment::where('status', 'completed')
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
}
