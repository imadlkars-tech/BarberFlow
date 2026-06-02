<?php

namespace App\Services;

use App\Models\User;
use App\Models\Subscription;
use App\Models\Plan;
use App\Models\Invoice;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\Checkout\Session as CheckoutSession;
use Stripe\BillingPortal\Session as BillingPortalSession;
use Stripe\Subscription as StripeSubscription;

class SubscriptionService
{
    public function __construct()
    {
        $secret = config('services.stripe.secret');
        if ($secret) {
            Stripe::setApiKey($secret);
        }
    }

    /**
     * Get the active plan for a user. Fallback to Free Plan if none is active.
     */
    public function getActivePlan(User $user): Plan
    {
        $subscription = Subscription::where('user_id', $user->id)
            ->whereIn('stripe_status', ['active', 'trialing'])
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', Carbon::now());
            })
            ->first();

        if (!$subscription) {
            return Plan::where('slug', 'free')->firstOrCreate(
                ['slug' => 'free'],
                [
                    'name' => 'Free',
                    'price' => 0.00,
                    'billing_interval' => 'month',
                    'description' => 'Limited monthly bookings',
                    'features' => [
                        'max_bookings_month' => 5,
                        'chat_access' => false,
                        'advanced_analytics' => false,
                        'ai_recommendations' => false,
                    ],
                    'stripe_price_id' => 'price_free_placeholder',
                ]
            );
        }

        return $subscription->plan;
    }

    /**
     * Check if the user has access to a specific feature flag.
     */
    public function canAccessFeature(User $user, string $feature): bool
    {
        // Admin and Barber always have access to all features
        if ($user->role === 'admin' || $user->role === 'barber') {
            return true;
        }

        $plan = $this->getActivePlan($user);
        return (bool) ($plan->features[$feature] ?? false);
    }

    /**
     * Check if a client has exceeded their monthly booking limit under their plan.
     */
    public function checkBookingLimit(User $user): bool
    {
        $plan = $this->getActivePlan($user);
        $limit = $plan->features['max_bookings_month'] ?? -1;

        if ($limit === -1) {
            return true;
        }

        $bookingsThisMonth = Reservation::where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->count();

        return $bookingsThisMonth < $limit;
    }

    /**
     * Create Stripe Checkout Session for a plan subscription.
     */
    public function createCheckoutSession(User $user, Plan $plan): array
    {
        if ($plan->slug === 'free') {
            throw new \InvalidArgumentException("Free plan does not require checkout session.");
        }

        if (!$this->hasUsableStripeSecret()) {
            // Local/testing mock fallback
            $subscription = Subscription::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'plan_id' => $plan->id,
                    'stripe_subscription_id' => 'sub_mock_' . uniqid(),
                    'stripe_status' => 'active',
                    'trial_ends_at' => Carbon::now()->addDays(14),
                    'current_period_start' => Carbon::now(),
                    'current_period_end' => Carbon::now()->addMonth(),
                    'ends_at' => null,
                ]
            );

            Invoice::create([
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'invoice_number' => 'INV-MOCK-' . time(),
                'amount' => $plan->price,
                'status' => 'paid',
                'stripe_invoice_id' => 'in_mock_' . uniqid(),
            ]);

            return [
                'checkout_session_id' => 'sess_mock_' . uniqid(),
                'checkout_url' => route('dashboard'),
                'is_mock' => true,
            ];
        }

        try {
            $session = CheckoutSession::create([
                'mode' => 'subscription',
                'payment_method_types' => ['card'],
                'customer_email' => $user->email,
                'line_items' => [[
                    'price' => $plan->stripe_price_id ?: 'price_pro_placeholder',
                    'quantity' => 1,
                ]],
                'subscription_data' => [
                    'trial_period_days' => 14,
                ],
                'success_url' => route('dashboard') . '?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => route('dashboard') . '?cancelled=1',
                'metadata' => [
                    'user_id' => $user->id,
                    'plan_id' => $plan->id,
                ],
            ]);

            return [
                'checkout_session_id' => $session->id,
                'checkout_url' => $session->url,
                'is_mock' => false,
            ];
        } catch (\Throwable $e) {
            Log::error("Stripe Subscription Checkout creation failed: " . $e->getMessage());
            throw new \RuntimeException('Subscription gateway creation failure: ' . $e->getMessage());
        }
    }

    /**
     * Create billing portal session.
     */
    public function createBillingPortalSession(User $user): string
    {
        if (!$this->hasUsableStripeSecret()) {
            return route('dashboard');
        }

        // Retrieve active subscription to find customer ID or use metadata sync.
        $subscription = Subscription::where('user_id', $user->id)->first();
        if (!$subscription || !$subscription->stripe_subscription_id) {
            throw new \RuntimeException("No active stripe subscription record found.");
        }

        try {
            $stripeSub = StripeSubscription::retrieve($subscription->stripe_subscription_id);
            $session = BillingPortalSession::create([
                'customer' => $stripeSub->customer,
                'return_url' => route('dashboard'),
            ]);

            return $session->url;
        } catch (\Throwable $e) {
            Log::error("Stripe Billing Portal creation failed: " . $e->getMessage());
            return route('dashboard');
        }
    }

    /**
     * Upgrade or downgrade plan for a user.
     */
    public function upgradeOrDowngrade(User $user, Plan $newPlan): void
    {
        $subscription = Subscription::where('user_id', $user->id)->first();

        if (!$subscription) {
            $this->createCheckoutSession($user, $newPlan);
            return;
        }

        if ($newPlan->slug === 'free') {
            $this->cancelSubscription($user);
            return;
        }

        if (!$this->hasUsableStripeSecret()) {
            DB::transaction(function () use ($subscription, $newPlan, $user) {
                $oldPlanId = $subscription->plan_id;
                $subscription->update([
                    'plan_id' => $newPlan->id,
                    'stripe_status' => 'active',
                    'ends_at' => null,
                ]);

                app(ActivityLogService::class)->record(
                    'subscription.plan_changed',
                    $subscription,
                    ['plan_id' => $oldPlanId],
                    ['plan_id' => $newPlan->id],
                    $user->id
                );
            });
            return;
        }

        try {
            $stripeSub = StripeSubscription::retrieve($subscription->stripe_subscription_id);
            StripeSubscription::update($subscription->stripe_subscription_id, [
                'cancel_at_period_end' => false,
                'proration_behavior' => 'create_prorations',
                'items' => [
                    [
                        'id' => $stripeSub->items->data[0]->id,
                        'price' => $newPlan->stripe_price_id,
                    ],
                ],
            ]);

            DB::transaction(function () use ($subscription, $newPlan, $user) {
                $oldPlanId = $subscription->plan_id;
                $subscription->update([
                    'plan_id' => $newPlan->id,
                    'stripe_status' => 'active',
                    'ends_at' => null,
                ]);

                app(ActivityLogService::class)->record(
                    'subscription.plan_changed',
                    $subscription,
                    ['plan_id' => $oldPlanId],
                    ['plan_id' => $newPlan->id],
                    $user->id
                );
            });
        } catch (\Throwable $e) {
            Log::error("Stripe subscription update failed: " . $e->getMessage());
            throw new \RuntimeException("Subscription update gateway failure: " . $e->getMessage());
        }
    }

    /**
     * Cancel an active subscription.
     */
    public function cancelSubscription(User $user): void
    {
        $subscription = Subscription::where('user_id', $user->id)->first();
        if (!$subscription) {
            return;
        }

        if (!$this->hasUsableStripeSecret()) {
            DB::transaction(function () use ($subscription, $user) {
                $subscription->update([
                    'stripe_status' => 'cancelled',
                    'ends_at' => Carbon::now()->addDays(7), // Grace period
                ]);

                app(ActivityLogService::class)->record(
                    'subscription.cancelled',
                    $subscription,
                    ['stripe_status' => 'active'],
                    ['stripe_status' => 'cancelled'],
                    $user->id
                );
            });
            return;
        }

        try {
            StripeSubscription::update($subscription->stripe_subscription_id, [
                'cancel_at_period_end' => true,
            ]);

            $stripeSub = StripeSubscription::retrieve($subscription->stripe_subscription_id);

            DB::transaction(function () use ($subscription, $stripeSub, $user) {
                $subscription->update([
                    'stripe_status' => 'cancelled',
                    'ends_at' => Carbon::createFromTimestamp($stripeSub->current_period_end),
                ]);

                app(ActivityLogService::class)->record(
                    'subscription.cancelled',
                    $subscription,
                    ['stripe_status' => 'active'],
                    ['stripe_status' => 'cancelled'],
                    $user->id
                );
            });
        } catch (\Throwable $e) {
            Log::error("Stripe subscription cancel failed: " . $e->getMessage());
            throw new \RuntimeException("Subscription cancel gateway failure: " . $e->getMessage());
        }
    }

    /**
     * Resume a cancelled subscription.
     */
    public function resumeSubscription(User $user): void
    {
        $subscription = Subscription::where('user_id', $user->id)->first();
        if (!$subscription || $subscription->stripe_status !== 'cancelled') {
            return;
        }

        if (!$this->hasUsableStripeSecret()) {
            DB::transaction(function () use ($subscription, $user) {
                $subscription->update([
                    'stripe_status' => 'active',
                    'ends_at' => null,
                ]);

                app(ActivityLogService::class)->record(
                    'subscription.resumed',
                    $subscription,
                    ['stripe_status' => 'cancelled'],
                    ['stripe_status' => 'active'],
                    $user->id
                );
            });
            return;
        }

        try {
            StripeSubscription::update($subscription->stripe_subscription_id, [
                'cancel_at_period_end' => false,
            ]);

            DB::transaction(function () use ($subscription, $user) {
                $subscription->update([
                    'stripe_status' => 'active',
                    'ends_at' => null,
                ]);

                app(ActivityLogService::class)->record(
                    'subscription.resumed',
                    $subscription,
                    ['stripe_status' => 'cancelled'],
                    ['stripe_status' => 'active'],
                    $user->id
                );
            });
        } catch (\Throwable $e) {
            Log::error("Stripe subscription resume failed: " . $e->getMessage());
            throw new \RuntimeException("Subscription resume gateway failure: " . $e->getMessage());
        }
    }

    /**
     * Handle incoming Stripe webhook payloads safely.
     */
    public function handleWebhook(array $payload): void
    {
        $type = $payload['type'] ?? '';

        Log::info("Subscription Webhook received: {$type}");

        switch ($type) {
            case 'customer.subscription.created':
            case 'customer.subscription.updated':
                $this->syncStripeSubscription($payload['data']['object']);
                break;
            case 'customer.subscription.deleted':
                $this->terminateStripeSubscription($payload['data']['object']);
                break;
            case 'invoice.payment_succeeded':
                $this->syncStripeInvoice($payload['data']['object']);
                break;
        }
    }

    private function syncStripeSubscription(array $stripeSub): void
    {
        $stripeSubId = $stripeSub['id'];
        $customerEmail = $stripeSub['customer_email'] ?? null;

        // Find plan by price ID
        $priceId = $stripeSub['items']['data'][0]['price']['id'] ?? '';
        $plan = Plan::where('stripe_price_id', $priceId)->first();

        if (!$plan) {
            Log::error("Subscription plan not found for Stripe price ID: {$priceId}");
            return;
        }

        // Find user by email or customer metadata
        $user = null;
        if (!empty($stripeSub['metadata']['user_id'])) {
            $user = User::find($stripeSub['metadata']['user_id']);
        }
        if (!$user && $customerEmail) {
            $user = User::where('email', $customerEmail)->first();
        }

        if (!$user) {
            Log::error("Subscription user not found for Stripe webhook synchronization.");
            return;
        }

        DB::transaction(function () use ($user, $plan, $stripeSub, $stripeSubId) {
            Subscription::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'plan_id' => $plan->id,
                    'stripe_subscription_id' => $stripeSubId,
                    'stripe_status' => $stripeSub['status'] === 'trialing' ? 'trialing' : ($stripeSub['cancel_at_period_end'] ? 'cancelled' : 'active'),
                    'trial_ends_at' => !empty($stripeSub['trial_end']) ? Carbon::createFromTimestamp($stripeSub['trial_end']) : null,
                    'current_period_start' => Carbon::createFromTimestamp($stripeSub['current_period_start']),
                    'current_period_end' => Carbon::createFromTimestamp($stripeSub['current_period_end']),
                    'ends_at' => !empty($stripeSub['ended_at']) ? Carbon::createFromTimestamp($stripeSub['ended_at']) : ($stripeSub['cancel_at_period_end'] ? Carbon::createFromTimestamp($stripeSub['current_period_end']) : null),
                ]
            );
        });
    }

    private function terminateStripeSubscription(array $stripeSub): void
    {
        $stripeSubId = $stripeSub['id'];
        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->first();

        if ($subscription) {
            DB::transaction(function () use ($subscription) {
                $subscription->update([
                    'stripe_status' => 'ended',
                    'ends_at' => Carbon::now(),
                ]);
            });
        }
    }

    private function syncStripeInvoice(array $stripeInvoice): void
    {
        $stripeInvoiceId = $stripeInvoice['id'];
        $stripeSubId = $stripeInvoice['subscription'] ?? null;
        if (!$stripeSubId) return;

        $subscription = Subscription::where('stripe_subscription_id', $stripeSubId)->first();
        if (!$subscription) return;

        Invoice::updateOrCreate(
            ['stripe_invoice_id' => $stripeInvoiceId],
            [
                'user_id' => $subscription->user_id,
                'subscription_id' => $subscription->id,
                'invoice_number' => $stripeInvoice['number'] ?? 'INV-' . time(),
                'amount' => $stripeInvoice['amount_paid'] / 100,
                'status' => 'paid',
                'pdf_url' => $stripeInvoice['hosted_invoice_url'] ?? null,
            ]
        );
    }

    private function hasUsableStripeSecret(): bool
    {
        $secret = (string) config('services.stripe.secret', '');
        return str_starts_with($secret, 'sk_')
            && ! str_contains(strtolower($secret), 'placeholder');
    }
}
