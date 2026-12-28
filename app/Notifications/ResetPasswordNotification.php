<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public readonly string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Reset your '.site('name').' password')
            ->greeting("Hello {$notifiable->first_name},")
            ->line('We received a request to reset the password of your '.site('full_name').' account.')
            ->action('Choose a new password', route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line('This link works for '.config('auth.passwords.users.expire').' minutes.')
            ->line('If you did not ask for this, you can ignore this email. Your password stays the same.');
    }
}
