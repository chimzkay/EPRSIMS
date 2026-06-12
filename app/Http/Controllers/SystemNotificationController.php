<?php

namespace App\Http\Controllers;

use App\Models\SystemNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->systemNotifications()
            ->latest()
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(
        Request $request,
        SystemNotification $notification
    ): RedirectResponse {
        $this->ensureNotificationBelongsToUser($request, $notification);

        $notification->markAsRead();

        return back()->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadSystemNotifications()
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function status(Request $request): JsonResponse
    {
        $notifications = $request->user()->systemNotifications();

        return response()->json([
            'unread_count' => (clone $notifications)
                ->where('is_read', false)
                ->count(),
            'latest_id' => (int) ((clone $notifications)->max('id') ?? 0),
        ]);
    }

    public function open(
        Request $request,
        SystemNotification $notification
    ): RedirectResponse {
        $this->ensureNotificationBelongsToUser($request, $notification);

        $notification->markAsRead();

        $destinationUrl = $notification->destinationUrl();

        if (! $destinationUrl) {
            return redirect()
                ->route('notifications.index')
                ->with('error', 'The linked item is no longer available.');
        }

        return redirect()->to($destinationUrl);
    }

    private function ensureNotificationBelongsToUser(
        Request $request,
        SystemNotification $notification
    ): void {
        abort_unless(
            $notification->user_id === $request->user()->id,
            403
        );
    }
}
