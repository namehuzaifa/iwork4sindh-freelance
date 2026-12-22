<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Deletes every notification older than config('marketplace.notifications_keep_days'), read or not, of users and admins. Runs daily. */
class PruneNotifications extends Command
{
    protected $signature = 'notifications:prune';

    protected $description = 'Delete notifications older than the days set in marketplace.notifications_keep_days';

    public function handle(): int
    {
        $days = (int) config('marketplace.notifications_keep_days');
        $deleted = DB::table('notifications')->where('created_at', '<', now()->subDays($days))->delete();
        $this->components->info("Deleted {$deleted} ".($deleted === 1 ? 'notification' : 'notifications')." older than {$days} days.");

        return self::SUCCESS;
    }
}
