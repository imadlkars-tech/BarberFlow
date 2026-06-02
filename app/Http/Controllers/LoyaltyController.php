<?php

namespace App\Http\Controllers;

use App\Models\LoyaltyPoint;
use App\Models\Reservation;
use App\Services\LoyaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LoyaltyController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyaltyService) {}

    // ─── Client Routes ────────────────────────────────────────────────────────

    /**
     * Client loyalty dashboard.
     */
    public function dashboard(Request $request): Response
    {
        $user    = $request->user();
        $summary = $this->loyaltyService->getSummary($user);

        Gate::authorize('view', $summary);

        $recentTransactions = $this->loyaltyService->getHistory($user, 5);

        return Inertia::render('Loyalty/Dashboard', [
            'summary'            => [
                'points'           => $summary->points,
                'total_earned'     => $summary->total_earned,
                'total_redeemed'   => $summary->total_redeemed,
                'total_expired'    => $summary->total_expired,
                'tier'             => $summary->tier,
                'tier_label'       => $summary->tier_label,
                'tier_progress'    => $summary->tier_progress,
                'points_to_next'   => $summary->points_to_next_tier,
                'last_earned_at'   => $summary->last_earned_at,
            ],
            'recentTransactions' => $recentTransactions,
            'pointValue'         => config('loyalty.point_value', 0.10),
            'minRedeem'          => config('loyalty.min_redeem', 50),
            'tiers'              => config('loyalty.tiers'),
        ]);
    }

    /**
     * Full paginated transaction history.
     */
    public function history(Request $request): Response
    {
        $user    = $request->user();
        $summary = $this->loyaltyService->getSummary($user);

        Gate::authorize('viewHistory', $summary);

        $transactions = $this->loyaltyService->getHistory($user, 20);

        return Inertia::render('Loyalty/History', [
            'transactions' => $transactions,
            'balance'      => $summary->points,
            'tier'         => $summary->tier,
        ]);
    }

    /**
     * Redeem points against a reservation.
     */
    public function redeem(Request $request)
    {
        $validated = $request->validate([
            'points'         => ['required', 'integer', 'min:' . config('loyalty.min_redeem', 50)],
            'reservation_id' => ['required', 'integer', 'exists:reservations,id'],
        ]);

        $user        = $request->user();
        $summary     = $this->loyaltyService->getSummary($user);

        Gate::authorize('redeem', $summary);

        $reservation = Reservation::findOrFail($validated['reservation_id']);

        // Ensure reservation belongs to this client
        if ($reservation->user_id !== $user->id) {
            abort(403, 'You may only redeem points against your own reservations.');
        }

        try {
            $redemption = $this->loyaltyService->redeemPoints(
                $user,
                (int) $validated['points'],
                $reservation
            );

            return back()->with('success', "Successfully redeemed {$redemption->points_used} points for a " . number_format($redemption->discount_amount, 2) . " MAD discount!");
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // ─── Admin Routes ─────────────────────────────────────────────────────────

    /**
     * Admin loyalty overview — all clients with balances.
     */
    public function adminIndex(Request $request): Response
    {
        $loyaltyPoints = LoyaltyPoint::with('user:id,name,email')
            ->orderByDesc('points')
            ->paginate(25);

        return Inertia::render('Admin/Loyalty/Index', [
            'loyaltyPoints' => $loyaltyPoints,
        ]);
    }

    /**
     * Admin manual point adjustment.
     */
    public function adminAdjust(Request $request)
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'points'  => ['required', 'integer', 'not_in:0'],
            'reason'  => ['required', 'string', 'max:255'],
        ]);

        $admin      = $request->user();
        $targetUser = \App\Models\User::findOrFail($validated['user_id']);

        try {
            $transaction = $this->loyaltyService->adminAdjust(
                $admin,
                $targetUser,
                (int) $validated['points'],
                $validated['reason']
            );

            $action = $validated['points'] > 0 ? 'awarded' : 'deducted';
            return back()->with('success', "Successfully {$action} " . abs($validated['points']) . " points for {$targetUser->name}.");
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['points' => $e->getMessage()]);
        }
    }

    /**
     * Admin loyalty analytics.
     */
    public function analytics(Request $request): Response
    {
        $analytics = $this->loyaltyService->getAdminAnalytics();

        return Inertia::render('Admin/Loyalty/Analytics', [
            'analytics' => $analytics,
        ]);
    }
}
