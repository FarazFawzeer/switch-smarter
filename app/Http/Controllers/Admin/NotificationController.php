<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The topbar bell (Rev 9): open a notification (marks it read) / mark all read / full list. */
class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()->notifications()->paginate(25);

        return view('admin.notifications.index', compact('notifications'));
    }

    public function open(string $id)
    {
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $url = $notification->data['url'] ?? null;

        // only follow links inside this app
        return $url && str_starts_with($url, url('/')) ? redirect($url) : redirect()->route('admin.notifications.index');
    }

    public function readAll(Request $request)
    {
        Auth::user()->unreadNotifications->markAsRead();

        return $request->expectsJson() ? response()->json(['success' => true]) : back();
    }
}
