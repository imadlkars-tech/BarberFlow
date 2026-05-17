<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Reservation;
use App\Services\BarberRankingService;
use App\Services\ReservationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Carbon\Carbon;

class BookingController extends Controller
{
    protected $reservationService;
    protected $rankingService;

    public function __construct(ReservationService $reservationService, BarberRankingService $rankingService)
    {
        $this->reservationService = $reservationService;
        $this->rankingService = $rankingService;
    }

    /**
     * Step 1: List Barbers
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $search = trim((string) $request->input('search', ''));
        $city = trim((string) $request->input('city', ''));
        $rating = $request->input('rating');
        $rating = is_numeric($rating) ? (float) $rating : null;
        $rating = ($rating !== null && $rating >= 1 && $rating <= 5) ? $rating : null;
        
        $query = Barber::with('user', 'barberShop.location', 'reviews:id,barber_id,rating')
            ->withCount('reviews');

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
            });
        }

        if ($city !== '') {
            $query->whereHas('barberShop.location', function ($q) use ($city) {
                $q->whereRaw('lower(trim(city)) = ?', [strtolower($city)]);
            });
        }

        if ($rating !== null) {
            $query->whereRaw('coalesce((
                select avg(reviews.rating)
                from reviews
                where reviews.barber_id = barbers.id
            ), 0) >= cast(? as real)', [$rating]);
        }

        $this->rankingService->applySmartRanking($query);

        $page = max((int) $request->input('page', 1), 1);
        $cacheVersion = Cache::rememberForever('barbers:list:version', fn () => now()->timestamp);
        $cacheKey = 'barbers:list:' . $cacheVersion . ':' . sha1(json_encode([
            'search' => $search,
            'city' => $city,
            'rating' => $rating,
            'page' => $page,
        ]));

        $barbers = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($query) {
            return $query->paginate(9)->withQueryString();
        });

        if ($barbers->isEmpty() && $barbers->total() > 0 && $barbers->currentPage() > 1) {
            return redirect()->to($request->fullUrlWithQuery(['page' => 1]));
        }

        $favoriteIds = collect();

        if ($user && $barbers->isNotEmpty()) {
            $favoriteIds = $user->favoriteBarbers()
                ->whereIn('barbers.id', $barbers->getCollection()->pluck('id'))
                ->pluck('barbers.id');
        }
        
        $barbers->getCollection()->transform(function ($barber) use ($favoriteIds) {
            $barber->is_favorited = $favoriteIds->contains($barber->id);
            $barber->reviews_avg_rating = round((float) ($barber->reviews_avg_rating ?? 0), 1);
            return $barber;
        });

        return Inertia::render('Booking/BarberList', [
            'barbers' => $barbers,
            'recommendations' => $this->rankingService->recommendations($city ?: null),
            'filters' => [
                'search' => $search,
                'city' => $city,
                'rating' => $rating,
            ],
        ]);
    }

    /**
     * Step 2: Select Time Slot
     */
    public function show(Barber $barber)
    {
        $barber->load('user', 'schedules', 'barberShop.location');
        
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
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $data['user_id'] = auth()->id();
        $data['status'] = 'pending';

        try {
            $reservation = $this->reservationService->createReservation($data);
            return redirect()->route('dashboard')->with('success', 'Appointment booked successfully!');
        } catch (\Illuminate\Database\QueryException $e) {
            // DB-level unique constraint or integrity violation during concurrent racing bookings
            return back()->withErrors(['error' => 'This time slot is no longer available.']);
        } catch (\Exception $e) {
            // Business logic errors (e.g., overlapping slots)
            return back()->withErrors(['error' => $e->getMessage()]);
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['error' => 'An unexpected error occurred. Please try again.']);
        }

    }

    protected function getAvailableDates(Barber $barber)
    {
        $dates = [];
        
        // Fetch all active reservations for the next 7 days to check slot availability
        $reservations = Reservation::where('barber_id', $barber->id)
            ->where('reservation_date', '>=', Carbon::today()->toDateString())
            ->where('reservation_date', '<=', Carbon::today()->addDays(7)->toDateString())
            ->whereIn('status', ['pending', 'confirmed'])
            ->get();

        for ($i = 0; $i < 7; $i++) {
            $date = Carbon::today()->addDays($i);
            $dayOfWeek = $date->dayOfWeek;
            
            $schedule = $barber->schedules->where('day_of_week', $dayOfWeek)->where('is_available', true)->first();
            
            if ($schedule) {
                $allSlots = $this->generateSlots($schedule->start_time, $schedule->end_time);
                $availableSlots = [];

                foreach ($allSlots as $slot) {
                    // 1. Filter out past slots for today
                    if ($date->isToday()) {
                        $slotTime = Carbon::parse($date->toDateString() . ' ' . $slot);
                        if ($slotTime->isPast()) {
                            continue;
                        }
                    }

                    // 2. Filter out slots overlapping with existing reservations
                    $slotStart = Carbon::parse($slot)->format('H:i:s');
                    $slotEnd = Carbon::parse($slot)->addMinutes(30)->format('H:i:s');

                    $isBooked = $reservations->where('reservation_date', $date->toDateString())
                        ->contains(function ($res) use ($slotStart, $slotEnd) {
                            $resStart = Carbon::parse($res->start_time)->format('H:i:s');
                            $resEnd = Carbon::parse($res->end_time)->format('H:i:s');
                            return ($resStart < $slotEnd) && ($resEnd > $slotStart);
                        });

                    if (!$isBooked) {
                        $availableSlots[] = $slot;
                    }
                }

                $dates[] = [
                    'date' => $date->toDateString(),
                    'label' => $date->format('D, M j'),
                    'slots' => $availableSlots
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
