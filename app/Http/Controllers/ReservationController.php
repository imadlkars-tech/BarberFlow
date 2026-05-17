<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Models\Reservation;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function store(StoreReservationRequest $request): RedirectResponse
    {
        try {
            $reservation = $this->bookingService->book([
                'user_id' => Auth::id(),
                'barber_id' => $request->validated('barber_id'),
                'hairstyle_id' => $request->validated('hairstyle_id'),
                'reservation_date' => $request->validated('reservation_date'),
                'start_time' => $request->validated('start_time'),
                'end_time' => $request->validated('end_time'),
                'total_price' => $request->validated('total_price'),
                'status' => 'pending',
            ]);

            return redirect()
                ->route('payment.checkout', $reservation)
                ->with('success', 'Reservation created! Please complete payment.');
        } catch (\RuntimeException $e) {
            return back()->withErrors(['booking' => $e->getMessage()]);
        } catch (\Illuminate\Database\QueryException $e) {
            return back()->withErrors([
                'booking' => 'This time slot was just booked. Please select a different time.',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors([
                'booking' => 'An unexpected error occurred. Please try again.',
            ]);
        }
    }

    public function index(): Response
    {
        $reservations = Reservation::where('user_id', Auth::id())
            ->with(['barber.user', 'hairstyle', 'payment', 'review', 'reviews'])
            ->orderByDesc('reservation_date')
            ->orderByDesc('start_time')
            ->get();

        $today = now()->toDateString();
        $upcoming = $reservations->filter(fn (Reservation $reservation) => (
            $reservation->reservation_date->toDateString() >= $today
            && $reservation->status !== 'cancelled'
        ));
        $past = $reservations->filter(fn (Reservation $reservation) => (
            $reservation->reservation_date->toDateString() < $today
            && $reservation->status !== 'cancelled'
        ));

        return Inertia::render('Client/Reservations', [
            'reservations' => $reservations,
            'counts' => [
                'upcoming' => $upcoming->count(),
                'past' => $past->count(),
                'cancelled' => $reservations->where('status', 'cancelled')->count(),
            ],
        ]);
    }

    public function show(Reservation $reservation): Response
    {
        $this->authorize('view', $reservation);

        return Inertia::render('Client/Reservations', [
            'reservations' => [
                $reservation->load(['barber.user', 'hairstyle', 'payment', 'review', 'reviews']),
            ],
            'counts' => [
                'upcoming' => 1,
                'past' => 0,
                'cancelled' => $reservation->status === 'cancelled' ? 1 : 0,
            ],
        ]);
    }

    public function cancel(Reservation $reservation): RedirectResponse
    {
        $this->authorize('cancel', $reservation);

        try {
            $this->bookingService->cancel($reservation);

            return back()->with('success', 'Reservation cancelled successfully.');
        } catch (\RuntimeException|\DomainException $e) {
            return back()->withErrors(['cancel' => $e->getMessage()]);
        }
    }

    public function reschedule(Request $request, Reservation $reservation): RedirectResponse
    {
        $this->authorize('cancel', $reservation);

        $validated = $request->validate([
            'reservation_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);

        try {
            $this->bookingService->reschedule($reservation, $validated);

            return back()->with('success', 'Reservation rescheduled successfully.');
        } catch (\RuntimeException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['error' => 'Unable to reschedule this reservation.']);
        }
    }

    public function confirm(Reservation $reservation): RedirectResponse
    {
        $user = Auth::user();

        if (! $user?->barber || $user->barber->id !== $reservation->barber_id) {
            abort(403);
        }

        try {
            $this->bookingService->confirm($reservation);

            return back()->with('success', 'Reservation confirmed successfully.');
        } catch (\RuntimeException|\DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }
}
