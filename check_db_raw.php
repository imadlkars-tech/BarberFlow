<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$res = DB::table('reservations')->first();
if (!$res) {
    echo "No reservations found in raw query!\n";
} else {
    echo "Raw DB Reservation row:\n";
    print_r($res);
}
