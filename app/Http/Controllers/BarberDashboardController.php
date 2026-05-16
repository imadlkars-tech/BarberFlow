<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use App\Models\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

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
        $barber = $user->barber;

        if (!$barber) {
            return redirect()->route('dashboard')->with('error', 'You do not have a barber profile.');
        }
        
        return Inertia::render('Barber/Dashboard', [
            'stats' => $this->analytics->getBarberStats($barber->id),
            'barber' => $barber->load('user'),
        ]);
    }

    public function schedule()
    {
        $barber = Auth::user()->barber;

        if (!$barber) {
            return redirect()->route('dashboard')->with('error', 'You do not have a barber profile.');
        }

        return Inertia::render('Barber/Schedule', [
            'barber' => $barber->load('user', 'schedules'),
        ]);
    }

    public function updateSchedule(Request $request)
    {
        $barber = Auth::user()->barber;

        if (!$barber) {
            return redirect()->route('dashboard')->with('error', 'You do not have a barber profile.');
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
        $barber = Auth::user()->barber;

        if (!$barber) {
            return redirect()->route('dashboard')->with('error', 'You do not have a barber profile.');
        }

        return Inertia::render('Barber/Reservations', [
            'reservations' => $barber->reservations()->with('user')->orderBy('reservation_date', 'desc')->get(),
        ]);
    }

    public function calendar()
    {
        $barber = Auth::user()->barber;

        if (!$barber) {
            return redirect()->route('dashboard')->with('error', 'You do not have a barber profile.');
        }

        return Inertia::render('Barber/Calendar', [
            'reservations' => $barber->reservations()->with('user')->get(),
            'schedules' => $barber->schedules,
        ]);
    }
}
