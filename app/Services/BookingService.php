<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BookingService
{
    public function __construct(private readonly ReservationService $reservationService)
    {
    }

    /**
     * Book a new reservation safely by delegating to ReservationService.
     */
    public function book(array $data): Reservation
    {
        return $this->reservationService->createReservation($data);
    }

    /**
     * Cancel an existing reservation.
     */
    public function cancel(Reservation $reservation): void
    {
        if ($reservation->status === 'cancelled') {
            throw new \RuntimeException('This reservation is already cancelled.');
        }

        DB::transaction(function () use ($reservation) {
            $oldValues = $reservation->only(['status']);
            $reservation->update(['status' => 'cancelled']);
            app(ActivityLogService::class)->record(
                'reservation.cancelled',
                $reservation,
                $oldValues,
                $reservation->only(['status']),
                auth()->id() ?: $reservation->user_id
            );
            
            // Mark associated pending payments as failed.
            Payment::query()
                ->where('reservation_id', $reservation->id)
                ->where('status', 'pending')
                ->update(['status' => 'failed']);

            Log::info("Reservation #{$reservation->id} has been cancelled.");

            // Clear cache for analytics
            app(AnalyticsService::class)->clearAllCacheForReservation($reservation->barber_id, $reservation->organization_id);
        });
    }

    /**
     * Reschedule an existing reservation.
     *
     * Acquires exclusive lock and verifies availability before updating date/time.
     */
    public function reschedule(Reservation $reservation, array $data): void
    {
        if ($reservation->status === 'cancelled') {
            throw new \RuntimeException('Cannot reschedule a cancelled reservation.');
        }

        $barberId = $reservation->barber_id;
        $date = $data['reservation_date'];
        $startTime = $data['start_time'];
        $endTime = $data['end_time'];

        DB::transaction(function () use ($reservation, $barberId, $date, $startTime, $endTime) {
            $oldValues = $reservation->only(['reservation_date', 'start_time', 'end_time']);

            // Validate availability, excluding current reservation from collision checks
            $this->reservationService->validateAvailability(
                $barberId,
                $date,
                $startTime,
                $endTime,
                $reservation->id
            );

            // Perform update
            $reservation->update([
                'reservation_date' => $date,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ]);
            app(ActivityLogService::class)->record(
                'reservation.rescheduled',
                $reservation,
                $oldValues,
                $reservation->only(['reservation_date', 'start_time', 'end_time']),
                auth()->id() ?: $reservation->user_id
            );

            Log::info("Reservation #{$reservation->id} rescheduled to {$date} ({$startTime} - {$endTime}).");

            // Clear cache for analytics
            app(AnalyticsService::class)->clearAllCacheForReservation($barberId, $reservation->organization_id);
        });
    }

    /**
     * Confirm a reservation (Barber approval).
     */
    public function confirm(Reservation $reservation): void
    {
        if ($reservation->status === 'cancelled') {
            throw new \RuntimeException('Cannot confirm a cancelled reservation.');
        }

        DB::transaction(function () use ($reservation) {
            $oldValues = $reservation->only(['status']);
            $reservation->update(['status' => 'confirmed']);
            app(ActivityLogService::class)->record(
                'reservation.confirmed',
                $reservation,
                $oldValues,
                $reservation->only(['status']),
                auth()->id() ?: $reservation->barber?->user_id
            );

            Log::info("Reservation #{$reservation->id} has been confirmed by barber.");

            // Clear cache for analytics
            app(AnalyticsService::class)->clearAllCacheForReservation($reservation->barber_id, $reservation->organization_id);
        });
    }
}
