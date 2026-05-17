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
        $notifications = $this->notifications->unreadForUser(Auth::id());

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
        if ($notification->user_id !== Auth::id()) {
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
        $this->notifications->markAllAsRead(Auth::id());

        return back();
    }
}
