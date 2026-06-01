<?php

namespace App\Models;

use Database\Factories\UserFactory;
use App\Services\ActivityLogService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    private const ROLE_REDIRECT_ROUTES = [
        'admin' => 'admin.dashboard',
        'barber' => 'barber.dashboard',
        'client' => 'dashboard',
    ];

    protected $fillable = [
        'name',
        'email',
        'avatar_url',
        'password',
        'role',
    ];

    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    public function isBarber()
    {
        return $this->role === 'barber';
    }

    public function isClient()
    {
        return $this->role === 'client';
    }

    public function redirectRouteName(): string
    {
        return self::ROLE_REDIRECT_ROUTES[$this->role] ?? self::ROLE_REDIRECT_ROUTES['client'];
    }

    public function hasValidRole(): bool
    {
        return array_key_exists($this->role, self::ROLE_REDIRECT_ROUTES);
    }

    public function redirectPath(): string
    {
        return route($this->redirectRouteName(), absolute: false);
    }

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    public function barberReservations()
    {
        return $this->hasManyThrough(Reservation::class, Barber::class);
    }

    public function barber()
    {
        return $this->hasOne(Barber::class);
    }

    public function favoriteBarbers()
    {
        return $this->belongsToMany(Barber::class, 'barber_favorites');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function favoriteHairstyles()
    {
        return $this->belongsToMany(Hairstyle::class, 'favorites')
            ->withTimestamps();
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    protected static function booted()
    {
        static::updated(function ($user) {
            if ($user->wasChanged('role')) {
                app(ActivityLogService::class)->record(
                    'user.role_changed',
                    $user,
                    ['role' => $user->getOriginal('role')],
                    ['role' => $user->role],
                    auth()->id()
                );
            }
        });

        static::deleting(function ($user) {
            $user->reservations()->delete();
            $user->reviews()->delete();
            $user->payments()->delete();
            $user->favoriteBarbers()->detach();
            if ($user->barber) {
                $user->barber->delete();
            }
        });
    }
}
