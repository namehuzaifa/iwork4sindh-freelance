<?php

namespace App\Services;

use App\Models\Contract;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Support\Facades\DB;

/**
 * Ends a contract: one side presses "End contract", or it ends by itself some days after all its work was approved
 * (Contract::scopeDueToEnd). Closes the chat with a note, counts the job for the freelancer and tells who needs to know.
 */
class EndContract
{
    public function __construct(private ProfileStrength $strength) {}

    /**
     * @param  User|null  $by  the side that ends it; null when it ends by itself
     * @return bool false when it had already ended or, without a person, is not due any more
     */
    public function run(Contract $contract, ?User $by = null): bool
    {
        $ended = DB::transaction(function () use ($contract, $by) {
            $locked = Contract::whereKey($contract->id)->lockForUpdate()->first(); // both sides may press the button at once
            if (! $locked?->isActive() || (! $by && Contract::whereKey($contract->id)->dueToEnd()->doesntExist())) {
                return false;
            }
            $locked->end($by);

            return true;
        });
        if (! $ended) {
            return false;
        }

        $contract->refresh()->load(['client.clientProfile', 'freelancer.freelancerProfile', 'conversation']);
        $until = now()->addDays((int) config('marketplace.chat_keep_days'))->format('j M Y');
        $contract->conversation?->note(($by ? "{$by->display_name} ended the contract." : 'All the work was approved, so the contract ended by itself.')
            ." This chat is now closed. You can read it until {$until}, then its messages and the files shared in it are deleted.");
        if ($profile = $contract->freelancer->freelancerProfile) {
            $this->strength->refresh($profile); // a finished job counts
        }
        Notify::contractEnded($contract, $by);

        return true;
    }
}
