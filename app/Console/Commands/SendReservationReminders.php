<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Reservation;
use App\Notifications\ReservationReminder;
use Carbon\Carbon;

class SendReservationReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:send-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send reminders for reservations occurring tomorrow';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tomorrow = Carbon::tomorrow()->toDateString();
        
        $reservations = Reservation::where('reservation_date', $tomorrow)
            ->where('status', 'confirmed')
            ->with('user')
            ->get();

        $this->info("Found {$reservations->count()} reservations for tomorrow.");

        foreach ($reservations as $reservation) {
            $reservation->user->notify(new ReservationReminder($reservation));
            $this->info("Reminder sent to: {$reservation->user->email}");
        }

        return 0;
    }
}
