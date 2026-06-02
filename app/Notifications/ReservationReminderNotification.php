<?php

namespace App\Notifications;

use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ReservationReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Reservation $reservation,
        public readonly string $type
    ) {
        $this->locale($this->reservation->user->locale ?? config('app.locale'));
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $timeRemaining = $this->type === '24h' ? __('reminders.24_hours') : __('reminders.1_hour');
        
        $barberName = $this->reservation->barber->user->name;
        $date = $this->reservation->reservation_date->format('M j, Y');
        $time = $this->reservation->start_time->format('H:i');

        return (new MailMessage)
            ->subject(__('reminders.subject', ['time' => $timeRemaining]))
            ->greeting(__('reminders.greeting', ['name' => $notifiable->name]))
            ->line(__('reminders.body', [
                'time' => $timeRemaining,
                'barber' => $barberName,
                'date' => $date,
                'time' => $time,
            ]))
            ->action(__('reminders.view_booking'), url('/dashboard'))
            ->line(__('reminders.thanks'));
    }
}
