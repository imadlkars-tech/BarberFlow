<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Reservation;
use App\Models\Payment;
use Stripe\Stripe;
use Stripe\Checkout\Session;

class PaymentController extends Controller
{
    public function checkout(Request $request, Reservation $reservation)
    {
        // 1. Validate the reservation
        if ($reservation->user_id !== auth()->id()) {
            abort(403, 'Unauthorized access to reservation.');
        }

        if ($reservation->status !== 'pending') {
            return redirect()->route('dashboard')->with('error', 'This reservation is already processed.');
        }

        // Check if a completed payment already exists to prevent duplicate charges
        if ($reservation->payment()->where('status', 'completed')->exists()) {
            return redirect()->route('dashboard')->with('error', 'This reservation is already paid.');
        }

        // 2. Setup Stripe
        $stripeKey = config('services.stripe.secret') ?? env('STRIPE_SECRET');
        if (!$stripeKey) {
            return redirect()->back()->with('error', 'Payment gateway is currently offline.');
        }
        
        Stripe::setApiKey($stripeKey);

        // 3. Create Checkout Session
        try {
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [[
                    'price_data' => [
                        'currency' => 'usd',
                        'product_data' => [
                            'name' => 'BarberFlow Premium Grooming',
                            'description' => "Appointment on {$reservation->reservation_date} at {$reservation->start_time}",
                        ],
                        'unit_amount' => ($reservation->total_price ?? 25.00) * 100, 
                    ],
                    'quantity' => 1,
                ]],
                'mode' => 'payment',
                'success_url' => route('payment.success') . '?session_id={CHECKOUT_SESSION_ID}&res_id=' . $reservation->id,
                'cancel_url' => route('payment.cancel'),
            ]);

            return redirect()->away($session->url);
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Stripe session creation failed: ' . $e->getMessage());
        }
    }

    public function success(Request $request)
    {
        $stripeKey = config('services.stripe.secret') ?? env('STRIPE_SECRET');
        Stripe::setApiKey($stripeKey);
        
        $sessionId = $request->get('session_id');
        $reservationId = $request->get('res_id');
        $reservation = Reservation::findOrFail($reservationId);

        try {
            $session = Session::retrieve($sessionId);

            if ($session->payment_status === 'paid') {
                // Prevent duplicate processing if already confirmed (e.g. page refresh)
                if ($reservation->status === 'confirmed' && $reservation->payment()->where('status', 'completed')->exists()) {
                    return redirect()->route('dashboard')->with('success', 'Payment already verified.');
                }

                $reservation->update(['status' => 'confirmed']);
                $reservation->user->notify(new \App\Notifications\ReservationConfirmed($reservation));

                Payment::create([
                    'reservation_id' => $reservation->id,
                    'user_id' => $reservation->user_id,
                    'amount' => $reservation->total_price ?? 25.00,
                    'provider' => 'stripe',
                    'transaction_id' => $session->payment_intent,
                    'status' => 'completed',
                ]);

                return redirect()->route('dashboard')->with('success', 'Payment verified. See you at the shop!');
            }
        } catch (\Exception $e) {
            return redirect()->route('dashboard')->with('error', 'Verification error: ' . $e->getMessage());
        }

        return redirect()->route('dashboard')->with('error', 'Payment status could not be verified.');
    }
}
