<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * Topbar bell + popup feed for the owner and admin workspaces.
 */
class NotificationController extends Controller
{
    /**
     * Polled by public/assets/js/notifications.js.
     */
    public function feed(Request $request): JsonResponse
    {
        $user = $request->user();

        $items = $user->notifications()
            ->latest()
            ->take(10)
            ->get()
            ->map(fn (DatabaseNotification $n) => $this->present($n));

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'items' => $items,
        ]);
    }

    /**
     * Mark one notification read and jump to the record it points at.
     */
    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        $url = (string) ($notification->data['url'] ?? '');

        // Only follow in-app links.
        if ($url === '' || ! str_starts_with($url, url('/'))) {
            $url = dashboard_url();
        }

        return redirect()->to($url);
    }

    public function readAll(Request $request): JsonResponse|RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'unread_count' => 0]);
        }

        return back()->with('success', 'All notifications marked as read.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function present(DatabaseNotification $n): array
    {
        $data = $n->data;

        return [
            'id' => $n->id,
            'kind' => $data['kind'] ?? 'general',
            'icon' => $data['icon'] ?? 'bi-bell',
            'title' => $data['title'] ?? 'Notification',
            'body' => $data['body'] ?? '',
            'open_url' => route('notifications.open', $n->id),
            'read' => $n->read_at !== null,
            'time_ago' => $n->created_at?->diffForHumans(short: true),
            'created_at' => $n->created_at?->toIso8601String(),
        ];
    }
}
