<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications)
    {
    }

    /**
     * Get unread notifications for the current user.
     */
    public function index()
    {
        $userId = Auth::id();
        abort_unless($userId, 401);

        $notifications = $this->notifications->unreadForUser($userId);

        return response()->json([
            'notifications' => $notifications,
            'unreadCount' => $notifications->count(),
        ]);
    }

    /**
     * Mark a notification as read.
     */
    public function markAsRead(Notification $notification)
    {
        $userId = Auth::id();
        abort_unless($userId, 401);

        if ($notification->user_id !== $userId) {
            abort(403);
        }

        $this->notifications->markAsRead($notification);

        return back();
    }

    /**
     * Mark all as read.
     */
    public function markAllAsRead()
    {
        $userId = Auth::id();
        abort_unless($userId, 401);

        $this->notifications->markAllAsRead($userId);

        return back();
    }
}
