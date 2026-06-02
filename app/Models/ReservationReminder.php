<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationReminder extends Model
{
    protected $guarded = [];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }
}
