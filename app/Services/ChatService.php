<?php

namespace App\Services;

use App\Events\ConversationStatusUpdated;
use App\Events\MessageDelivered;
use App\Events\MessageReactionUpdated;
use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReaction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ChatService
{
    private const SPAM_KEYWORDS = ['buy cryptocurrency', 'earn money fast', 'spam link', 'viagra', 'hack accounts'];

    public function __construct(private NotificationService $notifications) {}

    public function sendMessage(User $sender, Conversation $conversation, string $body, ?UploadedFile $attachment = null): Message
    {
        // 1. Enforce Spam Protection / Moderation Hook
        $this->moderateContent($body);

        // 2. Prevent Rapid Duplicate Messages (Spam Protection)
        $message = DB::transaction(function () use ($sender, $conversation, $body, $attachment) {
            $recentDuplicate = $conversation->messages()
                ->where('sender_id', $sender->id)
                ->where('body', $body)
                ->where('created_at', '>=', now()->subSeconds(3))
                ->first();

            if ($recentDuplicate && !$attachment) {
                return $recentDuplicate;
            }

            $newMessage = $conversation->messages()->create([
                'sender_id' => $sender->id,
                'body' => $body,
            ]);

            // 3. Handle File / Image Attachments
            if ($attachment) {
                $path = $attachment->store('chat_attachments', 'public');
                $type = str_contains($attachment->getMimeType(), 'image') ? 'image' : 'file';

                $newMessage->attachments()->create([
                    'file_path' => $path,
                    'file_name' => $attachment->getClientOriginalName(),
                    'file_type' => $type,
                    'file_size' => $attachment->getSize(),
                ]);
            }

            $conversation->update(['last_message_at' => $newMessage->created_at]);

            return $newMessage;
        });

        if (!$message->wasRecentlyCreated) {
            return $message;
        }

        // 4. Load relationships for broadcast
        $message->load(['sender:id,name,email', 'attachments']);

        // 5. Broadcast MessageSent
        $recipientId = $this->recipientId($sender, $conversation);
        event(new MessageSent($message, $recipientId));

        // 6. Push Notification
        $this->notifications->createForUser(
            $recipientId,
            'New message',
            "You have a new message from {$sender->name}: " . substr($message->body, 0, 60),
            NotificationService::EVENT_MESSAGE_RECEIVED,
            ['conversation_id' => $conversation->id, 'message_id' => $message->id]
        );

        return $message;
    }

    public function markAsDelivered(User $user, Conversation $conversation): array
    {
        $now = now();
        $messageIds = $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('delivered_at')
            ->pluck('id')
            ->toArray();

        if (count($messageIds) > 0) {
            $conversation->messages()
                ->whereIn('id', $messageIds)
                ->update(['delivered_at' => $now]);

            event(new MessageDelivered($conversation->id, $messageIds, $now->toISOString()));
        }

        return $messageIds;
    }

    public function markAsRead(User $user, Conversation $conversation): array
    {
        $now = now();
        $messageIds = $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->pluck('id')
            ->toArray();

        if (count($messageIds) > 0) {
            // Mark as read
            $conversation->messages()
                ->whereIn('id', $messageIds)
                ->update(['read_at' => $now]);

            // Mark as delivered for any that weren't yet
            $conversation->messages()
                ->whereIn('id', $messageIds)
                ->whereNull('delivered_at')
                ->update(['delivered_at' => $now]);

            event(new MessagesRead($conversation->id, $messageIds, $now->toISOString()));
        }

        return $messageIds;
    }

    public function updateReaction(User $user, Message $message, string $reaction): MessageReaction
    {
        $existing = MessageReaction::where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->where('reaction', $reaction)
            ->first();

        if ($existing) {
            $existing->delete();
        } else {
            MessageReaction::create([
                'message_id' => $message->id,
                'user_id' => $user->id,
                'reaction' => $reaction,
            ]);
        }

        $allReactions = MessageReaction::where('message_id', $message->id)
            ->select('reaction', DB::raw('count(*) as count'), DB::raw('group_concat(user_id) as user_ids'))
            ->groupBy('reaction')
            ->get()
            ->map(fn ($r) => [
                'reaction' => $r->reaction,
                'count' => (int) $r->count,
                'user_ids' => array_map('intval', explode(',', $r->user_ids)),
            ])
            ->toArray();

        event(new MessageReactionUpdated($message->conversation_id, $message->id, $allReactions));

        return new MessageReaction();
    }

    public function updateConversationStatus(Conversation $conversation, string $status): void
    {
        if (!in_array($status, ['active', 'archived'])) {
            throw new \InvalidArgumentException('Invalid conversation status.');
        }

        $conversation->update(['status' => $status]);

        event(new ConversationStatusUpdated($conversation->id, $status));
    }

    private function moderateContent(string $body): void
    {
        foreach (self::SPAM_KEYWORDS as $keyword) {
            if (stripos($body, $keyword) !== false) {
                throw ValidationException::withMessages([
                    'body' => ['Message has been flagged as potential spam / violation of platform rules.'],
                ]);
            }
        }
    }

    private function recipientId(User $sender, Conversation $conversation): int
    {
        $conversation->loadMissing('barber');
        return $sender->id === $conversation->client_id
            ? (int) $conversation->barber->user_id
            : (int) $conversation->client_id;
    }
}
