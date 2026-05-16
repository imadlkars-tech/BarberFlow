<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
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

    public function getRedirectRoute()
    {
        if ($this->isAdmin()) {
            return route('admin.dashboard');
        } elseif ($this->isBarber()) {
            return route('barber.dashboard');
        }
        
        return route('dashboard');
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

    public function barber()
    {
        return $this->hasOne(Barber::class);
    }

    public function favoriteBarbers()
    {
        return $this->belongsToMany(Barber::class, 'barber_favorites');
    }
}