<?php

namespace App\Http\Controllers;

use App\Models\PlatformNotification;

class PlatformNotificationController extends Controller
{
    public function index()
    {
        $notifications = PlatformNotification::where('user_id', auth()->id())
            ->latest()
            ->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function markRead(PlatformNotification $notification)
    {
        abort_unless((int) $notification->user_id === (int) auth()->id(), 403);
        $notification->update(['read_at' => now()]);

        return redirect()->to($notification->link ?: route('notifications.index'));
    }

    public function markAllRead()
    {
        PlatformNotification::where('user_id', auth()->id())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }
}
