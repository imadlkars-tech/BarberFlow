<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ScheduleException extends Model
{
    use \App\Traits\BelongsToOrganization;
    use HasFactory;
    
    protected $guarded = [];

    public function barber()
    {
        return $this->belongsTo(Barber::class);
    }
}

