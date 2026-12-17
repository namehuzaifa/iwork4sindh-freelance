<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = array_key_exists((string) $request->query('status'), ContactMessage::STATUSES) ? $request->query('status') : null;

        return view('admin.messages.index', [
            'status' => $status,
            'counts' => ContactMessage::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'messages' => ContactMessage::query()
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where(fn ($q) => $q->whereAny(['name', 'email', 'subject', 'message'], 'like', $like));
                })
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(ContactMessage $message): View
    {
        if ($message->status === 'new') {
            $message->forceFill(['status' => 'read'])->save();
        }

        return view('admin.messages.show', ['message' => $message->load(['user', 'handler'])]);
    }

    public function update(Request $request, ContactMessage $message): RedirectResponse
    {
        $resolved = $request->validate(['status' => ['required', 'in:read,resolved']])['status'] === 'resolved';
        $message->forceFill([
            'status' => $resolved ? 'resolved' : 'read',
            'handled_by' => $resolved ? $request->user('admin')->id : null,
            'handled_at' => $resolved ? now() : null,
        ])->save();
        AdminActivity::record($resolved ? 'message.resolved' : 'message.reopened', ($resolved ? 'Resolved' : 'Reopened')." message #{$message->id} from {$message->email}", $message);

        return back()->with('status', $resolved ? 'Marked as resolved.' : 'The message is open again.');
    }
}
