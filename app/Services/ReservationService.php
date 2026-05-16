<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Barber;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Exception;

class ReservationService
{
    public function ensureAvailability($barberId, $date, $startTime, $endTime)
    {
        // 1. Check for Schedule Exceptions (Holidays, Sick days)
        $exception = ScheduleException::where('barber_id', $barberId)
            ->where('exception_date', $date)
            ->first();

        if ($exception) {
            if (!$exception->is_available) {
                throw new Exception("The barber has an exception and is not available on this day: " . ($exception->reason ?? 'No reason provided'));
            }
            
            if ($startTime < $exception->start_time || $endTime > $exception->end_time) {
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
                throw new Exception("The barber is not available on this day.");
            }

            if ($startTime < $schedule->start_time || $endTime > $schedule->end_time) {
                throw new Exception("The requested time is outside the barber's working hours.");
            }
        }
    }

    /**
     * Create a new reservation after checking availability.
     */
    public function createReservation(array $data)
    {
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

            return Reservation::create($data);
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

        // 2. Check for Overlaps with Atomic Locking
        $checkStartTime = Carbon::parse($startTime)->subMinutes($buffer)->toTimeString();
        $checkEndTime = Carbon::parse($endTime)->addMinutes($buffer)->toTimeString();

        $query = Reservation::where('barber_id', $barberId)
            ->where('reservation_date', $date)
            ->whereIn('status', ['pending', 'confirmed']);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        $conflict = $query->where(function ($query) use ($checkStartTime, $checkEndTime) {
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
            ->lockForUpdate() // Prevents race conditions
            ->exists();

        if ($conflict) {
            throw new Exception("This time slot is already reserved or conflicts with another booking.");
        }
    }
}
