<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Stripe;
use Stripe\PaymentIntent;

class PaymentService
{
    public function __construct()
    {
        $secret = config('services.stripe.secret');
        if (!$secret) {
            throw new \RuntimeException('Stripe API secret key is not configured.');
        }
        Stripe::setApiKey($secret);
    }

    /**
     * Create or retrieve an existing Stripe PaymentIntent for a reservation.
     *
     * Pure production flow: interacts directly with Stripe API.
     */
    public function createOrRetrievePaymentIntent(Reservation $reservation): array
    {
        // 1. Check if there is already an existing payment record
        $payment = Payment::where('reservation_id', $reservation->id)->first();

        if ($payment) {
            if ($payment->status === 'completed') {
                throw new \RuntimeException('This reservation has already been paid.');
            }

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
        $amountInCents = (int) ($reservation->total_price * 100);

        try {
            $intent = PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => 'usd',
                'metadata' => [
                    'reservation_id' => $reservation->id,
                    'user_id' => $reservation->user_id,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error("Stripe PaymentIntent creation failed for Reservation #{$reservation->id}: " . $e->getMessage());
            throw new \RuntimeException("Payment gateway creation failure: " . $e->getMessage());
        }

        // 3. Save local payment record inside a transaction
        DB::transaction(function () use ($reservation, $intent) {
            Payment::create([
                'reservation_id' => $reservation->id,
                'user_id' => $reservation->user_id,
                'amount' => $reservation->total_price,
                'provider' => 'stripe',
                'transaction_id' => $intent->id,
                'status' => 'pending',
            ]);
        });

        return [
            'client_secret' => $intent->client_secret,
            'payment_intent_id' => $intent->id,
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

            if ($payment->status === 'completed') {
                Log::info("Payment #{$payment->id} is already completed.");
                return;
            }

            $payment->update(['status' => 'completed']);

            $reservation = $payment->reservation;
            if ($reservation && $reservation->status !== 'confirmed') {
                $reservation->update(['status' => 'confirmed']);
                Log::info("Reservation #{$reservation->id} status transitioned to confirmed.");

                // Invalidate analytics caches
                app(\App\Services\AnalyticsService::class)->clearAllCacheForReservation($reservation->barber_id);
            }
        });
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

            if ($payment->status !== 'completed') {
                $payment->update(['status' => 'failed']);
            }
        });
    }
}
