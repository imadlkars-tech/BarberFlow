<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversations.{conversationId}', function ($user, int $conversationId) {
    $conversation = Conversation::with('barber:id,user_id')->find($conversationId);

    if (! $conversation) {
        return false;
    }

    return $conversation->client_id === $user->id
        || $conversation->barber?->user_id === $user->id;
});

Broadcast::channel('online', function ($user) {
    return [
        'id' => $user->id,
        'name' => $user->name,
        'role' => $user->role,
    ];
});
