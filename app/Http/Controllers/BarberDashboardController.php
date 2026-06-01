<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class BarberDashboardController extends Controller
{
    protected $analytics;

    public function __construct(AnalyticsService $analytics)
    {
        $this->analytics = $analytics;
    }

    public function index()
    {
        $user = Auth::user();
        $barber = $user?->barber;

        if (!$barber) {
            $this->abortMissingBarberProfile();
        }
        
        return Inertia::render('Barber/Dashboard', [
            'stats' => $this->analytics->getBarberStats($barber->id),
            'barber' => $barber->load('user'),
        ]);
    }

    public function schedule()
    {
        $barber = Auth::user()?->barber;

        if (!$barber) {
            $this->abortMissingBarberProfile();
        }

        return Inertia::render('Barber/Schedule', [
            'barber' => $barber->load('user', 'schedules'),
        ]);
    }

    public function updateSchedule(Request $request)
    {
        $barber = Auth::user()?->barber;

        if (!$barber) {
            $this->abortMissingBarberProfile();
        }

        $validated = $request->validate([
            'schedules' => 'required|array|size:7',
            'schedules.*.day_of_week' => 'required|integer|min:0|max:6',
            'schedules.*.is_available' => 'boolean',
            'schedules.*.start_time' => 'required|date_format:H:i',
            'schedules.*.end_time' => 'required|date_format:H:i',
        ]);

        // Custom validation for end_time > start_time only when available
        foreach ($validated['schedules'] as $index => $scheduleData) {
            if ($scheduleData['is_available'] ?? true) {
                $validator = Validator::make($scheduleData, [
                    'end_time' => 'after:start_time',
                ], [
                    'end_time.after' => "End time must be after start time for day {$scheduleData['day_of_week']}.",
                ]);

                if ($validator->fails()) {
                    throw ValidationException::withMessages([
                        "schedules.{$index}.end_time" => $validator->errors()->first('end_time'),
                    ]);
                }
            }
        }

        DB::transaction(function () use ($validated, $barber) {
            foreach ($validated['schedules'] as $scheduleData) {
                
                $isAvailable = $scheduleData['is_available'] ?? true;
                
                if ($isAvailable) {
                    $startTime = $scheduleData['start_time'];
                    $endTime = $scheduleData['end_time'];
                } else {
                    $startTime = '00:00';
                    $endTime = '00:00';
                }

                Schedule::updateOrCreate(
                    [
                        'barber_id' => $barber->id,
                        'day_of_week' => $scheduleData['day_of_week'],
                    ],
                    [
                        'start_time' => $startTime,
                        'end_time' => $endTime,
                        'is_available' => $isAvailable,
                    ]
                );
            }
        });

        return back()->with('success', 'Weekly schedule updated successfully.');
    }

    public function reservations()
    {
        $barber = Auth::user()?->barber;

        if (!$barber) {
            $this->abortMissingBarberProfile();
        }

        return Inertia::render('Barber/Reservations', [
            'reservations' => $barber->reservations()
                ->with('user')
                ->orderBy('reservation_date', 'desc')
                ->orderBy('start_time')
                ->get()
                ->map(fn ($reservation) => $this->reservationPayload($reservation)),
        ]);
    }

    public function calendar()
    {
        $barber = Auth::user()?->barber;

        if (!$barber) {
            $this->abortMissingBarberProfile();
        }

        return Inertia::render('Barber/Calendar', [
            'reservations' => $barber->reservations()
                ->with('user')
                ->get()
                ->map(fn ($reservation) => $this->reservationPayload($reservation)),
            'schedules' => $barber->schedules,
            'exceptions' => $barber->scheduleExceptions()
                ->where('exception_date', '>=', now()->subMonth()->toDateString())
                ->where('exception_date', '<=', now()->addMonths(3)->toDateString())
                ->get(),
        ]);
    }

    private function abortMissingBarberProfile(): never
    {
        $user = Auth::user();

        if (! $user) {
            abort(401);
        }

        Log::warning('barber.profile.missing', [
            'user_id' => $user?->id,
            'role' => $user?->role,
            'current_route' => request()->route()?->getName(),
            'path' => request()->path(),
            'decision' => 'abort_403',
        ]);

        abort(403, 'Your barber profile is not configured.');
    }

    private function reservationPayload($reservation): array
    {
        $startAt = Carbon::parse($reservation->reservation_date->toDateString() . ' ' . $reservation->start_time->format('H:i:s'));
        $lateAfter = $startAt->copy()->addMinutes(10);
        $noShowAfter = $startAt->copy()->addMinutes(30);
        $isLate = ! $reservation->checked_in_at
            && $reservation->status !== 'cancelled'
            && ! $reservation->no_show_marked_at
            && now()->greaterThan($lateAfter);
        $canMarkNoShow = ! $reservation->checked_in_at
            && $reservation->status !== 'cancelled'
            && ! $reservation->no_show_marked_at
            && now()->greaterThanOrEqualTo($noShowAfter);

        return [
            'id' => $reservation->id,
            'reservation_date' => $reservation->reservation_date->toDateString(),
            'start_time' => $reservation->start_time->format('H:i'),
            'end_time' => $reservation->end_time->format('H:i'),
            'status' => $reservation->status,
            'total_price' => $reservation->total_price,
            'checked_in_at' => $reservation->checked_in_at?->toISOString(),
            'no_show_marked_at' => $reservation->no_show_marked_at?->toISOString(),
            'is_late' => $isLate,
            'can_mark_no_show' => $canMarkNoShow,
            'late_since' => $lateAfter->format('H:i'),
            'no_show_after' => $noShowAfter->format('H:i'),
            'qr_code' => $reservation->qr_code,
            'user' => $reservation->user,
        ];
    }
}
