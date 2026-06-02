<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ReservationReminder;
use App\Models\SmsDelivery;
use App\Jobs\ProcessReservationReminder;
use App\Jobs\SendSmsJob;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class ReminderService
{
    public function dispatchDueReminders(): int
    {
        $count = 0;
        $now = Carbon::now();

        // Check for 24h reminders
        $target24h = $now->copy()->addHours(24);
        $count += $this->processRemindersForWindow($target24h, '24h');

        // Check for 1h reminders
        $target1h = $now->copy()->addHour();
        $count += $this->processRemindersForWindow($target1h, '1h');

        return $count;
    }

    private function processRemindersForWindow(Carbon $targetTime, string $type): int
    {
        $dispatchedCount = 0;
        $targetDate = $targetTime->toDateString();
        // Allow a small window (e.g. 5 minutes) since scheduler runs every minute or 5 minutes
        $targetTimeStart = $targetTime->copy()->subMinutes(5)->toTimeString();
        $targetTimeEnd = $targetTime->copy()->addMinutes(5)->toTimeString();

        $reservations = Reservation::with(['user', 'barber.user'])
            ->where('status', 'confirmed')
            ->where('reservation_date', $targetDate)
            ->whereBetween('start_time', [$targetTimeStart, $targetTimeEnd])
            ->get();

        foreach ($reservations as $reservation) {
            // Check user existence
            if (! $reservation->user) {
                continue;
            }

            // 1. Email Reminder
            if ($reservation->user->wantsEmailReminders()) {
                try {
                    $reminder = ReservationReminder::create([
                        'reservation_id' => $reservation->id,
                        'type' => $type,
                        'status' => 'pending',
                    ]);

                    ProcessReservationReminder::dispatch($reminder);
                    $dispatchedCount++;
                } catch (\Exception $e) {
                    // Ignore race conditions
                }
            }

            // 2. SMS Reminder
            if ($reservation->user->phone_number && $reservation->user->wantsSmsReminders()) {
                try {
                    $smsType = 'reminder_' . $type;
                    $delivery = SmsDelivery::firstOrCreate([
                        'reservation_id' => $reservation->id,
                        'type' => $smsType,
                    ], [
                        'user_id' => $reservation->user->id,
                        'phone_number' => $reservation->user->phone_number,
                        'status' => 'pending',
                    ]);

                    if ($delivery->wasRecentlyCreated || $delivery->status === 'failed') {
                        $date = Carbon::parse($reservation->reservation_date)->format('M d');
                        $time = Carbon::parse($reservation->start_time)->format('H:i');
                        $message = __('reminders.sms_' . $type, [
                            'date' => $date,
                            'time' => $time,
                            'barber' => $reservation->barber->user->name,
                        ], $reservation->user->locale ?? 'en');

                        SendSmsJob::dispatch($delivery, $message);
                        $dispatchedCount++;
                    }
                } catch (\Exception $e) {
                    Log::warning('Could not create/dispatch SMS reminder', [
                        'reservation_id' => $reservation->id,
                        'type' => $type,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        }

        return $dispatchedCount;
    }
}
