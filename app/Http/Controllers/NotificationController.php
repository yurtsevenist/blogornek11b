<?php

namespace App\Http\Controllers;

use App\Support\SafeNotificationUrl;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function open(Request $request, string $notification)
    {
        $item = $request->user()->notifications()->whereKey($notification)->firstOrFail();
        $item->markAsRead();
        $url = $item->data['url'] ?? null;

        return SafeNotificationUrl::allows($url)
            ? redirect($url)
            : redirect()->route('notifications.index');
    }

    public function markRead(Request $request, string $notification)
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return back()->with('success', 'Bildirim okundu olarak işaretlendi.');
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Tüm bildirimler okundu olarak işaretlendi.');
    }

    public function destroy(Request $request, string $notification)
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->delete();

        return back()->with('success', 'Bildirim silindi.');
    }
}
