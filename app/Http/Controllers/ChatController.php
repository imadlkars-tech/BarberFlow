<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Events\ChatTyping;
use App\Models\Conversation;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $query = Conversation::query()
            ->with(['client:id,name,email', 'barber.user:id,name,email', 'latestMessage.sender:id,name,email'])
            ->latest('last_message_at')
            ->latest();

        if ($user->role === 'client') {
            $query->where('client_id', $user->id);
        } elseif ($user->role === 'barber') {
            $query->whereHas('barber', fn ($barberQuery) => $barberQuery->where('user_id', $user->id));
        } else {
            abort(403);
        }

        return response()->json([
            'conversations' => $query->paginate(20),
        ]);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);

        return response()->json([
            'conversation' => $conversation->load(['client:id,name,email', 'barber.user:id,name,email']),
            'messages' => $conversation->messages()
                ->with('sender:id,name,email')
                ->oldest()
                ->paginate(50),
        ]);
    }

    public function storeMessage(Request $request, Conversation $conversation, NotificationService $notifications): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $message = DB::transaction(function () use ($conversation, $data, $request) {
            $recentDuplicate = $conversation->messages()
                ->where('sender_id', $request->user()->id)
                ->where('body', $data['body'])
                ->where('created_at', '>=', now()->subSeconds(5))
                ->latest()
                ->first();

            if ($recentDuplicate) {
                return $recentDuplicate;
            }

            $message = $conversation->messages()->create([
                'sender_id' => $request->user()->id,
                'body' => $data['body'],
            ]);

            $conversation->update(['last_message_at' => $message->created_at]);

            return $message;
        });

        if (! $message->wasRecentlyCreated) {
            return response()->json([
                'message' => $message->load('sender:id,name,email'),
            ]);
        }

        $recipientId = $this->recipientId($request, $conversation);
        event(new MessageSent($message, $recipientId));

        $notifications->createForUser(
            $recipientId,
            'New message',
            'You have a new BarberFlow message.',
            NotificationService::EVENT_MESSAGE_RECEIVED,
            ['conversation_id' => $conversation->id, 'message_id' => $message->id]
        );

        return response()->json([
            'message' => $message->load('sender:id,name,email'),
        ], 201);
    }

    public function typing(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);

        $data = $request->validate([
            'typing' => ['required', 'boolean'],
        ]);

        broadcast(new ChatTyping(
            $conversation->id,
            $request->user()->id,
            $request->user()->name,
            (bool) $data['typing'],
        ))->toOthers();

        return response()->json(['ok' => true]);
    }

    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        $user = $request->user();
        abort_unless($user, 401);

        $conversation->loadMissing('barber');

        $allowed = ($user->role === 'client' && $conversation->client_id === $user->id)
            || ($user->role === 'barber' && $conversation->barber?->user_id === $user->id);

        if (! $allowed) {
            abort(403);
        }
    }

    private function recipientId(Request $request, Conversation $conversation): int
    {
        abort_unless($request->user(), 401);

        $conversation->loadMissing('barber');

        if ($request->user()->id === $conversation->client_id) {
            abort_if(! $conversation->barber?->user_id, 404);

            return (int) $conversation->barber->user_id;
        }

        return (int) $conversation->client_id;
    }
}
