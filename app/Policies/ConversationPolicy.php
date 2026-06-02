<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        $conversation->loadMissing('barber');

        return ($user->role === 'client' && $conversation->client_id === $user->id)
            || ($user->role === 'barber' && $conversation->barber?->user_id === $user->id)
            || $user->role === 'admin';
    }

    public function message(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }

    public function status(User $user, Conversation $conversation): bool
    {
        return $this->view($user, $conversation);
    }
}
