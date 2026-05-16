<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Reservation;

class ReservationReminder extends Notification implements ShouldQueue
{
    use Queueable;

    protected $reservation;

    /**
     * Create a new notification instance.
     */
    public function __construct(Reservation $reservation)
    {
        $this->reservation = $reservation;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Reminder: Your Appointment Tomorrow')
                    ->greeting('Hello ' . $notifiable->name . '!')
                    ->line('This is a reminder that you have an appointment tomorrow.')
                    ->line('Date: ' . $this->reservation->reservation_date)
                    ->line('Time: ' . $this->reservation->start_time)
                    ->line('Barber: ' . $this->reservation->barber->user->name)
                    ->action('View Appointment', url('/dashboard'))
                    ->line('We look forward to seeing you!');
    }
}
