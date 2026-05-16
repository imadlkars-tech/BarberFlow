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
        $barberId = $data['barber_id'];
        $date = $data['reservation_date'];
        $startTime = $data['start_time'];
        $endTime = $data['end_time'];

        $barber = Barber::findOrFail($barberId);
        $buffer = $barber->buffer_time_minutes ?? 0;

        $this->ensureAvailability($barberId, $date, $startTime, $endTime);

        return DB::transaction(function () use ($data, $barberId, $date, $startTime, $endTime, $buffer) {
            // 2. Prevent Double Booking with Atomic Check
            $checkStartTime = Carbon::parse($startTime)->subMinutes($buffer)->toTimeString();
            $checkEndTime = Carbon::parse($endTime)->addMinutes($buffer)->toTimeString();

            $conflict = Reservation::where('barber_id', $barberId)
                ->where('reservation_date', $date)
                ->whereIn('status', ['pending', 'confirmed'])
                ->where(function ($query) use ($checkStartTime, $checkEndTime) {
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

            // 3. Ensure total_price is set (safety check)
            if (!isset($data['total_price'])) {
                $data['total_price'] = 25.00; // Standard haircut price fallback
            }

            // 4. Create Reservation
            return Reservation::create($data);
        });
    }
}
