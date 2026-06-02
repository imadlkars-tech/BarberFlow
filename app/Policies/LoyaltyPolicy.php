<?php

namespace App\Policies;

use App\Models\LoyaltyPoint;
use App\Models\User;

class LoyaltyPolicy
{
    /**
     * Admins bypass all policy checks.
     */
    public function before(User $user, string $ability): ?bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return null;
    }

    /**
     * A client can view their own loyalty dashboard.
     */
    public function view(User $user, LoyaltyPoint $loyaltyPoint): bool
    {
        return $user->id === $loyaltyPoint->user_id;
    }

    /**
     * A client can redeem their own points.
     */
    public function redeem(User $user, LoyaltyPoint $loyaltyPoint): bool
    {
        return $user->isClient() && $user->id === $loyaltyPoint->user_id;
    }

    /**
     * Only admins can manually adjust points (handled by before()).
     */
    public function adjust(User $user, LoyaltyPoint $loyaltyPoint): bool
    {
        return false;
    }

    /**
     * Any authenticated client can view their own history.
     */
    public function viewHistory(User $user, LoyaltyPoint $loyaltyPoint): bool
    {
        return $user->id === $loyaltyPoint->user_id;
    }
}
