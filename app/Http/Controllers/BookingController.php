<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Reservation;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Carbon\Carbon;

class BookingController extends Controller
{
    protected $reservationService;

    public function __construct(ReservationService $reservationService)
    {
        $this->reservationService = $reservationService;
    }

    /**
     * Step 1: List Barbers
     */
    public function index()
    {
        $user = auth()->user();
        $barbers = Barber::with('user')->get()->map(function ($barber) use ($user) {
            $barber->is_favorited = $user ? $user->favoriteBarbers()->where('barber_id', $barber->id)->exists() : false;
            return $barber;
        });

        return Inertia::render('Booking/BarberList', [
            'barbers' => $barbers,
        ]);
    }

    /**
     * Step 2: Select Time Slot
     */
    public function show(Barber $barber)
    {
        $barber->load('user', 'schedules');
        
        return Inertia::render('Booking/SelectSlot', [
            'barber' => $barber,
            // Simple slots generation for the next 7 days
            'availableDates' => $this->getAvailableDates($barber),
        ]);
    }

    /**
     * Step 3: Confirm Booking
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'barber_id' => 'required|exists:barbers,id',
            'reservation_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required',
        ]);

        $data['user_id'] = auth()->id();
        $data['status'] = 'pending';

        try {
            $reservation = $this->reservationService->createReservation($data);
            return redirect()->route('dashboard')->with('success', 'Appointment booked successfully!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    protected function getAvailableDates(Barber $barber)
    {
        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $date = Carbon::today()->addDays($i);
            $dayOfWeek = $date->dayOfWeek;
            
            $schedule = $barber->schedules->where('day_of_week', $dayOfWeek)->where('is_available', true)->first();
            
            if ($schedule) {
                $dates[] = [
                    'date' => $date->toDateString(),
                    'label' => $date->format('D, M j'),
                    'slots' => $this->generateSlots($schedule->start_time, $schedule->end_time)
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
