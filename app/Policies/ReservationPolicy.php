<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ReservationPolicy
{
    /**
     * Determine whether the user can view the reservation.
     */
    public function view(User $user, Reservation $reservation): bool
    {
        // Admin can view any reservation
        if ($user->role === 'admin') {
            return true;
        }

        // Barber assigned to the reservation can view it
        if ($user->role === 'barber') {
            return $user->barber && $user->barber->id === $reservation->barber_id;
        }

        // Client who created the reservation can view it
        return $user->id === $reservation->user_id;
    }

    /**
     * Determine whether the user can cancel the reservation.
     */
    public function cancel(User $user, Reservation $reservation): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        return $user->role === 'client'
            && $user->id === $reservation->user_id
            && in_array($reservation->status, ['pending', 'confirmed'], true);
    }

    /**
     * Determine whether the user can pay for the reservation.
     */
    public function pay(User $user, Reservation $reservation): bool
    {
        // Only the owner who created it can pay for it
        return $user->id === $reservation->user_id;
    }
}
