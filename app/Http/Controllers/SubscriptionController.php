<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Plan;
use App\Services\SubscriptionService;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class SubscriptionController extends Controller
{
    public function __construct(private readonly SubscriptionService $subscriptionService)
    {
    }

    /**
     * Display a listing of available plans.
     */
    public function plans()
    {
        $plans = Plan::all();
        $user = Auth::user();
        $activePlan = $user ? $this->subscriptionService->getActivePlan($user) : null;
        $subscription = $user ? \App\Models\Subscription::where('user_id', $user->id)->first() : null;

        return Inertia::render('Subscription/Plans', [
            'plans' => $plans,
            'activePlan' => $activePlan,
            'subscription' => $subscription,
        ]);
    }

    /**
     * Initiate a new plan subscription checkout session.
     */
    public function subscribe(Request $request)
    {
        $request->validate([
            'plan_id' => ['required', 'exists:plans,id'],
        ]);

        $user = Auth::user();
        $plan = Plan::findOrFail($request->input('plan_id'));

        // If trying to subscribe to Free plan, just cancel active plan (upgrade/downgrade handles it)
        if ($plan->slug === 'free') {
            $this->subscriptionService->upgradeOrDowngrade($user, $plan);
            return redirect()->route('dashboard')->with('success', 'Plan downgraded to Free.');
        }

        try {
            $session = $this->subscriptionService->createCheckoutSession($user, $plan);
            
            if (!empty($session['is_mock'])) {
                return redirect()->route('dashboard')->with('success', "Subscribed to {$plan->name} successfully (Mock mode).");
            }

            return redirect()->away($session['checkout_url']);
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Redirect to the Stripe Customer Billing Portal.
     */
    public function portal()
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        try {
            $url = $this->subscriptionService->createBillingPortalSession($user);
            return redirect()->away($url);
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Cancel an active subscription.
     */
    public function cancel()
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        try {
            $this->subscriptionService->cancelSubscription($user);
            return back()->with('success', 'Your subscription has been cancelled and will end at the period finish.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Resume a cancelled subscription.
     */
    public function resume()
    {
        $user = Auth::user();
        if (!$user) {
            abort(401);
        }

        try {
            $this->subscriptionService->resumeSubscription($user);
            return back()->with('success', 'Your subscription has been successfully resumed.');
        } catch (\Throwable $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    /**
     * Handle incoming Stripe webhook requests.
     */
    public function webhook(Request $request)
    {
        $payload = $request->all();
        
        try {
            $this->subscriptionService->handleWebhook($payload);
            return response()->json(['status' => 'received']);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
