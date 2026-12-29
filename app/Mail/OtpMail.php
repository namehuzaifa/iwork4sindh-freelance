<?php

namespace App\Mail;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OtpMail extends Mailable
{
    /** @param  string  $purpose  signup | login | email | admin-login | admin-setup */
    public function __construct(public User|Admin $user, public string $code, public string $purpose = 'signup') {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} is your ".site('name').' code');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.otp', with: ['minutes' => config('marketplace.otp.expires_minutes')]);
    }
}
