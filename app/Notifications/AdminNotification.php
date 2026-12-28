<?php

namespace App\Notifications;

use App\Models\Admin;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * A notice for the admin panel's bell, e.g. "Sana R. reported a problem on “Shop website”". Same shape as SiteNotification.
 * Emailed too when $email is true (reports are; contact messages are not). Built by App\Support\Notify.
 */
class AdminNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  string  $url  a path in the admin panel, e.g. /admin/reports/4 */
    public function __construct(
        public readonly string $icon,
        public readonly ?string $actor,
        public readonly string $text,
        public readonly string $url,
        public readonly string $action,
        public readonly bool $email = false,
    ) {
        $this->afterCommit();
    }

    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function via(Admin $notifiable): array
    {
        return $this->email ? ['database', 'mail'] : ['database'];
    }

    public function toArray(Admin $notifiable): array
    {
        return ['icon' => $this->icon, 'actor' => $this->actor, 'text' => $this->text, 'url' => $this->url, 'action' => $this->action];
    }

    public function toMail(Admin $notifiable): MailMessage
    {
        $sentence = trim("{$this->actor} {$this->text}");

        return (new MailMessage)
            ->subject('[Admin] '.mb_strimwidth($sentence, 0, 100, '…'))
            ->greeting("Assalam o Alaikum {$notifiable->name},")
            ->line(rtrim($sentence, '.!').'.')
            ->action($this->action, url($this->url))
            ->line('You get this email because you are an '.site('name').' admin.');
    }
}
