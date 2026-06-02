<?php

use App\Models\User;
use App\Models\Barber;
use App\Models\Reservation;
use App\Services\CustomerSegmentationService;

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = User::factory()->create(['role' => 'client']);
$barberUser = User::factory()->create(['role' => 'barber']);
$barber = Barber::create([
    'user_id' => $barberUser->id,
    'bio' => 'Test',
    'experience_years' => 5,
]);

$res = Reservation::create([
    'user_id' => $user->id,
    'barber_id' => $barber->id,
    'reservation_date' => now()->subDays(90)->toDateString(),
    'start_time' => '10:00:00',
    'end_time' => '10:30:00',
    'status' => 'completed',
    'total_price' => 25.00,
]);

$service = app(CustomerSegmentationService::class);
$rfm = $service->calculateRFM($user);
$segment = $service->classifySegment($rfm, $user);

echo "RFM calculated:\n";
print_r($rfm);
echo "Segment resolved: " . $segment . "\n";
