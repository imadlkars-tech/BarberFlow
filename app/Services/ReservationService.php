<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Barber;
use App\Jobs\EnsureReservationQrCode;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Exception;

use Illuminate\Support\Facades\Log;

class ReservationService
{
    public function ensureAvailability($barberId, $date, $startTime, $endTime)
    {
        $requestedStart = Carbon::parse($startTime)->toTimeString();
        $requestedEnd = Carbon::parse($endTime)->toTimeString();

        // 1. Check for Schedule Exceptions (Holidays, Sick days)
        $exception = ScheduleException::where('barber_id', $barberId)
            ->where('exception_date', $date)
            ->first();

        if ($exception) {
            if (!$exception->is_available) {
                Log::warning("Booking failed: Barber #{$barberId} is unavailable due to schedule exception on {$date}");
                throw new Exception("The barber has an exception and is not available on this day: " . ($exception->reason ?? 'No reason provided'));
            }
            
            $exceptionStart = Carbon::parse($exception->start_time)->toTimeString();
            $exceptionEnd = Carbon::parse($exception->end_time)->toTimeString();

            if ($requestedStart < $exceptionStart || $requestedEnd > $exceptionEnd) {
                Log::warning("Booking failed: Out of exception hours for Barber #{$barberId} on {$date} ({$startTime} - {$endTime})");
                throw new Exception("The requested time is outside the barber's exception working hours.");
            }
        } else {
            // Check regular schedule
            $dayOfWeek = date('w', strtotime($date));
            $schedule = Schedule::where('barber_id', $barberId)
                ->where('day_of_week', $dayOfWeek)
                ->where('is_available', true)
                ->first();

            if (!$schedule) {
                Log::warning("Booking failed: Barber #{$barberId} is not scheduled on dayOfWeek {$dayOfWeek}");
                throw new Exception("The barber is not available on this day.");
            }

            $scheduleStart = Carbon::parse($schedule->start_time)->toTimeString();
            $scheduleEnd = Carbon::parse($schedule->end_time)->toTimeString();

            if ($requestedStart < $scheduleStart || $requestedEnd > $scheduleEnd) {
                Log::warning("Booking failed: Time {$startTime}-{$endTime} outside working hours for Barber #{$barberId}");
                throw new Exception("The requested time is outside the barber's working hours.");
            }
        }
    }

    /**
     * Create a new reservation after checking availability.
     */
    public function createReservation(array $data)
    {
        Log::info("Attempting to create reservation for User #{$data['user_id']} with Barber #{$data['barber_id']} on {$data['reservation_date']}");
        return DB::transaction(function () use ($data) {
            $this->validateAvailability(
                $data['barber_id'],
                $data['reservation_date'],
                $data['start_time'],
                $data['end_time']
            );

            // Ensure total_price is set (safety check)
            if (!isset($data['total_price'])) {
                $data['total_price'] = 25.00; // Standard haircut price fallback
            }

            $reservation = Reservation::create($data);

            Log::info("Successfully created Reservation #{$reservation->id} for User #{$reservation->user_id}");
            app(ActivityLogService::class)->record(
                'reservation.created',
                $reservation,
                [],
                $reservation->only(['user_id', 'barber_id', 'reservation_date', 'start_time', 'end_time', 'status', 'total_price']),
                $reservation->user_id
            );
            EnsureReservationQrCode::dispatch($reservation->id)->afterCommit();

            // Invalidate analytics cache
            app(\App\Services\AnalyticsService::class)->clearAllCacheForReservation(
                $data['barber_id'],
                $reservation->organization_id
            );

            return $reservation;
        });
    }

    /**
     * Validate availability including regular schedule, exceptions, and overlaps with buffer time.
     */
    public function validateAvailability($barberId, $date, $startTime, $endTime, $excludeId = null)
    {
        // 1. Check Working Hours
        $this->ensureAvailability($barberId, $date, $startTime, $endTime);

        $barber = Barber::findOrFail($barberId);
        $buffer = $barber->buffer_time_minutes ?? 0;

        // 2. Check for Overlaps with Atomic Locking (locks only the exact barber, date, and overlapping slots)
        $checkStartTime = Carbon::parse($startTime)->subMinutes($buffer)->toTimeString();
        $checkEndTime = Carbon::parse($endTime)->addMinutes($buffer)->toTimeString();

        $query = Reservation::where('barber_id', $barberId)
            ->where('reservation_date', $date)
            ->whereIn('status', ['pending', 'confirmed']);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        // Generate a deterministic integer lock key for the barber
        $lockKey = crc32('barber_reservation_' . $barberId);

        // Try to acquire an advisory lock for PostgreSQL
        $isPostgres = DB::connection()->getDriverName() === 'pgsql';
        if ($isPostgres) {
            $lockAcquired = DB::selectOne("SELECT pg_try_advisory_xact_lock(?) AS acquired", [$lockKey])->acquired ?? false;
            if (!$lockAcquired) {
                Log::warning("Advisory lock failed: Barber #{$barberId} is currently being booked by another transaction.");
                throw new Exception("The system is currently processing another booking for this barber. Please try again.");
            }
        }

        $conflicting = $query->where(function ($query) use ($checkStartTime, $checkEndTime) {
                $query->where(function ($q) use ($checkStartTime, $checkEndTime) {
                    $q->where('start_time', '>', $checkStartTime)
                      ->where('start_time', '<', $checkEndTime);
                })
                ->orWhere(function ($q) use ($checkStartTime, $checkEndTime) {
                    $q->where('end_time', '>', $checkStartTime)
                      ->where('end_time', '<', $checkEndTime);
                })
                ->orWhere(function ($q) use ($checkStartTime, $checkEndTime) {
                    $q->where('start_time', '<=', $checkStartTime)
                      ->where('end_time', '>=', $checkEndTime);
                });
            })
            ->lockForUpdate() // Prevents race conditions securely for the exact barber, date, and slot
            ->get();

        if ($conflicting->isNotEmpty()) {
            Log::warning("Booking conflict detected: Barber #{$barberId} on {$date} between {$startTime} and {$endTime}");
            throw new Exception("This time slot is already reserved or conflicts with another booking.");
        }
    }
}
