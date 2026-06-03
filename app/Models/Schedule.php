<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use \App\Traits\BelongsToOrganization;
    use HasFactory;

    protected $guarded = [];

    protected $appends = ['display_start_time', 'display_end_time'];

    public function getDisplayStartTimeAttribute()
    {
        if (!$this->is_available) {
            return null;
        }
        return $this->start_time;
    }

    public function getDisplayEndTimeAttribute()
    {
        if (!$this->is_available) {
            return null;
        }
        return $this->end_time;
    }

    public function barber()
    {
        return $this->belongsTo(Barber::class);
    }
}

