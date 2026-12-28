<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\UserActivity;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        // "website" is a hidden field that only bots fill in. They get the same answer, but nothing is saved.
        if (! $request->filled('website')) {
            UserActivity::record('account.contacted', "Sent a message to support: “{$data['subject']}”");
            Notify::contactMessage(ContactMessage::create($data + ['user_id' => $request->user()?->id, 'ip_address' => $request->ip()]));
        }

        return redirect()->route('contact')->with('status', 'Thank you! Your message has been sent.');
    }
}
