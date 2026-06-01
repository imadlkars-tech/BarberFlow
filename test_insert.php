<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Reservation;
use Illuminate\Support\Facades\DB;

DB::listen(function($query) {
    echo "SQL: " . $query->sql . "\n";
    echo "Bindings: " . json_encode($query->bindings) . "\n\n";
});

try {
    echo "Attempting to insert a reservation...\n";
    
    // We will do a dry run in a transaction and roll back
    DB::transaction(function() {
        Reservation::create([
            'user_id' => 1,
            'barber_id' => 1,
            'reservation_date' => '2026-05-25',
            'start_time' => '14:30',
            'end_time' => '15:00',
            'total_price' => 25.00,
            'status' => 'pending',
        ]);
        
        echo "Insert succeeded! Rolling back...\n";
        throw new \Exception("Rollback transaction");
    });
} catch (\Exception $e) {
    echo "Result: " . $e->getMessage() . "\n";
}
