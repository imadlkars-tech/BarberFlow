<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Loyalty Points Earn Rate
    |--------------------------------------------------------------------------
    | Points awarded per MAD spent. Default: 0.10 = 10 points per 100 MAD.
    */
    'earn_rate' => (float) env('LOYALTY_EARN_RATE', 0.10),

    /*
    |--------------------------------------------------------------------------
    | Points Expiry Days
    |--------------------------------------------------------------------------
    | Number of days before earned points expire. Default: 365 days.
    */
    'expiry_days' => (int) env('LOYALTY_EXPIRY_DAYS', 365),

    /*
    |--------------------------------------------------------------------------
    | Point Monetary Value
    |--------------------------------------------------------------------------
    | MAD value of one point for redemption. Default: 0.10 MAD per point.
    */
    'point_value' => (float) env('LOYALTY_POINT_VALUE', 0.10),

    /*
    |--------------------------------------------------------------------------
    | Minimum Points to Redeem
    |--------------------------------------------------------------------------
    */
    'min_redeem' => (int) env('LOYALTY_MIN_REDEEM', 50),

    /*
    |--------------------------------------------------------------------------
    | Maximum Redemption Percentage
    |--------------------------------------------------------------------------
    | Maximum % of reservation price that can be paid with points. Default: 50%.
    */
    'max_redeem_percent' => (float) env('LOYALTY_MAX_REDEEM_PERCENT', 0.50),

    /*
    |--------------------------------------------------------------------------
    | Expiry Warning Days
    |--------------------------------------------------------------------------
    | Notify client N days before points expire. Default: 30 days.
    */
    'expiry_warning_days' => (int) env('LOYALTY_EXPIRY_WARNING_DAYS', 30),

    /*
    |--------------------------------------------------------------------------
    | Tier Thresholds (lifetime points earned)
    |--------------------------------------------------------------------------
    */
    'tiers' => [
        'bronze'   => 0,
        'silver'   => 500,
        'gold'     => 1500,
        'platinum' => 5000,
    ],
];
