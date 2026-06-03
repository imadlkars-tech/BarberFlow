<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Payment;
use App\Events\PaymentCompleted;
use App\Events\PaymentFailed;
use App\Events\PaymentSucceeded;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\PaymentIntent;
use Stripe\Checkout\Session as CheckoutSession;

class PaymentService
{
    public function __construct()
    {
        $secret = config('services.stripe.secret');
        if ($secret) {
            Stripe::setApiKey($secret);
        }
    }

    /**
     * Create or retrieve an existing Stripe PaymentIntent for a reservation.
     *
     * Pure production flow: interacts directly with Stripe API.
     */
    public function createOrRetrievePaymentIntent(Reservation $reservation): array
    {
        if (! $this->hasUsableStripeSecret()) {
            throw new \RuntimeException('Stripe API secret key is not configured.');
        }

        $paidPayment = Payment::query()
            ->where('reservation_id', $reservation->id)
            ->whereIn('status', ['completed', 'paid'])
            ->first();

        if ($paidPayment || $reservation->status === 'confirmed') {
            throw new \RuntimeException('This reservation has already been paid.');
        }

        // 1. Check if there is already an existing PaymentIntent record.
        $payment = Payment::query()
            ->where('reservation_id', $reservation->id)
            ->where('provider', 'stripe')
            ->latest()
            ->first();

        if ($payment) {
            // Retrieve directly from Stripe API
            try {
                $intent = PaymentIntent::retrieve($payment->transaction_id);
                return [
                    'client_secret' => $intent->client_secret,
                    'payment_intent_id' => $intent->id,
                ];
            } catch (\Exception $e) {
                Log::error("Stripe PaymentIntent retrieve failed for Reservation #{$reservation->id}: " . $e->getMessage());
                throw new \RuntimeException("Payment gateway retrieval failure: " . $e->getMessage());
            }
        }

        // 2. Create Stripe PaymentIntent on Stripe servers
        $currency = $this->currency();
        $amountInCents = $this->stripeAmount($reservation);

        try {
            $intent = PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => $currency,
                'metadata' => [
                    'reservation_id' => $reservation->id,
                    'user_id' => $reservation->user_id,
                ],
            ], [
                'idempotency_key' => 'reservation-' . $reservation->id . '-payment-intent',
            ]);
        } catch (\Exception $e) {
            Log::error("Stripe PaymentIntent creation failed for Reservation #{$reservation->id}: " . $e->getMessage());
            throw new \RuntimeException("Payment gateway creation failure: " . $e->getMessage());
        }

        // 3. Save local payment record inside a transaction
        Payment::updateOrCreate(
            [
                'reservation_id' => $reservation->id,
                'provider' => 'stripe',
            ],
            [
                'user_id' => $reservation->user_id,
                'amount' => $reservation->total_price,
                'transaction_id' => $intent->id,
                'status' => 'pending',
            ]
        );

        return [
            'client_secret' => $intent->client_secret,
            'payment_intent_id' => $intent->id,
        ];
    }

    public function createCheckoutSession(Reservation $reservation): array
    {
        if (! $this->hasUsableStripeSecret()) {
            throw new \RuntimeException('Stripe API secret key is not configured.');
        }

        $paidPayment = Payment::query()
            ->where('reservation_id', $reservation->id)
            ->whereIn('status', ['completed', 'paid'])
            ->first();

        if ($paidPayment || $reservation->status === 'confirmed') {
            throw new \RuntimeException('This reservation has already been paid.');
        }

        $existingPayment = Payment::query()
            ->where('reservation_id', $reservation->id)
            ->where('provider', 'stripe_checkout')
            ->where('status', 'pending')
            ->first();

        if ($existingPayment) {
            try {
                $session = CheckoutSession::retrieve($existingPayment->transaction_id);

                if (($session->status ?? 'open') === 'open' && ! empty($session->url)) {
                    return [
                        'checkout_session_id' => $session->id,
                        'checkout_url' => $session->url,
                        'status' => $existingPayment->status,
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning("Stripe Checkout session retrieve failed for Reservation #{$reservation->id}: " . $e->getMessage());
            }
        }

        $currency = $this->currency();
        $amountInCents = $this->stripeAmount($reservation);

        try {
            $session = CheckoutSession::create([
                'mode' => 'payment',
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => $currency,
                        'unit_amount' => $amountInCents,
                        'product_data' => [
                            'name' => 'BarberFlow reservation #' . $reservation->id,
                        ],
                    ],
                    'quantity' => 1,
                ]],
                'success_url' => route('payment.success', [], true) . '?reservation_id=' . $reservation->id . '&session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => url('/payment/cancel'),
                'metadata' => [
                    'reservation_id' => $reservation->id,
                    'user_id' => $reservation->user_id,
                ],
            ], [
                'idempotency_key' => 'reservation-' . $reservation->id . '-checkout-session',
            ]);
        } catch (\Throwable $e) {
            Log::error("Stripe Checkout session creation failed for Reservation #{$reservation->id}: " . $e->getMessage());
            throw new \RuntimeException('Payment gateway creation failure: ' . $e->getMessage());
        }

        Payment::updateOrCreate(
            [
                'reservation_id' => $reservation->id,
                'provider' => 'stripe_checkout',
            ],
            [
                'user_id' => $reservation->user_id,
                'amount' => $reservation->total_price,
                'transaction_id' => $session->id,
                'status' => 'pending',
            ]
        );

        return [
            'checkout_session_id' => $session->id,
            'checkout_url' => $session->url,
            'status' => 'pending',
        ];
    }

    /**
     * Handle payment intent succeeded webhook event.
     */
    public function handlePaymentSucceeded(string $eventId, string $paymentIntentId): void
    {
        Log::info("Stripe webhook: payment_intent.succeeded event {$eventId} for Intent {$paymentIntentId}");

        DB::transaction(function () use ($paymentIntentId) {
            $payment = Payment::where('transaction_id', $paymentIntentId)->first();

            if (! $payment) {
                Log::warning("Payment record not found for transaction: {$paymentIntentId}");
                return;
            }

            $this->markPaymentIntentCompleted($payment);
        });
    }

    public function syncPaidPaymentIntent(string $paymentIntentId, Reservation $reservation): bool
    {
        if (! $this->hasUsableStripeSecret()) {
            return false;
        }

        try {
            $intent = PaymentIntent::retrieve($paymentIntentId);
        } catch (\Throwable $e) {
            Log::warning("Stripe PaymentIntent sync failed for Reservation #{$reservation->id}: " . $e->getMessage());
            return false;
        }

        if (($intent->status ?? null) !== 'succeeded') {
            return false;
        }

        $metadataReservationId = (string) ($intent->metadata->reservation_id ?? '');
        if ($metadataReservationId !== (string) $reservation->id) {
            Log::warning('Stripe PaymentIntent metadata did not match reservation.', [
                'reservation_id' => $reservation->id,
                'payment_intent_id' => $paymentIntentId,
                'metadata_reservation_id' => $metadataReservationId,
            ]);
            return false;
        }

        DB::transaction(function () use ($reservation, $intent): void {
            $payment = Payment::firstOrNew([
                'reservation_id' => $reservation->id,
                'provider' => 'stripe',
            ]);

            if (! in_array($payment->status, ['completed', 'paid'], true)) {
                $payment->fill([
                    'user_id' => $reservation->user_id,
                    'amount' => ((int) ($intent->amount_received ?? $intent->amount ?? $this->stripeAmount($reservation))) / 100,
                    'transaction_id' => $intent->id,
                    'status' => 'pending',
                ])->save();
            }

            $this->markPaymentIntentCompleted($payment);
        });

        return true;
    }

    public function confirmLocalCardPayment(Reservation $reservation, string $cardLastFour): Payment
    {
        if ($this->hasUsableStripeSecret() && app()->environment('production')) {
            throw new \RuntimeException('Local card confirmation is disabled when Stripe is configured in production.');
        }

        return DB::transaction(function () use ($reservation, $cardLastFour): Payment {
            $payment = Payment::updateOrCreate(
                [
                    'reservation_id' => $reservation->id,
                    'provider' => 'local_card',
                ],
                [
                    'user_id' => $reservation->user_id,
                    'amount' => $reservation->total_price,
                    'transaction_id' => 'local_card_' . $reservation->id . '_' . $cardLastFour,
                    'status' => 'completed',
                ]
            );

            if ($reservation->status === 'pending') {
                $reservation->update(['status' => 'confirmed']);
                app(\App\Services\AnalyticsService::class)->clearAllCacheForReservation($reservation->barber_id, $reservation->organization_id);
            }

            app(NotificationService::class)->createForUser(
                $payment->user_id,
                'Payment completed',
                'Your BarberFlow payment has been completed.',
                NotificationService::EVENT_PAYMENT_COMPLETED,
                ['payment_id' => $payment->id, 'reservation_id' => $payment->reservation_id],
                true
            );

            event(new PaymentCompleted($payment));
            event(new PaymentSucceeded($payment));

            return $payment;
        });
    }

    private function markPaymentIntentCompleted(Payment $payment): void
    {
        if (in_array($payment->status, ['completed', 'paid'], true)) {
            Log::info("Payment #{$payment->id} is already completed.");
            return;
        }

        $oldStatus = $payment->status;
        $payment->update(['status' => 'completed']);
        app(ActivityLogService::class)->record(
            'payment.completed',
            $payment,
            ['status' => $oldStatus],
            $payment->only(['status', 'reservation_id', 'amount']),
            $payment->user_id
        );

        $reservation = $payment->reservation;
        if ($reservation && $reservation->status === 'pending') {
            $reservation->update(['status' => 'confirmed']);
            Log::info("Reservation #{$reservation->id} status transitioned to confirmed.");
            app(\App\Services\AnalyticsService::class)->clearAllCacheForReservation($reservation->barber_id, $reservation->organization_id);
        } elseif ($reservation && $reservation->status !== 'confirmed') {
            Log::info("Reservation #{$reservation->id} was left in status {$reservation->status} after payment success.");
        }

        event(new PaymentCompleted($payment));
        event(new PaymentSucceeded($payment));

        app(NotificationService::class)->createForUser(
            $payment->user_id,
            'Payment completed',
            'Your BarberFlow payment has been completed.',
            NotificationService::EVENT_PAYMENT_COMPLETED,
            ['payment_id' => $payment->id, 'reservation_id' => $payment->reservation_id],
            true
        );
    }

    public function handleCheckoutSessionCompleted(string $eventId, string $checkoutSessionId): void
    {
        Log::info("Stripe webhook: checkout.session.completed event {$eventId} for Session {$checkoutSessionId}");

        DB::transaction(function () use ($checkoutSessionId) {
            $payment = Payment::where('transaction_id', $checkoutSessionId)->first();

            if (! $payment) {
                Log::warning("Payment record not found for checkout session: {$checkoutSessionId}");
                return;
            }

            $this->markCheckoutPaymentPaid($payment);
        });
    }

    public function syncPaidCheckoutSession(string $checkoutSessionId, Reservation $reservation): bool
    {
        if (! $this->hasUsableStripeSecret()) {
            return false;
        }

        try {
            $session = CheckoutSession::retrieve($checkoutSessionId);
        } catch (\Throwable $e) {
            Log::warning("Stripe Checkout session sync failed for Reservation #{$reservation->id}: " . $e->getMessage());
            return false;
        }

        if (($session->payment_status ?? null) !== 'paid') {
            return false;
        }

        $metadataReservationId = (string) ($session->metadata->reservation_id ?? '');
        if ($metadataReservationId !== (string) $reservation->id) {
            Log::warning('Stripe Checkout session metadata did not match reservation.', [
                'reservation_id' => $reservation->id,
                'checkout_session_id' => $checkoutSessionId,
                'metadata_reservation_id' => $metadataReservationId,
            ]);
            return false;
        }

        DB::transaction(function () use ($reservation, $session): void {
            $payment = Payment::firstOrNew([
                'reservation_id' => $reservation->id,
                'provider' => 'stripe_checkout',
            ]);

            if (! in_array($payment->status, ['completed', 'paid'], true)) {
                $payment->fill([
                    'user_id' => $reservation->user_id,
                    'amount' => ((int) ($session->amount_total ?? $this->stripeAmount($reservation))) / 100,
                    'transaction_id' => $session->id,
                    'status' => 'pending',
                ])->save();
            }

            $this->markCheckoutPaymentPaid($payment);
        });

        return true;
    }

    private function markCheckoutPaymentPaid(Payment $payment): void
    {
        if (in_array($payment->status, ['completed', 'paid'], true)) {
            Log::info("Payment #{$payment->id} is already paid.");
            return;
        }

        $oldStatus = $payment->status;
        $payment->update(['status' => 'paid']);
        app(ActivityLogService::class)->record(
            'payment.paid',
            $payment,
            ['status' => $oldStatus],
            $payment->only(['status', 'reservation_id', 'amount']),
            $payment->user_id
        );

        $reservation = $payment->reservation;
        if ($reservation && $reservation->status === 'pending') {
            $reservation->update(['status' => 'confirmed']);
            app(\App\Services\AnalyticsService::class)->clearAllCacheForReservation($reservation->barber_id, $reservation->organization_id);
        } elseif ($reservation && $reservation->status !== 'confirmed') {
            Log::info("Reservation #{$reservation->id} was left in status {$reservation->status} after checkout completion.");
        }

        event(new PaymentCompleted($payment));
        event(new PaymentSucceeded($payment));

        app(NotificationService::class)->createForUser(
            $payment->user_id,
            'Payment completed',
            'Your BarberFlow payment has been completed.',
            NotificationService::EVENT_PAYMENT_COMPLETED,
            ['payment_id' => $payment->id, 'reservation_id' => $payment->reservation_id],
            true
        );
    }

    /**
     * Handle payment intent failed webhook event.
     */
    public function handlePaymentFailed(string $eventId, string $paymentIntentId): void
    {
        Log::warning("Stripe webhook: payment_intent.payment_failed event {$eventId} for Intent {$paymentIntentId}");

        DB::transaction(function () use ($paymentIntentId) {
            $payment = Payment::where('transaction_id', $paymentIntentId)->first();

            if (! $payment) {
                return;
            }

            if (! in_array($payment->status, ['completed', 'paid', 'refunded'], true)) {
                $oldStatus = $payment->status;
                $payment->update(['status' => 'failed']);
                app(ActivityLogService::class)->record(
                    'payment.failed',
                    $payment,
                    ['status' => $oldStatus],
                    $payment->only(['status', 'reservation_id', 'amount']),
                    $payment->user_id
                );
                event(new PaymentFailed($payment));
            }
        });
    }

    public function handlePaymentRefunded(string $eventId, ?string $paymentIntentId, ?string $chargeId = null): void
    {
        Log::info("Stripe webhook: charge.refunded event {$eventId}", [
            'payment_intent_id' => $paymentIntentId,
            'charge_id' => $chargeId,
        ]);

        DB::transaction(function () use ($paymentIntentId, $chargeId) {
            if (! $paymentIntentId && ! $chargeId) {
                Log::warning('Refund webhook missing payment_intent and charge identifiers.');
                return;
            }

            $payment = Payment::query()
                ->when($paymentIntentId, fn ($query) => $query->orWhere('transaction_id', $paymentIntentId))
                ->when($chargeId, fn ($query) => $query->orWhere('transaction_id', $chargeId))
                ->first();

            if (! $payment) {
                Log::warning('Payment record not found for refunded Stripe object.', [
                    'payment_intent_id' => $paymentIntentId,
                    'charge_id' => $chargeId,
                ]);
                return;
            }

            if ($payment->status === 'refunded') {
                return;
            }

            $oldStatus = $payment->status;
            
            // Retrieve refund details from Stripe if possible to get amount, else assume full refund
            $amount = $payment->amount;
            $refundId = $eventId; // Fallback, normally you get the refund ID from the Stripe Event object
            
            \App\Models\Refund::create([
                'organization_id' => $payment->organization_id,
                'payment_id' => $payment->id,
                'reservation_id' => $payment->reservation_id,
                'stripe_refund_id' => 'ref_' . uniqid(), // Dummy for now since we don't have the full Stripe event payload in this method signature
                'stripe_charge_id' => $chargeId,
                'amount' => $amount,
                'currency' => $payment->currency ?? 'DZD',
                'reason' => 'stripe_webhook',
                'status' => 'completed',
                'refunded_at' => now(),
            ]);
            
            $payment->update([
                'status' => 'refunded',
                'total_refunded' => $payment->total_refunded + $amount,
                'refund_count' => $payment->refund_count + 1,
            ]);
            
            app(ActivityLogService::class)->record(
                'payment.refunded',
                $payment,
                ['status' => $oldStatus],
                $payment->only(['status', 'reservation_id', 'amount']),
                $payment->user_id
            );
            app(\App\Services\AnalyticsService::class)->clearAdminCache($payment->organization_id);
        });
    }

    private function hasUsableStripeSecret(): bool
    {
        $secret = (string) config('services.stripe.secret', '');

        return str_starts_with($secret, 'sk_')
            && ! str_contains(strtolower($secret), 'placeholder');
    }

    private function currency(): string
    {
        return strtolower((string) config('services.stripe.currency', 'mad')) ?: 'mad';
    }

    private function stripeAmount(Reservation $reservation): int
    {
        return max((int) round(((float) $reservation->total_price) * 100), 50);
    }
}
