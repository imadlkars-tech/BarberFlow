<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Barber;
use App\Models\Reservation;
use App\Models\Schedule;
use Carbon\Carbon;

$barber = Barber::first();
if (!$barber) {
    echo "No barber found!\n";
    exit;
}

echo "Barber ID: {$barber->id}\n";
echo "Schedules count: " . $barber->schedules()->count() . "\n";
foreach ($barber->schedules as $s) {
    echo "  Day: {$s->day_of_week}, Available: " . ($s->is_available ? "YES" : "NO") . ", Time: {$s->start_time} - {$s->end_time}\n";
}

$reservations = Reservation::where('barber_id', $barber->id)->get();
echo "Total Reservations: " . $reservations->count() . "\n";
foreach ($reservations as $r) {
    echo "  ID: {$r->id}, Date: {$r->reservation_date->toDateString()}, Time: {$r->start_time} - {$r->end_time}, Status: {$r->status}\n";
}
