<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\ScheduleException;
use Carbon\Carbon;

class DummyBookingController {
    public function getAvailableDates(Barber $barber)
    {
        $dates = [];
        
        // Fetch all active reservations and schedule exceptions for the next 7 days.
        $reservations = Reservation::where('barber_id', $barber->id)
            ->where('reservation_date', '>=', Carbon::today()->toDateString())
            ->where('reservation_date', '<=', Carbon::today()->addDays(7)->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->get();

        $exceptions = ScheduleException::where('barber_id', $barber->id)
            ->where('exception_date', '>=', Carbon::today()->toDateString())
            ->where('exception_date', '<=', Carbon::today()->addDays(7)->toDateString())
            ->get()
            ->keyBy(fn ($exception) => Carbon::parse($exception->exception_date)->toDateString());

        for ($i = 0; $i < 7; $i++) {
            $date = Carbon::today()->addDays($i);
            $dayOfWeek = $date->dayOfWeek;
            
            $exception = $exceptions->get($date->toDateString());
            $schedule = $barber->schedules->where('day_of_week', $dayOfWeek)->where('is_available', true)->first();
            
            if ($exception && ! $exception->is_available) {
                $dates[] = [
                    'date' => $date->toDateString(),
                    'label' => $date->format('D, M j'),
                    'slots' => [],
                    'status' => 'blocked',
                    'reason' => $exception->reason ?: 'Unavailable',
                ];
                continue;
            }

            $startTime = $exception && $exception->is_available ? $exception->start_time : $schedule?->start_time;
            $endTime = $exception && $exception->is_available ? $exception->end_time : $schedule?->end_time;

            if ($startTime && $endTime) {
                $allSlots = $this->generateSlots($startTime, $endTime);
                $availableSlots = [];
                $timeSlots = [];

                foreach ($allSlots as $slot) {
                    $slotStart = Carbon::parse($slot)->format('H:i:s');
                    $slotEnd = Carbon::parse($slot)->addMinutes(30)->format('H:i:s');
                    $isPast = false;

                    // 1. Filter out past slots for today
                    if ($date->isToday()) {
                        $slotTime = Carbon::parse($date->toDateString() . ' ' . $slot);
                        if ($slotTime->isPast()) {
                            $isPast = true;
                        }
                    }

                    // 2. Filter out slots overlapping with existing reservations
                    $isBooked = $reservations
                        ->filter(fn ($res) => $res->reservation_date?->toDateString() === $date->toDateString())
                        ->contains(function ($res) use ($slotStart, $slotEnd) {
                            $resStart = Carbon::parse($res->start_time)->format('H:i:s');
                            $resEnd = Carbon::parse($res->end_time)->format('H:i:s');
                            return ($resStart < $slotEnd) && ($resEnd > $slotStart);
                        });

                    if (! $isBooked && ! $isPast) {
                        $availableSlots[] = $slot;
                    }

                    $timeSlots[] = [
                        'time' => $slot,
                        'available' => ! $isBooked && ! $isPast,
                        'status' => $isBooked ? 'booked' : ($isPast ? 'past' : 'available'),
                        'label' => $isBooked ? 'Booked' : ($isPast ? 'Past' : 'Available'),
                    ];
                }

                $dates[] = [
                    'date' => $date->toDateString(),
                    'label' => $date->format('D, M j'),
                    'slots' => $availableSlots,
                    'time_slots' => $timeSlots,
                    'status' => $exception ? 'custom-hours' : 'available',
                    'reason' => $exception?->reason,
                ];
            }
        }
        return $dates;
    }

    protected function generateSlots($start, $end)
    {
        $slots = [];
        $current = Carbon::parse($start);
        $last = Carbon::parse($end);
        
        while ($current < $last) {
            $slots[] = $current->format('H:i');
            $current->addMinutes(30); // 30 min slots
        }
        
        return $slots;
    }
}

$barber = Barber::first();
$controller = new DummyBookingController();
$res = $controller->getAvailableDates($barber);

foreach ($res as $d) {
    echo "Date: {$d['date']} (Status: {$d['status']})\n";
    echo "  Available slots count: " . count($d['slots']) . "\n";
    foreach ($d['time_slots'] as $ts) {
        if (!$ts['available']) {
            echo "    Slot: {$ts['time']} (Available: " . ($ts['available'] ? "YES" : "NO") . ", Status: {$ts['status']}, Label: {$ts['label']})\n";
        }
    }
}
