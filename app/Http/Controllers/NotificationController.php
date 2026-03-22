<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $notifications = Notification::query()
            ->where('notifiable_type', \App\Models\User::class)
            ->where('notifiable_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $this->unreadCount($user->id),
        ]);
    }

    public function latest(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = Notification::query()
            ->where('notifiable_type', \App\Models\User::class)
            ->where('notifiable_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn ($n) => [
                'id' => $n->id,
                'title' => $n->data['title'] ?? '',
                'message' => $n->data['message'] ?? '',
                'read_at' => $n->read_at,
                'created_at' => $n->created_at,
            ]);

        return response()->json([
            'unread' => $this->unreadCount($user->id),
            'notifications' => $items,
        ]);
    }

    public function markAsRead(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $id = $request->input('id');
        $markAll = $request->boolean('all', false) || $id === 'all';

        $query = Notification::query()
            ->where('notifiable_type', $user::class)
            ->where('notifiable_id', $user->id);

        if (! $markAll && $id) {
            $query->where('id', $id);
        }

        $query->whereNull('read_at')->update(['read_at' => now()]);

        if ($request->wantsJson()) {
            return response()->json([
                'unread' => $this->unreadCount($user->id),
            ]);
        }

        return Redirect::back();
    }

    protected function unreadCount(int $userId): int
    {
        return Notification::query()
            ->where('notifiable_type', \App\Models\User::class)
            ->where('notifiable_id', $userId)
            ->whereNull('read_at')
            ->count();
    }
}

