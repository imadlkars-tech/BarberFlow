<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReservationRequest;
use App\Models\Reservation;
use App\Notifications\ReservationConfirmed as ReservationConfirmedNotification;
use App\Services\ActivityLogService;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;

class ReservationController extends Controller
{
    public function __construct(private readonly BookingService $bookingService)
    {
    }

    public function store(StoreReservationRequest $request): RedirectResponse
    {
        abort_unless(Auth::id(), 401);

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
            ->with(['barber.user', 'barber.barberShop.location', 'hairstyle', 'payment', 'review', 'reviews'])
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
            'reservations' => $reservations->map(fn (Reservation $reservation) => $this->clientReservationPayload($reservation))->values(),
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
                $this->clientReservationPayload(
                    $reservation->load(['barber.user', 'barber.barberShop.location', 'hairstyle', 'payment', 'review', 'reviews'])
                ),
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
            $reservation->loadMissing('user');
            $reservation->user?->notify(new ReservationConfirmedNotification($reservation));

            return back()->with('success', 'Reservation confirmed successfully.');
        } catch (\RuntimeException|\DomainException $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function scanCheckIn(string $qrCode): Response
    {
        $user = Auth::user();
        abort_unless($user?->barber, 403);

        $reservation = Reservation::query()
            ->with(['user:id,name,email,avatar_url', 'barber.user:id,name,email', 'barber.barberShop.location', 'hairstyle', 'payment'])
            ->where('qr_code', $qrCode)
            ->firstOrFail();

        if ($user->barber->id !== $reservation->barber_id) {
            abort(403);
        }

        return Inertia::render('Barber/CheckIn', [
            'reservation' => $this->checkInPayload($reservation),
        ]);
    }

    public function qrCheckInGateway(Request $request, string $qrCode): RedirectResponse
    {
        $reservation = Reservation::query()
            ->where('qr_code', $qrCode)
            ->firstOrFail();

        $target = route('barber.check-in.scan', $reservation->qr_code, absolute: false);
        $user = $request->user();

        if (! $user) {
            $request->session()->put('url.intended', url($target));

            return redirect()->route('login');
        }

        if (! $user->barber || $user->barber->id !== $reservation->barber_id) {
            abort(403, 'This QR code can only be used by the assigned barber.');
        }

        return redirect()->to($target);
    }

    public function checkIn(Request $request, Reservation $reservation): RedirectResponse
    {
        $user = Auth::user();

        if (! $user?->barber || $user->barber->id !== $reservation->barber_id) {
            abort(403);
        }

        $data = $request->validate([
            'qr_code' => ['required', 'string', 'size:48'],
        ]);

        if (! hash_equals((string) $reservation->qr_code, $data['qr_code'])) {
            return back()->withErrors(['qr_code' => 'Invalid reservation QR code.']);
        }

        if ($reservation->status === 'cancelled') {
            return back()->withErrors(['qr_code' => 'Cancelled reservations cannot be checked in.']);
        }

        if ($reservation->checked_in_at) {
            return back()->with('success', 'This client is already checked in.');
        }

        $reservation->forceFill([
            'checked_in_at' => now(),
            'checked_in_by' => $user->id,
        ])->save();
        app(ActivityLogService::class)->record(
            'reservation.checked_in',
            $reservation,
            [],
            $reservation->only(['checked_in_at', 'checked_in_by']),
            $user->id
        );

        Log::info('reservation.check_in.confirmed', [
            'reservation_id' => $reservation->id,
            'barber_user_id' => $user->id,
            'client_user_id' => $reservation->user_id,
        ]);

        return back()->with('success', 'Client check-in confirmed.');
    }

    public function markNoShow(Reservation $reservation): RedirectResponse
    {
        $user = Auth::user();

        if (! $user?->barber || $user->barber->id !== $reservation->barber_id) {
            abort(403);
        }

        if ($reservation->checked_in_at) {
            return back()->withErrors(['qr_code' => 'Checked-in reservations cannot be marked as no-show.']);
        }

        if ($reservation->status === 'cancelled') {
            return back()->withErrors(['qr_code' => 'Cancelled reservations cannot be marked as no-show.']);
        }

        $startAt = \Illuminate\Support\Carbon::parse(
            $reservation->reservation_date->toDateString() . ' ' . $reservation->start_time->format('H:i:s')
        );

        if (now()->lessThan($startAt->copy()->addMinutes(30))) {
            return back()->withErrors(['qr_code' => 'No-show can be marked 30 minutes after the appointment start time.']);
        }

        if (! $reservation->no_show_marked_at) {
            $reservation->forceFill(['no_show_marked_at' => now()])->save();
            app(ActivityLogService::class)->record(
                'reservation.no_show',
                $reservation,
                [],
                $reservation->only(['no_show_marked_at']),
                $user->id
            );
        }

        return back()->with('success', 'Reservation marked as no-show.');
    }

    private function checkInPayload(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'reservation_date' => $reservation->reservation_date?->toDateString(),
            'start_time' => $reservation->start_time?->format('H:i'),
            'end_time' => $reservation->end_time?->format('H:i'),
            'status' => $reservation->status,
            'checked_in_at' => $reservation->checked_in_at?->toISOString(),
            'no_show_marked_at' => $reservation->no_show_marked_at?->toISOString(),
            'qr_code' => $reservation->qr_code,
            'user' => $reservation->user,
            'barber' => $reservation->barber,
            'barber_shop' => $reservation->barber?->barberShop,
            'hairstyle' => $reservation->hairstyle,
            'payment' => $reservation->payment,
            'total_price' => $reservation->total_price,
        ];
    }

    private function clientReservationPayload(Reservation $reservation): array
    {
        return [
            'id' => $reservation->id,
            'reservation_date' => $reservation->reservation_date?->toDateString(),
            'start_time' => $reservation->start_time?->format('H:i'),
            'end_time' => $reservation->end_time?->format('H:i'),
            'status' => $reservation->status,
            'total_price' => $reservation->total_price,
            'qr_code' => $reservation->qr_code,
            'check_in_url' => $reservation->qr_code
                ? $this->checkInUrl($reservation->qr_code)
                : null,
            'qr_image_url' => $reservation->qr_code
                ? $this->qrImageUrl($this->checkInUrl($reservation->qr_code))
                : null,
            'checked_in_at' => $reservation->checked_in_at?->toISOString(),
            'no_show_marked_at' => $reservation->no_show_marked_at?->toISOString(),
            'barber' => $reservation->barber,
            'hairstyle' => $reservation->hairstyle,
            'payment' => $reservation->payment,
            'review' => $reservation->review,
            'reviews' => $reservation->reviews,
        ];
    }

    private function checkInUrl(string $qrCode): string
    {
        return URL::temporarySignedRoute(
            'reservations.qr-check-in',
            now()->addHours(12),
            ['qrCode' => $qrCode]
        );
    }

    private function qrImageUrl(string $checkInUrl): string
    {
        $apiUrl = rtrim((string) config('services.check_in.qr_api_url'), '/') . '/';

        return $apiUrl . '?' . http_build_query([
            'size' => '260x260',
            'format' => 'png',
            'margin' => 16,
            'data' => $checkInUrl,
        ]);
    }
}
