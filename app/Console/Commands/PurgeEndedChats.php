<?php

namespace App\Console\Commands;

use App\Models\Contract;
use App\Models\Conversation;
use Illuminate\Console\Command;

/**
 * Deletes the messages, and the files shared in them, of chats whose contract ended more than
 * config('marketplace.chat_keep_days') days ago. Both sides were told the date in the closed chat. Runs daily (routes/console.php).
 */
class PurgeEndedChats extends Command
{
    protected $signature = 'chats:purge';

    protected $description = 'Delete the messages of chats whose contract ended long enough ago';

    public function handle(): int
    {
        $before = now()->subDays((int) config('marketplace.chat_keep_days'));
        $count = 0;
        Conversation::whereNull('purged_at')
            ->whereHas('contract', fn ($q) => $q->where('status', '!=', Contract::ACTIVE)->where('ended_at', '<=', $before))
            ->with('contract')->orderBy('id')
            ->each(function (Conversation $conversation) use (&$count) {
                $conversation->purge();
                $count++;
            });
        $this->components->info("Deleted the messages of {$count} ".($count === 1 ? 'chat' : 'chats').'.');

        return self::SUCCESS;
    }
}
