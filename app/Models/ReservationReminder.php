<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReservationReminder extends Model
{
    use \App\Traits\BelongsToOrganization;
    protected $guarded = [];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function reservation()
    {
        return $this->belongsTo(Reservation::class);
    }
}

