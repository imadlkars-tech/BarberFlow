<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Auth;

class SubscriptionMiddleware
{
    public function __construct(private readonly SubscriptionService $subscriptionService)
    {
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $feature)
    {
        $user = Auth::user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Unauthenticated.'], 401);
            }
            return redirect()->route('login');
        }

        // 1. Check feature access (exempt booking from boolean feature access check)
        if ($feature !== 'booking' && !$this->subscriptionService->canAccessFeature($user, $feature)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => "This feature '{$feature}' requires a Pro or Premium plan subscription."
                ], 403);
            }

            return redirect()
                ->route('dashboard')
                ->with('error', "Upgrade your subscription plan to gain access to this feature.");
        }

        // 2. Additional client booking limit check if the feature requested is 'booking'
        if ($feature === 'booking' && !$this->subscriptionService->checkBookingLimit($user)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'error' => "You have reached your monthly booking limit under your Free plan. Upgrade for unlimited bookings."
                ], 403);
            }

            return redirect()
                ->route('dashboard')
                ->with('error', "You have reached your monthly booking limit under your Free plan. Upgrade to a Pro or Premium plan for unlimited bookings.");
        }

        return $next($request);
    }
}
