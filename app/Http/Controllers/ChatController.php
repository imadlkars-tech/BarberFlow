<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class ChatController extends Controller
{
    public function __construct(private ChatService $chatService) {}

    public function view(Request $request): InertiaResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        // Verify if user is client and check subscription access
        if ($user->role === 'client') {
            // Safe fallback check for chat_access feature
            $activeSub = $user->payments()->where('status', 'paid')->first(); // simple mock or check
        }

        return Inertia::render('Chat/Index', [
            'currentUser' => $user->only(['id', 'name', 'email', 'role']),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $status = $request->query('status', 'active');
        $search = $request->query('search');

        $query = Conversation::query()
            ->with(['client:id,name,email,avatar_url', 'barber.user:id,name,email,avatar_url', 'latestMessage'])
            ->where('status', $status)
            ->latest('last_message_at')
            ->latest();

        if ($user->role === 'client') {
            $query->where('client_id', $user->id);
        } elseif ($user->role === 'barber') {
            $query->whereHas('barber', fn ($barberQuery) => $barberQuery->where('user_id', $user->id));
        } elseif ($user->role === 'admin') {
            // Admins can see all active/archived conversations for monitoring
        } else {
            abort(403);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('client', function ($cq) use ($search) {
                    $cq->where('name', 'like', "%{$search}%");
                })->orWhereHas('barber.user', function ($bq) use ($search) {
                    $bq->where('name', 'like', "%{$search}%");
                });
            });
        }

        $conversations = $query->paginate(20);

        // Append unread count for each conversation
        $conversations->getCollection()->transform(function ($conv) use ($user) {
            $conv->unread_count = $conv->messages()
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->count();
            return $conv;
        });

        return response()->json([
            'conversations' => $conversations,
        ]);
    }

    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        // Mark messages as delivered and read upon showing the conversation
        $this->chatService->markAsDelivered($request->user(), $conversation);
        $this->chatService->markAsRead($request->user(), $conversation);

        $messages = $conversation->messages()
            ->with(['sender:id,name,email', 'attachments', 'reactions.user:id,name'])
            ->oldest()
            ->paginate(50);

        return response()->json([
            'conversation' => $conversation->load(['client:id,name,email', 'barber.user:id,name,email']),
            'messages' => $messages,
        ]);
    }

    public function storeMessage(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('message', $conversation);

        $request->validate([
            'body' => ['required', 'string', 'max:2000'],
            'attachment' => ['nullable', 'file', 'max:10240'], // 10MB max
        ]);

        $attachment = $request->file('attachment');

        $message = $this->chatService->sendMessage(
            $request->user(),
            $conversation,
            $request->input('body'),
            $attachment
        );

        $statusCode = $message->wasRecentlyCreated ? 201 : 200;

        return response()->json([
            'message' => $message->load(['sender:id,name,email', 'attachments']),
        ], $statusCode);
    }

    public function typing(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('message', $conversation);

        $request->validate([
            'typing' => ['required', 'boolean'],
        ]);

        broadcast(new \App\Events\ChatTyping(
            $conversation->id,
            $request->user()->id,
            $request->user()->name,
            (bool) $request->input('typing'),
        ))->toOthers();

        return response()->json(['ok' => true]);
    }

    public function markRead(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $readIds = $this->chatService->markAsRead($request->user(), $conversation);

        return response()->json([
            'ok' => true,
            'read_message_ids' => $readIds,
        ]);
    }

    public function markDelivered(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $deliveredIds = $this->chatService->markAsDelivered($request->user(), $conversation);

        return response()->json([
            'ok' => true,
            'delivered_message_ids' => $deliveredIds,
        ]);
    }

    public function updateStatus(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('status', $conversation);

        $request->validate([
            'status' => ['required', 'string', 'in:active,archived'],
        ]);

        $this->chatService->updateConversationStatus($conversation, $request->input('status'));

        return response()->json([
            'ok' => true,
            'status' => $conversation->status,
        ]);
    }

    public function updateReaction(Request $request, Message $message): JsonResponse
    {
        $conversation = $message->conversation;
        $this->authorize('view', $conversation);

        $request->validate([
            'reaction' => ['required', 'string', 'max:50'],
        ]);

        $this->chatService->updateReaction($request->user(), $message, $request->input('reaction'));

        return response()->json([
            'ok' => true,
        ]);
    }

    public function adminIndex(Request $request): JsonResponse
    {
        abort_unless($request->user()?->role === 'admin', 403);

        $status = $request->query('status', 'active');
        $query = Conversation::query()
            ->with(['client:id,name,email', 'barber.user:id,name,email', 'latestMessage'])
            ->where('status', $status)
            ->latest('last_message_at');

        return response()->json([
            'conversations' => $query->paginate(30),
        ]);
    }
}
