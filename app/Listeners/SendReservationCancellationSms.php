<?php

namespace App\Listeners;

use App\Events\ReservationCancelled;
use App\Jobs\SendSmsJob;
use App\Models\SmsDelivery;

class SendReservationCancellationSms
{
    public function handle(ReservationCancelled $event): void
    {
        $reservation = $event->reservation;
        $user = $reservation->user;

        if (!$user->phone_number || !$user->wantsSmsReminders()) {
            return;
        }

        $delivery = SmsDelivery::firstOrCreate([
            'reservation_id' => $reservation->id,
            'type' => 'cancellation',
        ], [
            'user_id' => $user->id,
            'phone_number' => $user->phone_number,
            'status' => 'pending',
        ]);

        if ($delivery->wasRecentlyCreated || $delivery->status === 'failed') {
            $date = \Carbon\Carbon::parse($reservation->reservation_date)->format('M d');
            $message = __('reminders.sms_cancellation', [
                'date' => $date,
                'barber' => $reservation->barber->user->name,
            ], $user->locale ?? 'en');

            SendSmsJob::dispatch($delivery, $message);
        }
    }
}
