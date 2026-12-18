<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->latest()->paginate(20),
            'unreadNotificationCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification);
        $url = $notification->data['url'] ?? route('notifications.index', [], false);

        abort_unless(is_string($url) && str_starts_with($url, '/') && ! str_starts_with($url, '//'), 404);

        $notification->markAsRead();

        return redirect()->to($url);
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index');
    }

    public function markSelectedAsRead(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notifications' => ['required', 'array', 'min:1'],
            'notifications.*' => ['required', 'string', 'uuid', 'distinct'],
        ]);
        $notificationIds = $validated['notifications'];

        abort_unless(
            $request->user()->notifications()->whereIn('id', $notificationIds)->count() === count($notificationIds),
            404
        );

        $request->user()->unreadNotifications()
            ->whereIn('id', $notificationIds)
            ->update(['read_at' => now()]);

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Selected notifications marked as read.');
    }

    public function destroy(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->delete();

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Notification deleted.');
    }
}
