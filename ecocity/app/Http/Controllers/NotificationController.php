<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = $request->user()
            ->notificationsList()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    public function markRead(Request $request, Notification $notification): RedirectResponse
    {
        if ($notification->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($notification->read_at === null) {
            $notification->read_at = now('UTC');
            $notification->save();
        }

        return back()->with('success', 'Уведомление отмечено как прочитанное.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $request->user()
            ->notificationsList()
            ->whereNull('read_at')
            ->update(['read_at' => now('UTC')]);

        return back()->with('success', 'Все уведомления отмечены как прочитанные.');
    }
}
