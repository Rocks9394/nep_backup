<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:web,sstudent');
    }

    public function index(): JsonResponse
    {
        $notifications = $this->notificationRecipient()
            ->unreadNotifications()
            ->latest()
            ->get()
            ->map(fn (DatabaseNotification $notification): array => [
                'id' => $notification->id,
                'message' => $this->notificationMessage($notification),
                'created_at' => $notification->created_at?->toIso8601String(),
            ])
            ->values();

        return response()->json([
            'unread_count' => $notifications->count(),
            'notifications' => $notifications,
        ]);
    }

    public function markAsRead(string $notificationId): JsonResponse
    {
        $notification = $this->notificationRecipient()
            ->notifications()
            ->find($notificationId);

        abort_unless($notification instanceof DatabaseNotification, 404);

        $notification->markAsRead();

        return response()->json(['success' => true]);
    }

    private function notificationRecipient(): Model
    {
        $user = Auth::guard('web')->user() ?? Auth::guard('sstudent')->user();

        abort_unless($user instanceof Model, 401);

        return $user;
    }

    private function notificationMessage(DatabaseNotification $notification): string
    {
        foreach (['message', 'body', 'text', 'title'] as $key) {
            $message = $notification->data[$key] ?? null;

            if (is_string($message) && trim($message) !== '') {
                return $message;
            }
        }

        return Str::headline(class_basename($notification->type));
    }
}
