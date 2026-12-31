<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'role' => User::FREELANCER,
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => 'secret123',
            'country_code' => 'PK',
            'city' => 'Karachi',
            'phone_country' => 'PK',
            'phone' => '+9230'.fake()->unique()->numerify('########'),
        ];
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }

    public function freelancer(): static
    {
        return $this->state(['role' => User::FREELANCER]);
    }

    public function client(): static
    {
        return $this->state(['role' => User::CLIENT]);
    }

    /** With a finished profile. */
    public function ready(): static
    {
        return $this->afterCreating(function (User $user) {
            $user->isFreelancer()
                ? $user->freelancerProfile()->create([
                    'title' => 'Laravel Developer', 'overview' => str_repeat('I build reliable web applications. ', 5),
                    'hourly_rate' => 2000, 'rate_currency' => 'PKR', 'availability' => 'part_time',
                ])
                : $user->clientProfile()->create([
                    'display_name' => 'Mehran Crafts', 'about' => 'We sell handmade Ajrak and pottery.', 'completed_at' => now(),
                ]);
        });
    }
}
