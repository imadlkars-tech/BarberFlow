<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barber extends Model
{
    use \App\Traits\BelongsToOrganization;
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'portfolio_images' => 'array',
        'specialties' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function schedules()
    {
        return $this->hasMany(Schedule::class);
    }

    public function scheduleExceptions()
    {
        return $this->hasMany(ScheduleException::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function favoritedBy()
    {
        return $this->belongsToMany(User::class, 'barber_favorites');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function getAverageRatingAttribute()
    {
        return round((float) ($this->reviews_avg_rating ?? $this->reviews()->avg('rating') ?? 0), 1);
    }

    public function publicProfilePath(): string
    {
        return '/barbers/' . ($this->slug ?: $this->id);
    }

    public function barberShop()
    {
        return $this->hasOne(BarberShop::class);
    }

    protected static function booted()
    {
        static::deleting(function ($barber) {
            $barber->reservations()->delete();
            $barber->reviews()->delete();
            $barber->schedules()->delete();
            if ($barber->barberShop) {
                $barber->barberShop->delete();
            }
        });
    }

    protected $appends = ['average_rating'];
}

