<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OtpMail extends Mailable
{
    public function __construct(public User $user, public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "{$this->code} is your iWork4Sindh code");
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.otp', with: ['minutes' => config('marketplace.otp.expires_minutes')]);
    }
}
