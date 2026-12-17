<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->client()->ready(),
            'category_id' => Category::orderBy('id')->value('id'),
            'title' => fake()->unique()->sentence(5),
            'description' => 'We need help with this work. The deliverables and the timeline are agreed at the start.',
            'budget_type' => 'fixed', 'currency' => 'PKR', 'budget_min' => 50000,
            'size' => 'small', 'duration' => 'under_1_month', 'experience_level' => 'entry',
            'commitment' => 'part_time', 'talent_scope' => 'worldwide',
        ];
    }

    public function hourly(float $from, float $to, string $currency = 'USD'): static
    {
        return $this->state(['budget_type' => 'hourly', 'currency' => $currency, 'budget_min' => $from, 'budget_max' => $to]);
    }

    /** @param array<int, string> $names */
    public function skills(array $names): static
    {
        return $this->afterCreating(fn (Project $project) => $project->syncSkillNames($names));
    }
}
