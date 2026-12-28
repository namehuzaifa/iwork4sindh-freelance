<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the old address when an account's email changes, so its owner notices a change they did not make. */
class EmailChanged extends Notification
{
    public function __construct(public readonly string $firstName, public readonly string $newEmail) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('The email of your '.site('name').' account was changed')
            ->greeting("Assalam o Alaikum {$this->firstName},")
            ->line('The email of your '.site('full_name')." account is now {$this->newEmail}. We will send everything there from now on.")
            ->line('If you did not make this change, contact us right away so we can protect your account.')
            ->action('Contact support', route('contact'));
    }
}
