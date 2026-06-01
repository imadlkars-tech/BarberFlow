<?php

namespace App\Http\Controllers;

use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Webhook;


/**
 * StripeWebhookController — Handles Stripe webhook events.
 *
 * Security model:
 *   1. Signature verified FIRST before any processing
 *   2. All event processing is idempotent via PaymentService
 *   3. Always returns 200 to Stripe after signature verification,
 *      even on processing errors — this prevents Stripe from retrying
 *      indefinitely when the error is on our side.
 *
 * Route: POST /stripe/webhook (no web/auth middleware)
 */
class StripeWebhookController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    /**
     * Handle incoming Stripe webhook.
     *
     * Important: This controller must NOT use the `web` middleware group
     * because Stripe doesn't send CSRF tokens.
     * Verification is done via webhook signature instead.
     */
    public function handle(Request $request): Response
    {
        $payload   = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret    = config('services.stripe.webhook_secret');

        if (! $secret || ! $sigHeader) {
            Log::warning('Stripe webhook rejected because signature configuration is incomplete.', [
                'has_secret' => (bool) $secret,
                'has_signature' => (bool) $sigHeader,
                'ip' => $request->ip(),
            ]);

            return response('Webhook signature verification unavailable', 400);
        }

        // ── Verify webhook signature ─────────────────────────────────────────────
        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (SignatureVerificationException $e) {
            Log::warning('Stripe webhook signature verification failed', [
                'error' => $e->getMessage(),
                'ip'    => $request->ip(),
            ]);
            return response('Invalid signature', 400);
        } catch (\UnexpectedValueException $e) {
            Log::warning('Stripe webhook payload parse failed', ['error' => $e->getMessage()]);
            return response('Invalid payload', 400);
        }

        Log::info('Stripe webhook received', [
            'event_id'   => $event->id,
            'event_type' => $event->type,
        ]);

        // ── Deduplicate Webhook Event (Idempotency) ──────────────────────────────
        $eventProcessed = DB::table('webhook_events')
            ->where('event_id', $event->id)
            ->exists();

        if ($eventProcessed) {
            Log::info('Stripe webhook event already processed. Skipping.', [
                'event_id' => $event->id,
            ]);
            return response('Webhook already processed', 200);
        }

        // Save event ID to DB to prevent duplicate concurrent/subsequent processing
        try {
            DB::table('webhook_events')->insert([
                'provider' => 'stripe',
                'event_id' => $event->id,
                'event_type' => $event->type,
                'status' => 'received',
                'payload' => json_encode($event->toArray()),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('processed_stripe_events')->insertOrIgnore([
                'event_id' => $event->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            // Unique index constraint catches concurrent racing webhooks perfectly!
            Log::info('Stripe webhook event already processed concurrently. Skipping.', [
                'event_id' => $event->id,
            ]);
            return response('Webhook already processed concurrently', 200);
        }



        // ── Route to handler (all handlers are idempotent) ───────────────────────
        try {
            match ($event->type) {
                'payment_intent.succeeded' => $this->paymentService->handlePaymentSucceeded(
                    $event->id,
                    $event->data->object->id
                ),
                'payment_intent.payment_failed' => $this->paymentService->handlePaymentFailed(
                    $event->id,
                    $event->data->object->id
                ),
                'checkout.session.completed' => $this->paymentService->handleCheckoutSessionCompleted(
                    $event->id,
                    $event->data->object->id
                ),
                'charge.refunded' => $this->paymentService->handlePaymentRefunded(
                    $event->id,
                    $event->data->object->payment_intent ?? null,
                    $event->data->object->id ?? null
                ),
                // Add more event types as needed
                default => Log::info('Unhandled Stripe event type', ['type' => $event->type]),
            };

            DB::table('webhook_events')
                ->where('event_id', $event->id)
                ->update([
                    'status' => 'processed',
                    'processed_at' => now(),
                    'updated_at' => now(),
                ]);
        } catch (\Throwable $e) {
            // Log the error but STILL return 200 to Stripe.
            // Returning 4xx/5xx would cause Stripe to retry the webhook,
            // which could cause double-processing if our handler was partially successful.
            // The idempotency guards in PaymentService handle retries safely.
            Log::error('Stripe webhook processing error', [
                'event_id'   => $event->id,
                'event_type' => $event->type,
                'error'      => $e->getMessage(),
                'trace'      => $e->getTraceAsString(),
            ]);

            DB::table('webhook_events')
                ->where('event_id', $event->id)
                ->update([
                    'status' => 'failed',
                    'updated_at' => now(),
                ]);
        }

        // Always return 200 after signature verification passes
        return response('Webhook received', 200);
    }
}
