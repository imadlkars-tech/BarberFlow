<?php

$models = [
    'Barber', 'BarberShop', 'Hairstyle', 'Service', 'Reservation', 
    'Payment', 'Review', 'Schedule', 'ScheduleException', 'Conversation', 
    'Message', 'Notification', 'LoyaltyPoint', 'LoyaltyTransaction', 
    'LoyaltyRedemption', 'Subscription', 'Invoice', 'SmsDelivery', 
    'ReservationReminder', 'AiRecommendation', 'CustomerSegment', 
    'PredictionSnapshot'
];

foreach ($models as $m) {
    $p = __DIR__ . '/app/Models/' . $m . '.php';
    if (file_exists($p)) {
        $c = file_get_contents($p);
        if (strpos($c, 'use \App\Traits\BelongsToOrganization;') === false) {
            $c = preg_replace('/(class\s+'.$m.'\s+extends\s+Model(?:[^{]*){)/s', "$1\n    use \App\Traits\BelongsToOrganization;", $c);
            file_put_contents($p, $c);
            echo "Updated $m\n";
        }
    }
}
