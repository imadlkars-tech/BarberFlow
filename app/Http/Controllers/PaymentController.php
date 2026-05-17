<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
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

        if ($reservation->status === 'confirmed') {
            return redirect()
                ->route('payment.success')
                ->with('reservation_id', $reservation->id)
                ->with('already_paid', true);
        }

        try {
            $intentData = $this->paymentService->createOrRetrievePaymentIntent($reservation);

            return Inertia::render('Payment/Checkout', [
                'reservation'   => $reservation->load('barber.user', 'hairstyle'),
                'clientSecret'  => $intentData['client_secret'],
                'stripeKey'     => config('services.stripe.key'),
            ]);

        } catch (\RuntimeException $e) {
            return redirect()
                ->route('dashboard')
                ->withErrors(['payment' => $e->getMessage()]);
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

        if (! $reservationId) {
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

        return Inertia::render('Payment/Success', [
            'reservation' => $reservation,
        ]);
    }
}
