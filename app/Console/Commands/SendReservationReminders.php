<?php

namespace App\Console\Commands;

use App\Services\ReminderService;
use Illuminate\Console\Command;

class SendReservationReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reservations:remind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send email reminders for upcoming confirmed reservations (24h and 1h prior)';

    /**
     * Execute the console command.
     */
    public function handle(ReminderService $reminderService)
    {
        $this->info('Checking for upcoming reservations...');
        
        $count = $reminderService->dispatchDueReminders();
        
        $this->info("Dispatched {$count} reminder(s).");
        
        return 0;
    }
}
