<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proposal>
 */
class ProposalFactory extends Factory
{
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'user_id' => User::factory()->ready(),
            'amount' => 40000, 'currency' => 'PKR', 'duration' => '2_to_4_weeks', 'start_date' => today(),
            'cover_letter' => str_repeat('I have done this kind of work many times before. ', 3),
        ];
    }
}
