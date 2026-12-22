<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The admin panel's bell: new reports and contact messages. See App\Support\Notify for what creates them. */
class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.notifications', ['notifications' => $request->user('admin')->notifications()->latest()->paginate(25)]);
    }

    public function open(Request $request, string $id): RedirectResponse
    {
        $notification = $request->user('admin')->notifications()->findOrFail($id);
        $notification->markAsRead();
        $url = (string) ($notification->data['url'] ?? '');

        return redirect(str_starts_with($url, '/admin/') ? $url : route('admin.dashboard')); // only a page of the admin panel
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user('admin')->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications are marked as read.');
    }
}
