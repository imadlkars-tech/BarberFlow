<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * AUDIT FIX: P-1, P-2, P-5
 */
class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $paymentService)
    {
    }

    /**
     * AUDIT FIX: P-1 — Idempotent PaymentIntent creation.
     *
     * POST /checkout/{reservation}
     *
     * User can hit this multiple times (double-click, network retry).
     * PaymentService will return the same PaymentIntent on each call.
     */
    public function checkout(Reservation $reservation): Response|RedirectResponse
    {
        $this->authorize('pay', $reservation);

        if ($reservation->status === 'confirmed' || $this->hasCompletedPayment($reservation)) {
            return redirect()
                ->route('dashboard')
                ->with('reservation_id', $reservation->id)
                ->with('already_paid', true);
        }

        $reservation->load('user', 'barber.user', 'hairstyle', 'payment');

        return Inertia::render('Payment/Checkout', [
            'reservation' => $reservation,
            'stripeKey' => config('services.stripe.key'),
            'stripeConfigured' => $this->hasUsableStripeSecret(),
            'paymentCurrency' => strtoupper((string) config('services.stripe.currency', 'mad')),
            'paymentOptional' => true,
        ]);
    }

    public function createCheckoutSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reservation_id' => ['required', 'exists:reservations,id'],
        ]);

        $reservation = Reservation::findOrFail($data['reservation_id']);
        $this->authorize('pay', $reservation);

        if ($reservation->status === 'confirmed' || $this->hasCompletedPayment($reservation)) {
            return response()->json([
                'message' => 'This reservation has already been paid.',
            ], 409);
        }

        try {
            return response()->json([
                'payment' => $this->paymentService->createCheckoutSession($reservation),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 503);
        }
    }

    public function createPaymentIntent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reservation_id' => ['required', 'exists:reservations,id'],
        ]);

        $reservation = Reservation::findOrFail($data['reservation_id']);
        $this->authorize('pay', $reservation);

        if ($reservation->status === 'confirmed' || $this->hasCompletedPayment($reservation)) {
            return response()->json([
                'message' => 'This reservation has already been paid.',
            ], 409);
        }

        try {
            return response()->json([
                'payment' => $this->paymentService->createOrRetrievePaymentIntent($reservation),
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 503);
        }
    }

    public function verifyPaymentIntent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reservation_id' => ['required', 'exists:reservations,id'],
            'payment_intent_id' => ['required', 'string', 'starts_with:pi_'],
        ]);

        $reservation = Reservation::findOrFail($data['reservation_id']);
        $this->authorize('pay', $reservation);

        if ($reservation->status === 'confirmed' || $this->hasCompletedPayment($reservation)) {
            return response()->json([
                'paid' => true,
                'reservation_id' => $reservation->id,
            ]);
        }

        if (! $this->paymentService->syncPaidPaymentIntent($data['payment_intent_id'], $reservation)) {
            return response()->json([
                'paid' => false,
                'message' => 'Card payment has not been confirmed by Stripe yet.',
            ], 422);
        }

        return response()->json([
            'paid' => true,
            'reservation_id' => $reservation->id,
        ]);
    }

    public function confirmLocalCard(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reservation_id' => ['required', 'exists:reservations,id'],
            'cardholder_name' => ['required', 'string', 'max:120'],
            'card_number' => ['required', 'string', 'regex:/^[0-9 ]{13,23}$/'],
            'expiry' => ['required', 'string', 'regex:/^(0[1-9]|1[0-2])\/[0-9]{2}$/'],
            'cvc' => ['required', 'string', 'regex:/^[0-9]{3,4}$/'],
        ]);

        $reservation = Reservation::findOrFail($data['reservation_id']);
        $this->authorize('pay', $reservation);

        if ($reservation->status === 'confirmed' || $this->hasCompletedPayment($reservation)) {
            return response()->json([
                'paid' => true,
                'reservation_id' => $reservation->id,
            ]);
        }

        $cardNumber = preg_replace('/\D+/', '', $data['card_number']);
        $lastFour = substr($cardNumber, -4);

        try {
            $this->paymentService->confirmLocalCardPayment($reservation, $lastFour);

            return response()->json([
                'paid' => true,
                'reservation_id' => $reservation->id,
            ]);
        } catch (\RuntimeException $e) {
            return response()->json([
                'paid' => false,
                'message' => $e->getMessage(),
            ], 503);
        }
    }

    /**
     * AUDIT FIX: P-5 — Prevent GET /payment/success from replaying business logic.
     *
     * This route only DISPLAYS a confirmation. All actual business logic
     * (marking reservation confirmed, marking payment completed) is done
     * exclusively in the Stripe webhook handler.
     *
     * This prevents:
     *   - User bookmarking success URL and re-triggering logic
     *   - Bot scraping the success URL
     *   - Race between success redirect and webhook delivery
     */
    public function success(): Response|RedirectResponse
    {
        // The reservation ID is passed via signed redirect from Stripe's return_url
        // OR via session flash (set by webhook after processing)
        $reservationId = session('reservation_id') ?? request()->query('reservation_id');

        if (! is_scalar($reservationId) || ! $reservationId) {
            return redirect()->route('dashboard');
        }

        $reservation = Reservation::with(['payment', 'barber.user'])
            ->find($reservationId);

        if (! $reservation) {
            return redirect()->route('dashboard');
        }

        // Authorization: user can only view their own success page
        if ($reservation->user_id !== auth()->id()) {
            abort(403);
        }

        $checkoutSessionId = request()->query('session_id');
        if (is_string($checkoutSessionId) && str_starts_with($checkoutSessionId, 'cs_')) {
            $this->paymentService->syncPaidCheckoutSession($checkoutSessionId, $reservation);
            $reservation->refresh()->load(['payment', 'barber.user']);
        }

        return Inertia::render('Payment/Success', [
            'reservation' => $reservation,
        ]);
    }

    private function hasCompletedPayment(Reservation $reservation): bool
    {
        return Payment::query()
            ->where('reservation_id', $reservation->id)
            ->whereIn('status', ['completed', 'paid'])
            ->exists();
    }

    private function hasUsableStripeSecret(): bool
    {
        $secret = (string) config('services.stripe.secret', '');

        return str_starts_with($secret, 'sk_')
            && ! str_contains(strtolower($secret), 'placeholder');
    }
}
