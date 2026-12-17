<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Country;
use App\Models\Project;
use App\Models\User;
use App\Services\ProfileStrength;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sample accounts from the original design, for trying the site on your own computer:
 *   php artisan db:seed --class=DemoSeeder
 * Every account uses an @demo.test address and the password "password1".
 */
class DemoSeeder extends Seeder
{
    public function run(ProfileStrength $strength): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Sample accounts use a public password, so they can only be added on a local computer.');
        }

        $codes = Country::options()->map(fn ($c) => $c['name'])->flip();

        foreach ($this->data('demo_freelancers') as $i => $f) {
            [$first, $last] = array_pad(explode(' ', $f['name'], 2), 2, 'K.');
            $user = $this->account(User::FREELANCER, $f['id'], $first, $last, $codes[$f['country']], $f['city'], $i);
            if (! $user) {
                continue;
            }

            $profile = $user->freelancerProfile()->create([
                'category_id' => Category::where('slug', $f['category'])->value('id'),
                'title' => $f['title'],
                'experience_level' => $f['level'],
                'overview' => Str::finish($f['overview'], ' ').'I reply quickly, share progress at every stage and keep the scope clear from day one.',
                'hourly_rate' => $f['rate']['amt'],
                'rate_currency' => $f['rate']['cur'],
                'availability' => $f['available'] ? 'part_time' : 'unavailable',
            ]);
            $profile->syncSkillNames($f['skills']);
            $profile->portfolioItems()->createMany($f['portfolio'] ?? []);
            foreach ($f['experience'] ?? [] as $job) {
                $profile->experiences()->create([
                    'title' => $job['title'], 'company' => $job['company'], 'country_code' => $codes[$job['country']], 'city' => $job['city'],
                    'started_on' => $job['from'], 'is_current' => $job['current'],
                ]);
            }
            if (isset($f['education'])) {
                $profile->educations()->create($f['education']);
            }
            foreach ($f['languages'] as $language) {
                preg_match('/^(.+) \((.+)\)$/', $language, $m);
                $profile->languages()->create(['name' => $m[1], 'level' => $m[2]]);
            }
            $strength->refresh($profile);
        }

        foreach ($this->data('demo_clients') as $i => $c) {
            $user = $this->account(User::CLIENT, $c['id'], Str::before($c['name'], ' '), 'Team', $codes[$c['country']], $c['city'], $i + 10);
            $user?->clientProfile()->create([
                'account_type' => $c['id'] === 'individual' ? 'individual' : 'company',
                'display_name' => $c['name'],
                'industry' => $c['industry'] ?? null,
                'company_size' => $c['size'] ?? null,
                'about' => "{$c['name']} hires freelancers on iWork4Sindh for projects across design, development and content.",
                'completed_at' => now(),
            ]);
        }

        $this->projects();
    }

    private function projects(): void
    {
        foreach ($this->data('demo_projects') as $item) {
            $client = User::where('email', "{$item['client']}@demo.test")->first();
            if (! $client || $client->projects()->where('title', $item['title'])->exists()) {
                continue;
            }
            $project = $client->projects()->make(collect($item)->only((new Project)->getFillable())->all());
            $project->category_id = Category::where('slug', $item['category'])->value('id');
            $project->is_featured = $item['featured'];
            $project->created_at = now()->subHours($item['hours_ago']);
            $project->save();
            $project->syncSkillNames($item['skills']);
        }
    }

    private function account(string $role, string $id, string $first, string $last, string $country, string $city, int $daysAgo): ?User
    {
        $email = "{$id}@demo.test";
        if (User::where('email', $email)->exists()) {
            return null;
        }

        $user = new User([
            'role' => $role, 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'password' => 'password1',
            'country_code' => $country, 'city' => $city,
        ]);
        $user->email_verified_at = now();
        $user->created_at = now()->subDays($daysAgo);
        $user->save();

        return $user;
    }

    private function data(string $file): array
    {
        return json_decode(file_get_contents(database_path("data/{$file}.json")), true, flags: JSON_THROW_ON_ERROR);
    }
}
