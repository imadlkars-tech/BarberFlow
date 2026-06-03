<?php

namespace App\Http\Controllers;

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\ScheduleException;
use App\Events\ReservationCreated;
use App\Services\BarberRankingService;
use App\Services\NotificationService;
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
        $latitude = $request->input('latitude');
        $longitude = $request->input('longitude');
        $rating = $request->input('rating');
        $rating = is_numeric($rating) ? (float) $rating : null;
        $rating = ($rating !== null && $rating >= 1 && $rating <= 5) ? $rating : null;
        $hasLocation = is_numeric($latitude) && is_numeric($longitude)
            && abs((float) $latitude) <= 90
            && abs((float) $longitude) <= 180;
        
        $query = Barber::with('user', 'barberShop.location', 'reviews:id,barber_id,rating')
            ->withAvg('reviews', 'rating')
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

        if ($hasLocation) {
            $lat = (float) $latitude;
            $lng = (float) $longitude;

            $query
                ->select('barbers.*')
                ->leftJoin('barber_shops', 'barber_shops.barber_id', '=', 'barbers.id')
                ->leftJoin('locations', 'locations.id', '=', 'barber_shops.location_id')
                ->selectRaw(
                    '(
                        ((locations.latitude - ?) * (locations.latitude - ?)) +
                        ((locations.longitude - ?) * (locations.longitude - ?))
                    ) as distance_score',
                    [$lat, $lat, $lng, $lng]
                )
                ->orderByRaw('distance_score is null')
                ->orderBy('distance_score');
        } else {
            $this->rankingService->applySmartRanking($query);
        }

        $page = max((int) $request->input('page', 1), 1);
        $cacheVersion = Cache::rememberForever('barbers:list:version', fn () => now()->timestamp);
        $cacheKey = 'barbers:list:' . $cacheVersion . ':' . sha1(json_encode([
            'organization_id' => app()->has('org_id') ? (int) app('org_id') : null,
            'search' => $search,
            'city' => $city,
            'rating' => $rating,
            'latitude' => $hasLocation ? round((float) $latitude, 6) : null,
            'longitude' => $hasLocation ? round((float) $longitude, 6) : null,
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
            $barber->distance_km = isset($barber->distance_score) ? round(sqrt((float) $barber->distance_score) * 111.32, 1) : null;
            $barber->public_profile_url = $barber->publicProfilePath();
            return $barber;
        });

        return Inertia::render('Booking/BarberList', [
            'barbers' => $barbers,
            'recommendations' => $this->rankingService->recommendations($city ?: null),
            'filters' => [
                'search' => $search,
                'city' => $city,
                'rating' => $rating,
                'latitude' => $hasLocation ? (float) $latitude : null,
                'longitude' => $hasLocation ? (float) $longitude : null,
            ],
        ]);
    }

    /**
     * Step 2: Select Time Slot
     */
    public function show(Barber $barber)
    {
        $barber->load('user', 'schedules', 'scheduleExceptions', 'barberShop.location');
        
        return Inertia::render('Booking/SelectSlot', [
            'barber' => $barber,
            // Simple slots generation for the next 7 days
            'availableDates' => $this->getAvailableDates($barber),
        ]);
    }

    public function publicProfile(Request $request, string $barberSlug)
    {
        $barber = Barber::query()
            ->with([
                'user:id,name,email,avatar_url',
                'barberShop.location',
                'schedules',
                'reviews' => fn ($query) => $query
                    ->with(['user:id,name,avatar_url', 'reservation:id'])
                    ->latest(),
            ])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('slug', $barberSlug)
            ->when(ctype_digit($barberSlug), fn ($query) => $query->orWhere('id', (int) $barberSlug))
            ->firstOrFail();

        $reviews = $barber->reviews
            ->map(fn ($review) => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'photo_url' => $review->photo_url,
                'barber_reply' => $review->barber_reply,
                'replied_at' => $review->replied_at?->toISOString(),
                'created_at' => $review->created_at?->toISOString(),
                'verified' => (bool) $review->reservation_id,
                'user' => $review->user,
            ])
            ->values();

        return Inertia::render('Booking/PublicBarberProfile', [
            'barber' => $barber,
            'reviews' => $reviews,
            'availableDates' => $this->getAvailableDates($barber),
        ]);
    }

    /**
     * Step 3: Confirm Booking
     */
    public function store(Request $request)
    {
        abort_unless($request->user(), 401);

        $data = $request->validate([
            'barber_id' => 'required|exists:barbers,id',
            'reservation_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
        ]);

        $data['user_id'] = $request->user()->id;
        $data['status'] = 'pending';

        try {
            $reservation = $this->reservationService->createReservation($data);
            event(new ReservationCreated($reservation));

            $reservation->loadMissing('barber', 'user');

            if ($reservation->barber?->user_id) {
                app(NotificationService::class)->createForUser(
                    $reservation->barber->user_id,
                    'New reservation',
                    sprintf(
                        '%s booked reservation #%d for %s at %s.',
                        $reservation->user?->name ?: 'A client',
                        $reservation->id,
                        $reservation->reservation_date?->toDateString() ?: $data['reservation_date'],
                        substr((string) $data['start_time'], 0, 5)
                    ),
                    NotificationService::EVENT_RESERVATION_CREATED,
                    ['reservation_id' => $reservation->id],
                    true
                );
            }

            return redirect()
                ->route('payment.checkout', $reservation)
                ->with('success', 'Appointment booked successfully!');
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
