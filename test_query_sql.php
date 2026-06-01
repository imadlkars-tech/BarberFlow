<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Services\ReservationService;
use Illuminate\Support\Facades\DB;

DB::listen(function($query) {
    echo "SQL: " . $query->sql . "\n";
    echo "Bindings: " . json_encode($query->bindings) . "\n\n";
});

$service = new ReservationService();
try {
    echo "Testing validateAvailability...\n";
    $service->validateAvailability(1, '2026-05-25', '14:30', '15:00');
    echo "Validation finished.\n";
} catch (\Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
