<?php

/*
 * Jobs that run on their own. On the server one cron line starts them every minute:
 *   * * * * * cd /path/to/site && php artisan schedule:run >> /dev/null 2>&1
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

// Emails waiting in the queue (QUEUE_CONNECTION=database). The cron job sends them, so no worker process is needed.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3 --backoff=60')
    ->everyMinute()->withoutOverlapping(5)->when(fn () => config('queue.default') === 'database');

// Contracts whose work was all approved a week ago and that nobody ended (EndFinishedContracts). Both sides were told the date.
Schedule::command('contracts:end-finished')->hourly()->withoutOverlapping(30);

// Daily clean-up
Schedule::command('model:prune')->daily();                       // email codes a day after they expire (EmailOtp)
Schedule::command('auth:clear-resets')->daily();                 // expired password reset links
Schedule::command('chats:purge')->daily();                       // chats of contracts that ended 30 days ago (PurgeEndedChats)
Schedule::command('identity:purge')->daily();                    // identity documents 30 days after the decision (PurgeIdentities)
Schedule::command('queue:prune-failed --hours=720')->daily();    // failed emails after 30 days
Schedule::command('freelancers:available-again')->dailyAt('00:05'); // "Not available until" a date that has come
Schedule::command('notifications:prune')->daily();               // all notices, of users and admins, after 10 days (PruneNotifications)
Schedule::call(fn () => DB::table('cache')->where('expiration', '<', now()->timestamp)->delete())
    ->daily()->name('prune-expired-cache')->when(fn () => config('cache.default') === 'database');
