<?php

namespace App\Console\Commands;

use App\Models\Contract;
use App\Services\EndContract;
use Illuminate\Console\Command;
use Throwable;

/**
 * Ends contracts whose work was all approved config('marketplace.auto_end_days') days ago and that nobody ended.
 * Both sides saw the date in the workspace and are asked for feedback. Runs every hour (routes/console.php).
 */
class EndFinishedContracts extends Command
{
    protected $signature = 'contracts:end-finished';

    protected $description = 'End contracts whose milestones were all approved long enough ago';

    public function handle(EndContract $end): int
    {
        $count = 0;
        Contract::dueToEnd()->lazyById(100)->each(function (Contract $contract) use ($end, &$count) {
            try {
                $count += (int) $end->run($contract);
            } catch (Throwable $e) {
                report($e); // one contract with a problem does not stop the others
            }
        });
        $this->components->info("Ended {$count} ".($count === 1 ? 'contract' : 'contracts').'.');

        return self::SUCCESS;
    }
}
