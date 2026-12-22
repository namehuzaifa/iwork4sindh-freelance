<?php

namespace App\Console\Commands;

use App\Models\FreelancerProfile;
use Illuminate\Console\Command;

/** Freelancers who set "Not available" with a date they are back become "As needed — open to offers" on that day. Runs daily. */
class FreelancersAvailableAgain extends Command
{
    protected $signature = 'freelancers:available-again';

    protected $description = 'Make freelancers available again on the date they gave';

    public function handle(): int
    {
        $count = FreelancerProfile::where('availability', 'unavailable')->whereNotNull('away_until')->whereDate('away_until', '<=', today())
            ->update(['availability' => 'as_needed', 'away_until' => null]);
        $this->components->info("{$count} ".($count === 1 ? 'freelancer is' : 'freelancers are').' available again.');

        return self::SUCCESS;
    }
}
