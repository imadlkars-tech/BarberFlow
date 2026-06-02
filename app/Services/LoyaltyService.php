<?php

namespace App\Services;

use App\Events\LoyaltyPointsEarned;
use App\Events\LoyaltyPointsExpired;
use App\Events\LoyaltyPointsRedeemed;
use App\Events\LoyaltyTierUpgraded;
use App\Models\LoyaltyPoint;
use App\Models\LoyaltyRedemption;
use App\Models\LoyaltyTransaction;
use App\Models\Reservation;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LoyaltyService
{
    // ─── Configuration Helpers ────────────────────────────────────────────────

    private function earnRate(): float
    {
        return (float) config('loyalty.earn_rate', 0.10);
    }

    private function expiryDays(): int
    {
        return (int) config('loyalty.expiry_days', 365);
    }

    private function pointValue(): float
    {
        return (float) config('loyalty.point_value', 0.10);
    }

    private function minRedeem(): int
    {
        return (int) config('loyalty.min_redeem', 50);
    }

    private function maxRedeemPercent(): float
    {
        return (float) config('loyalty.max_redeem_percent', 0.50);
    }

    // ─── Balance ──────────────────────────────────────────────────────────────

    /**
     * Get the current spendable balance for a user.
     * Balance = total earn points - redeemed - expired (from ledger).
     */
    public function getBalance(User $user): int
    {
        $lp = LoyaltyPoint::where('user_id', $user->id)->first();
        return $lp ? max(0, (int) $lp->points) : 0;
    }

    /**
     * Get or create the loyalty_points summary row for a user.
     */
    public function getSummary(User $user): LoyaltyPoint
    {
        return LoyaltyPoint::firstOrCreate(
            ['user_id' => $user->id],
            [
                'points'        => 0,
                'total_earned'  => 0,
                'total_redeemed'=> 0,
                'total_expired' => 0,
                'tier'          => 'bronze',
            ]
        );
    }

    // ─── Earning ──────────────────────────────────────────────────────────────

    /**
     * Award loyalty points for a completed reservation.
     * Preserves backward-compatible signature from Phase 1.
     */
    public function awardPointsForReservation(Reservation $reservation): void
    {
        $userId  = $reservation->user_id;
        $amount  = (float) $reservation->total_price;
        $points  = (int) round($amount * $this->earnRate());

        if ($points <= 0) {
            return;
        }

        // Idempotency guard – do not double-award for same reservation
        $alreadyAwarded = LoyaltyTransaction::where('user_id', $userId)
            ->where('reservation_id', $reservation->id)
            ->where('type', 'earn')
            ->exists();

        if ($alreadyAwarded) {
            Log::info("Loyalty: points already awarded for Reservation #{$reservation->id} – skipping.");
            return;
        }

        $user = $reservation->user;
        if (!$user) {
            Log::warning("Loyalty: cannot award points – user not found for Reservation #{$reservation->id}");
            return;
        }

        DB::transaction(function () use ($user, $points, $reservation) {
            $lp = $this->getSummary($user);

            $newBalance    = $lp->points + $points;
            $newTotalEarned = $lp->total_earned + $points;
            $oldTier       = $lp->tier;
            $newTier       = LoyaltyPoint::resolveTier($newTotalEarned);

            // Write ledger entry
            $transaction = LoyaltyTransaction::create([
                'user_id'       => $user->id,
                'type'          => 'earn',
                'points'        => $points,
                'balance_after' => $newBalance,
                'description'   => "Earned for completed reservation #{$reservation->id}",
                'reservation_id'=> $reservation->id,
                'expires_at'    => Carbon::now()->addDays($this->expiryDays()),
            ]);

            // Update summary
            $lp->update([
                'points'        => $newBalance,
                'total_earned'  => $newTotalEarned,
                'tier'          => $newTier,
                'last_earned_at'=> Carbon::now(),
                'tier_updated_at' => $newTier !== $oldTier ? Carbon::now() : $lp->tier_updated_at,
            ]);

            Log::info("Loyalty: awarded {$points} pts to User #{$user->id} for Reservation #{$reservation->id}. Balance: {$newBalance}");

            // Events
            event(new LoyaltyPointsEarned($user, $points, $newBalance, $transaction));

            if ($newTier !== $oldTier) {
                event(new LoyaltyTierUpgraded($user, $oldTier, $newTier));
            }

            app(ActivityLogService::class)->record(
                'loyalty.points_earned',
                $lp,
                ['points' => $lp->getOriginal('points'), 'tier' => $oldTier],
                ['points' => $newBalance, 'tier' => $newTier],
                $user->id
            );
        });
    }

    // ─── Redemption ───────────────────────────────────────────────────────────

    /**
     * Redeem points for a discount on an upcoming reservation.
     *
     * @param  User        $user
     * @param  int         $pointsToRedeem
     * @param  Reservation $reservation
     * @return LoyaltyRedemption
     * @throws \InvalidArgumentException
     * @throws \RuntimeException
     */
    public function redeemPoints(User $user, int $pointsToRedeem, Reservation $reservation): LoyaltyRedemption
    {
        if ($pointsToRedeem < $this->minRedeem()) {
            throw new \InvalidArgumentException(
                "Minimum redemption is {$this->minRedeem()} points."
            );
        }

        $maxDiscount   = $reservation->total_price * $this->maxRedeemPercent();
        $discountAmount = min($pointsToRedeem * $this->pointValue(), $maxDiscount);
        $actualPoints   = (int) ceil($discountAmount / $this->pointValue());

        return DB::transaction(function () use ($user, $actualPoints, $discountAmount, $reservation) {
            /** @var LoyaltyPoint $lp */
            $lp = LoyaltyPoint::where('user_id', $user->id)->lockForUpdate()->first();

            if (!$lp || $lp->points < $actualPoints) {
                throw new \RuntimeException(
                    "Insufficient loyalty points. Available: " . ($lp->points ?? 0) . ", Required: {$actualPoints}."
                );
            }

            $newBalance = $lp->points - $actualPoints;

            // Write debit ledger entry
            $transaction = LoyaltyTransaction::create([
                'user_id'        => $user->id,
                'type'           => 'redeem',
                'points'         => -$actualPoints,
                'balance_after'  => $newBalance,
                'description'    => "Redeemed {$actualPoints} pts for " . number_format($discountAmount, 2) . " MAD discount on Reservation #{$reservation->id}",
                'reservation_id' => $reservation->id,
                'expires_at'     => null,
            ]);

            // Create redemption record
            $redemption = LoyaltyRedemption::create([
                'user_id'               => $user->id,
                'reservation_id'        => $reservation->id,
                'loyalty_transaction_id'=> $transaction->id,
                'points_used'           => $actualPoints,
                'discount_amount'       => $discountAmount,
                'status'                => 'applied',
            ]);

            // Update summary
            $lp->update([
                'points'         => $newBalance,
                'total_redeemed' => $lp->total_redeemed + $actualPoints,
            ]);

            Log::info("Loyalty: redeemed {$actualPoints} pts for User #{$user->id} on Reservation #{$reservation->id}. Discount: {$discountAmount} MAD. Balance: {$newBalance}");

            event(new LoyaltyPointsRedeemed($user, $actualPoints, $discountAmount, $newBalance, $redemption));

            app(ActivityLogService::class)->record(
                'loyalty.points_redeemed',
                $lp,
                ['points' => $lp->getOriginal('points')],
                ['points' => $newBalance, 'redeemed' => $actualPoints, 'discount' => $discountAmount],
                $user->id
            );

            return $redemption;
        });
    }

    // ─── Expiry ───────────────────────────────────────────────────────────────

    /**
     * Expire all overdue earn transactions for a given user.
     * Called by ExpireLoyaltyPoints job.
     */
    public function expirePointsForUser(User $user): int
    {
        $expiredCount = 0;

        $expiredTransactions = LoyaltyTransaction::where('user_id', $user->id)
            ->where('type', 'earn')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', Carbon::now())
            ->get();

        if ($expiredTransactions->isEmpty()) {
            return 0;
        }

        DB::transaction(function () use ($user, $expiredTransactions, &$expiredCount) {
            $lp = LoyaltyPoint::where('user_id', $user->id)->lockForUpdate()->first();
            if (!$lp) {
                return;
            }

            foreach ($expiredTransactions as $earnTx) {
                // Check if already expired (avoid re-expiring)
                $alreadyExpired = LoyaltyTransaction::where('user_id', $user->id)
                    ->where('type', 'expire')
                    ->where('description', 'LIKE', "%transaction #{$earnTx->id}%")
                    ->exists();

                if ($alreadyExpired) {
                    continue;
                }

                // Points available to expire (must be positive)
                $expirePoints = min($earnTx->points, $lp->points);
                if ($expirePoints <= 0) {
                    continue;
                }

                $newBalance = max(0, $lp->points - $expirePoints);

                LoyaltyTransaction::create([
                    'user_id'       => $user->id,
                    'type'          => 'expire',
                    'points'        => -$expirePoints,
                    'balance_after' => $newBalance,
                    'description'   => "Expired points from transaction #{$earnTx->id}",
                    'reservation_id'=> $earnTx->reservation_id,
                    'expires_at'    => null,
                ]);

                $lp->update([
                    'points'        => $newBalance,
                    'total_expired' => $lp->total_expired + $expirePoints,
                ]);

                $lp->refresh();
                $expiredCount++;
            }

            if ($expiredCount > 0) {
                Log::info("Loyalty: expired points from {$expiredCount} transaction(s) for User #{$user->id}");

                event(new LoyaltyPointsExpired($user, $expiredCount, $lp->points));

                app(ActivityLogService::class)->record(
                    'loyalty.points_expired',
                    $lp,
                    [],
                    ['expired_transactions' => $expiredCount, 'balance' => $lp->points],
                    null
                );
            }
        });

        return $expiredCount;
    }

    // ─── Admin Controls ───────────────────────────────────────────────────────

    /**
     * Manually adjust points for a user (admin action).
     *
     * @param  User   $admin
     * @param  User   $targetUser
     * @param  int    $points  Positive to add, negative to deduct
     * @param  string $reason
     */
    public function adminAdjust(User $admin, User $targetUser, int $points, string $reason): LoyaltyTransaction
    {
        if ($points === 0) {
            throw new \InvalidArgumentException("Adjustment points cannot be zero.");
        }

        return DB::transaction(function () use ($admin, $targetUser, $points, $reason) {
            $lp = $this->getSummary($targetUser);

            // Prevent balance going negative
            if ($points < 0 && abs($points) > $lp->points) {
                $points = -$lp->points; // cap at current balance
            }

            $newBalance = max(0, $lp->points + $points);
            $oldTier    = $lp->tier;

            $transaction = LoyaltyTransaction::create([
                'user_id'       => $targetUser->id,
                'type'          => 'adjust',
                'points'        => $points,
                'balance_after' => $newBalance,
                'description'   => "Admin adjustment by #{$admin->id}: {$reason}",
                'expires_at'    => $points > 0 ? Carbon::now()->addDays($this->expiryDays()) : null,
            ]);

            $updateData = ['points' => $newBalance];
            if ($points > 0) {
                $newTotalEarned = $lp->total_earned + $points;
                $newTier        = LoyaltyPoint::resolveTier($newTotalEarned);
                $updateData['total_earned'] = $newTotalEarned;
                $updateData['tier']         = $newTier;
                if ($newTier !== $oldTier) {
                    $updateData['tier_updated_at'] = Carbon::now();
                    event(new LoyaltyTierUpgraded($targetUser, $oldTier, $newTier));
                }
            }

            $lp->update($updateData);

            app(ActivityLogService::class)->record(
                'loyalty.admin_adjust',
                $lp,
                ['points' => $lp->getOriginal('points')],
                ['points' => $newBalance, 'adjustment' => $points, 'reason' => $reason],
                $admin->id
            );

            return $transaction;
        });
    }

    // ─── History ──────────────────────────────────────────────────────────────

    /**
     * Paginated transaction history for a user.
     */
    public function getHistory(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return LoyaltyTransaction::where('user_id', $user->id)
            ->with('reservation:id,reservation_date,total_price')
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    // ─── Analytics ────────────────────────────────────────────────────────────

    /**
     * Loyalty analytics for admin dashboard.
     */
    public function getAdminAnalytics(): array
    {
        return [
            'total_points_issued'   => LoyaltyTransaction::where('type', 'earn')->sum('points'),
            'total_points_redeemed' => LoyaltyTransaction::where('type', 'redeem')->sum(DB::raw('ABS(points)')),
            'total_points_expired'  => LoyaltyTransaction::where('type', 'expire')->sum(DB::raw('ABS(points)')),
            'active_members'        => LoyaltyPoint::where('points', '>', 0)->count(),
            'tier_distribution'     => LoyaltyPoint::selectRaw('tier, count(*) as count')
                ->groupBy('tier')
                ->pluck('count', 'tier'),
            'top_earners'           => LoyaltyPoint::with('user:id,name,email')
                ->orderByDesc('total_earned')
                ->limit(10)
                ->get(),
            'expiring_soon'         => LoyaltyTransaction::with('user:id,name,email')
                ->expiringSoon(30)
                ->selectRaw('user_id, SUM(points) as points_expiring')
                ->groupBy('user_id')
                ->orderByDesc('points_expiring')
                ->limit(10)
                ->get(),
            'redemption_rate'       => $this->getRedemptionRate(),
        ];
    }

    private function getRedemptionRate(): float
    {
        $totalEarned   = LoyaltyTransaction::where('type', 'earn')->sum('points');
        $totalRedeemed = LoyaltyTransaction::where('type', 'redeem')->sum(DB::raw('ABS(points)'));

        if ($totalEarned <= 0) {
            return 0.0;
        }

        return round(($totalRedeemed / $totalEarned) * 100, 1);
    }

    // ─── Expiry Warning ───────────────────────────────────────────────────────

    /**
     * Get users with points expiring within N days (for warning notifications).
     */
    public function getUsersWithExpiringPoints(int $days): Collection
    {
        return LoyaltyTransaction::expiringSoon($days)
            ->selectRaw('user_id, SUM(points) as expiring_points, MIN(expires_at) as earliest_expiry')
            ->groupBy('user_id')
            ->with('user')
            ->get()
            ->filter(fn($row) => $row->user !== null);
    }

    // ─── Discount Calculation ─────────────────────────────────────────────────

    /**
     * Calculate the MAD discount for a given number of points and reservation price.
     */
    public function calculateDiscount(int $points, float $reservationPrice): array
    {
        $maxDiscount    = $reservationPrice * $this->maxRedeemPercent();
        $rawDiscount    = $points * $this->pointValue();
        $discount       = min($rawDiscount, $maxDiscount);
        $pointsUsed     = (int) ceil($discount / $this->pointValue());

        return [
            'points_used'     => $pointsUsed,
            'discount_amount' => round($discount, 2),
            'price_after'     => round(max(0, $reservationPrice - $discount), 2),
        ];
    }
}
