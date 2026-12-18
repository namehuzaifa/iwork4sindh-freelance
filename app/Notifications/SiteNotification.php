<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Every notice on the site has this shape: "<strong>Ali Khan</strong> submitted “Design” for your review", a link and an icon.
 * It is also emailed when the person wants emails of its group (see User::EMAIL_GROUPS). Built by App\Support\Notify.
 * The notice on the site is saved at once; the email waits in the queue when QUEUE_CONNECTION=database (see routes/console.php).
 */
class SiteNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * @param  string|null  $group  email group; "account" is always emailed, null never
     * @param  string  $url  a path on this site, e.g. /workspace/4
     * @param  string|null  $key  notices with the same key are not repeated while one is unread, e.g. one per chat
     */
    public function __construct(
        public readonly ?string $group,
        public readonly string $icon,
        public readonly ?string $actor,
        public readonly string $text,
        public readonly string $url,
        public readonly string $action,
        public readonly bool $green = false,
        public readonly ?string $key = null,
    ) {
        $this->afterCommit();
    }

    /** The site notice never waits: the header count and the one-notice-per-chat rule need it at once. */
    public function viaConnections(): array
    {
        return ['database' => 'sync'];
    }

    public function via(User $notifiable): array
    {
        return $this->group !== null && $notifiable->wantsEmail($this->group) ? ['database', 'mail'] : ['database'];
    }

    public function toArray(User $notifiable): array
    {
        return [
            'icon' => $this->icon, 'green' => $this->green, 'actor' => $this->actor, 'text' => $this->text,
            'url' => $this->url, 'action' => $this->action, 'key' => $this->key,
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $sentence = trim("{$this->actor} {$this->text}");

        return (new MailMessage)
            ->subject(mb_strimwidth($sentence, 0, 110, '…'))
            ->greeting("Assalam o Alaikum {$notifiable->first_name},")
            ->line(rtrim($sentence, '.!').'.')
            ->action($this->action, url($this->url))
            ->line($this->group === 'account'
                ? 'This is a notice about your account.'
                : 'You can choose which emails you get under Settings > Notifications.');
    }
}
