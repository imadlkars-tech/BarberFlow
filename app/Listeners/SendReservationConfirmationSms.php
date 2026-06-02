<?php

namespace App\Listeners;

use App\Events\ReservationConfirmed;
use App\Jobs\SendSmsJob;
use App\Models\SmsDelivery;

class SendReservationConfirmationSms
{
    public function handle(ReservationConfirmed $event): void
    {
        $reservation = $event->reservation;
        $user = $reservation->user;

        if (!$user->phone_number || !$user->wantsSmsReminders()) {
            return;
        }

        // Avoid double sending
        $delivery = SmsDelivery::firstOrCreate([
            'reservation_id' => $reservation->id,
            'type' => 'confirmation',
        ], [
            'user_id' => $user->id,
            'phone_number' => $user->phone_number,
            'status' => 'pending',
        ]);

        if ($delivery->wasRecentlyCreated || $delivery->status === 'failed') {
            $date = \Carbon\Carbon::parse($reservation->reservation_date)->format('M d');
            $time = \Carbon\Carbon::parse($reservation->start_time)->format('H:i');
            $message = __('reminders.sms_confirmation', [
                'date' => $date,
                'time' => $time,
                'barber' => $reservation->barber->user->name,
            ], $user->locale ?? 'en');

            SendSmsJob::dispatch($delivery, $message);
        }
    }
}
