<?php

namespace App\Http\Controllers;

use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class ReservationController extends Controller
{
    protected $reservationService;

    public function __construct(ReservationService $reservationService)
    {
        $this->reservationService = $reservationService;
    }

    public function index()
    {
        $user = Auth::user();
        $today = Carbon::today()->toDateString();

        $reservations = $user->reservations()
            ->with('barber.user')
            ->orderBy('reservation_date', 'desc')
            ->get();

        return Inertia::render('Client/Reservations', [
            'reservations' => $reservations,
            'counts' => [
                'upcoming' => $reservations->where('reservation_date', '>=', $today)
                    ->whereIn('status', ['pending', 'confirmed'])->count(),
                'past' => $reservations->where('reservation_date', '<', $today)->count(),
                'cancelled' => $reservations->where('status', 'cancelled')->count(),
            ],
        ]);
    }

    public function cancel(Request $request, Reservation $reservation)
    {
        // Ownership check
        if ($reservation->user_id !== Auth::id()) {
            abort(403);
        }

        // Logic-only cancellation reason (not stored in DB schema)
        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        // Can only cancel pending or confirmed reservations
        if (!in_array($reservation->status, ['pending', 'confirmed'])) {
            return back()->withErrors(['error' => 'This reservation cannot be cancelled.']);
        }

        $reservation->update(['status' => 'cancelled']);

        return redirect()->route('reservations.index')
            ->with('success', 'Reservation cancelled successfully.');
    }

    public function reschedule(Request $request, Reservation $reservation)
    {
        // Ownership check
        if ($reservation->user_id !== Auth::id()) {
            abort(403);
        }

        if (!in_array($reservation->status, ['pending', 'confirmed'])) {
            return back()->withErrors(['error' => 'This reservation cannot be rescheduled.']);
        }

        $data = $request->validate([
            'reservation_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
        ]);

        try {
            DB::transaction(function () use ($reservation, $data) {
                // Strictly enforce barber's schedule availability and check for conflicts with buffer time
                $this->reservationService->validateAvailability(
                    $reservation->barber_id,
                    $data['reservation_date'],
                    $data['start_time'],
                    $data['end_time'],
                    $reservation->id // Exclude current reservation
                );

                $reservation->update([
                    'reservation_date' => $data['reservation_date'],
                    'start_time' => $data['start_time'],
                    'end_time' => $data['end_time'],
                ]);
            });
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }

        return redirect()->route('reservations.index')
            ->with('success', 'Reservation rescheduled successfully.');
    }

    public function confirm(Request $request, Reservation $reservation)
    {
        $user = Auth::user();
        $barber = $user->barber;

        // Ensure only the assigned barber can confirm
        if (!$barber || $reservation->barber_id !== $barber->id) {
            abort(403);
        }

        if ($reservation->status !== 'pending') {
            return back()->withErrors(['error' => 'Only pending reservations can be confirmed.']);
        }

        $reservation->update(['status' => 'confirmed']);
        $reservation->user->notify(new \App\Notifications\ReservationConfirmed($reservation));

        return back()->with('success', 'Reservation confirmed successfully.');
    }
}
