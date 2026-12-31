<?php

namespace App\Console\Commands;

use App\Models\IdentityCheck;
use App\Services\IdentityFiles;
use Illuminate\Console\Command;

/**
 * Deletes the pictures, name, number and date of birth of identity checks decided more than
 * config('marketplace.identity.keep_days') days ago. The result and the last 4 characters of the number stay. Runs daily.
 */
class PurgeIdentities extends Command
{
    protected $signature = 'identity:purge';

    protected $description = 'Delete the identity documents that were checked long enough ago';

    public function handle(IdentityFiles $files): int
    {
        $count = 0;
        IdentityCheck::whereNotNull('files')->where('status', '!=', IdentityCheck::PENDING)
            ->where('reviewed_at', '<=', now()->subDays((int) config('marketplace.identity.keep_days')))
            ->eachById(function (IdentityCheck $check) use ($files, &$count) {
                $files->delete($check->files);
                $check->forceFill(['files' => null, 'full_name' => null, 'number' => null, 'birth_date' => null])->save();
                $count++;
            });
        $files->sweep();
        $this->components->info("Deleted the documents of {$count} identity ".($count === 1 ? 'check' : 'checks').'.');

        return self::SUCCESS;
    }
}
