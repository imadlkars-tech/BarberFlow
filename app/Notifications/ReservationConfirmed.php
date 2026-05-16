<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Reservation;

class ReservationConfirmed extends Notification implements ShouldQueue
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
        // We use our custom notification storage logic instead of the default Laravel database channel
        $this->saveToCustomDatabase($notifiable);

        return ['mail'];
    }

    /**
     * Save notification to our custom 'notifications' table.
     */
    protected function saveToCustomDatabase($notifiable)
    {
        \App\Models\Notification::create([
            'user_id' => $notifiable->id,
            'title' => 'Appointment Confirmed',
            'message' => 'Your reservation for ' . $this->reservation->reservation_date . ' at ' . $this->reservation->start_time . ' has been confirmed.',
            'is_read' => false,
        ]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
                    ->subject('Appointment Confirmed - BarberFlow')
                    ->greeting('Hello ' . $notifiable->name . '!')
                    ->line('Your reservation has been successfully confirmed.')
                    ->line('Date: ' . $this->reservation->reservation_date)
                    ->line('Time: ' . $this->reservation->start_time)
                    ->action('View Dashboard', url('/dashboard'))
                    ->line('Thank you for using BarberFlow!');
    }
}
