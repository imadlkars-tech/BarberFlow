<?php

namespace App\Services;

use App\Models\CustomerSegment;
use App\Models\Payment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CustomerSegmentationService
{
    /**
     * Calculate the RFM (Recency, Frequency, Monetary) scores for a user.
     */
    public function calculateRFM(User $user): array
    {
        // Recency: days since last completed booking (lower = better)
        $lastBooking = Reservation::where('user_id', $user->id)
            ->where('status', 'completed')
            ->latest('reservation_date')
            ->value('reservation_date');

        $daysSinceLastBooking = $lastBooking
            ? abs(now()->diffInDays(\Carbon\Carbon::parse($lastBooking)))
            : 999;

        // Recency score: 0–100 (higher = more recent)
        $recencyScore = match (true) {
            $daysSinceLastBooking <= 7  => 100,
            $daysSinceLastBooking <= 14 => 90,
            $daysSinceLastBooking <= 30 => 70,
            $daysSinceLastBooking <= 60 => 50,
            $daysSinceLastBooking <= 90 => 30,
            $daysSinceLastBooking <= 120 => 15,
            default                     => 0,
        };

        // Frequency: total completed bookings
        $totalBookings = Reservation::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();

        $frequencyScore = min(100, $totalBookings * 10);

        // Monetary: total paid amount
        $totalSpend = Payment::where('user_id', $user->id)
            ->whereIn('status', ['paid', 'completed'])
            ->sum('amount');

        $monetaryScore = min(100, (int) ($totalSpend / 5));

        $rfmScore = (int) (($recencyScore + $frequencyScore + $monetaryScore) / 3);

        return [
            'recency_score'        => $recencyScore,
            'frequency_score'      => $frequencyScore,
            'monetary_score'       => $monetaryScore,
            'rfm_score'            => $rfmScore,
            'days_since_booking'   => $daysSinceLastBooking,
            'total_bookings'       => $totalBookings,
            'total_spend'          => (float) $totalSpend,
        ];
    }

    /**
     * Classify a user into a segment based on their RFM data.
     */
    public function classifySegment(array $rfm, User $user): string
    {
        $days     = $rfm['days_since_booking'];
        $bookings = $rfm['total_bookings'];
        $spend    = $rfm['total_spend'];

        // Check loyalty tier for VIP
        $loyaltyTier = $user->loyaltyPoints?->tier ?? 'bronze';
        if (in_array($loyaltyTier, ['gold', 'platinum']) || $spend > 200) {
            return 'vip';
        }

        // Never booked = new
        if ($bookings === 0) {
            return 'new';
        }

        // Churned: > 120 days inactive
        if ($days > 120) {
            return 'churned';
        }

        // At risk: 60–120 days
        if ($days > 60) {
            return 'at_risk';
        }

        // Returning: has bookings and was active within 60 days
        if ($bookings >= 2) {
            return 'returning';
        }

        // Single booking, recent
        return 'new';
    }

    /**
     * Recalculate and persist segment for a single user.
     */
    public function recalculateForUser(User $user): CustomerSegment
    {
        $rfm     = $this->calculateRFM($user);
        $segment = $this->classifySegment($rfm, $user);

        return CustomerSegment::updateOrCreate(
            ['user_id' => $user->id],
            [
                'segment'            => $segment,
                'recency_score'      => $rfm['recency_score'],
                'frequency_score'    => $rfm['frequency_score'],
                'monetary_score'     => $rfm['monetary_score'],
                'rfm_score'          => $rfm['rfm_score'],
                'last_calculated_at' => now(),
            ]
        );
    }

    /**
     * Batch recalculate all client segments.
     */
    public function recalculateAll(): void
    {
        User::where('role', 'client')->chunk(100, function (Collection $users) {
            foreach ($users as $user) {
                $this->recalculateForUser($user);
            }
        });
    }

    /**
     * Get users at churn risk (at_risk or churned).
     */
    public function getChurnRiskUsers(): Collection
    {
        return CustomerSegment::atRisk()
            ->with('user:id,name,email,created_at')
            ->orderByDesc('rfm_score')
            ->get();
    }

    /**
     * Get a summary count of each segment.
     */
    public function getSegmentSummary(): array
    {
        $counts = CustomerSegment::select('segment', DB::raw('count(*) as total'))
            ->groupBy('segment')
            ->pluck('total', 'segment')
            ->toArray();

        $segments = ['new', 'returning', 'vip', 'at_risk', 'churned'];

        $summary = [];
        foreach ($segments as $seg) {
            $summary[$seg] = $counts[$seg] ?? 0;
        }
        $summary['total'] = array_sum($summary);

        return $summary;
    }
}
