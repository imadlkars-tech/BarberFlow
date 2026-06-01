<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Reservation;
use Carbon\Carbon;

// Retrieve first reservation or create a mock one if empty
$res = Reservation::first();
if (!$res) {
    echo "No reservations found in database!\n";
} else {
    echo "Reservation ID: " . $res->id . "\n";
    echo "reservation_date type: " . get_class($res->reservation_date) . " value: " . $res->reservation_date->toDateString() . "\n";
    echo "start_time type: " . (is_object($res->start_time) ? get_class($res->start_time) : gettype($res->start_time)) . " value: " . $res->start_time . "\n";
    echo "end_time type: " . (is_object($res->end_time) ? get_class($res->end_time) : gettype($res->end_time)) . " value: " . $res->end_time . "\n";
    
    // Simulate BookingController logic
    $slotStart = '09:30:00';
    $slotEnd = '10:00:00';
    $resStart = Carbon::parse($res->start_time)->format('H:i:s');
    $resEnd = Carbon::parse($res->end_time)->format('H:i:s');
    echo "resStart: $resStart, resEnd: $resEnd\n";
    echo "slotStart: $slotStart, slotEnd: $slotEnd\n";
    $overlap = ($resStart < $slotEnd) && ($resEnd > $slotStart);
    echo "Overlap? " . ($overlap ? "YES" : "NO") . "\n";
}
