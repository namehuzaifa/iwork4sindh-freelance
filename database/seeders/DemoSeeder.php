<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Contract;
use App\Models\Conversation;
use App\Models\Country;
use App\Models\Invitation;
use App\Models\Message;
use App\Models\Milestone;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Services\ProfileStrength;
use App\Support\Notify;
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
        $this->hiring();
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

    /** Proposals, invitations, one offer waiting for ali and one contract under way, so the hiring screens have something in them. */
    private function hiring(): void
    {
        $user = fn (string $id) => User::where('email', "{$id}@demo.test")->first();
        $project = fn (string $title) => Project::where('title', $title)->first();
        $letter = 'Assalam o Alaikum! I have done very similar work before and can share examples. I will send progress every few days, '
            .'ask questions early and keep the scope clear, so there are no surprises at the end.';

        $proposals = [
            ['ali', 'Build a bilingual (Sindhi/English) e-commerce website for handicrafts', 115000, 'PKR', '1_to_3_months', ['viewed']],
            ['ayesha', 'Build a bilingual (Sindhi/English) e-commerce website for handicrafts', 130000, 'PKR', '1_to_3_months', ['viewed', 'shortlisted']],
            ['hamza', 'Build a bilingual (Sindhi/English) e-commerce website for handicrafts', 450, 'EUR', '2_to_4_weeks', []],
            ['sana', 'Product photography for Ajrak and Rilli collection', 32000, 'PKR', '1_to_2_weeks', ['viewed']],
            ['omar', 'Arabic & English product descriptions for an online store', 10, 'USD', '1_to_3_months', []],
            ['bilal', 'Translate teacher-training manuals from English to Sindhi and Urdu', 240000, 'PKR', '1_to_3_months', []],
        ];
        foreach ($proposals as $i => [$who, $title, $amount, $currency, $duration, $flags]) {
            $freelancer = $user($who);
            $job = $project($title);
            if (! $freelancer || ! $job || $job->proposals()->where('user_id', $freelancer->id)->exists()) {
                continue;
            }
            $proposal = $freelancer->proposals()->make([
                'amount' => $amount, 'currency' => $currency, 'duration' => $duration, 'start_date' => today()->addDays(3), 'cover_letter' => $letter,
            ]);
            $proposal->project()->associate($job);
            $proposal->created_at = now()->subMinutes(30 + $i * 40);
            $proposal->viewed_at = in_array('viewed', $flags) ? now()->subMinutes(10) : null;
            $proposal->shortlisted_at = in_array('shortlisted', $flags) ? now()->subMinutes(5) : null;
            $proposal->save();
        }

        $invitations = [
            ['ali', 'React Native developer for an e-learning mobile app', 'Your Laravel and mobile work looks like a great fit. Would you send us a proposal?'],
            ['sana', 'Instagram content and reels for winter sale', 'We liked your product photos. Would you like to help with our winter campaign?'],
        ];
        foreach ($invitations as [$who, $title, $message]) {
            $freelancer = $user($who);
            $job = $project($title);
            if ($freelancer && $job) {
                Invitation::firstOrCreate(['project_id' => $job->id, 'freelancer_id' => $freelancer->id], ['message' => $message]);
            }
        }

        $mehran = $user('mehran');
        $ayesha = $user('ayesha');
        if ($mehran && $ayesha && ! $mehran->hasSavedFreelancer($ayesha)) {
            $mehran->savedFreelancers()->attach($ayesha->id, ['created_at' => now()]);
        }

        // An offer waiting for ali, and a contract already started with sana.
        $offer = $this->offer('ali', 'Build a bilingual (Sindhi/English) e-commerce website for handicrafts', [
            ['Design and product pages', 40000, 14], ['Cart, checkout and the Sindhi/English switch', 50000, 35], ['Launch and handover', 25000, 45],
        ]);
        if ($offer) {
            Notify::offerReceived($offer->load(['project.client.clientProfile', 'freelancer']));
        }
        $title = 'Product photography for Ajrak and Rilli collection';
        $contract = $this->offer('sana', $title, [
            ['Shoot the Ajrak collection', 16000, 5], ['Shoot the Rilli collection and edit all photos', 16000, 10],
        ])?->startContract() ?? Contract::where('title', $title)->whereHas('freelancer', fn ($q) => $q->where('email', 'sana@demo.test'))->first();
        // Also when the contract came from an earlier run of this seeder, before the chat existed
        if ($contract?->isActive() && ! Message::whereNotNull('user_id')->whereHas('conversation', fn ($q) => $q->where('contract_id', $contract->id))->exists()) {
            $this->workspace($contract);
        }
    }

    /** Sana's contract a few days in: a short chat and the first milestone waiting for mehran's review. */
    private function workspace(Contract $contract): void
    {
        $contract->forceFill(['start_date' => today()->subDays(3)])->save();
        $contract->load(['client.clientProfile', 'freelancer', 'milestones']);
        [$client, $freelancer] = [$contract->client, $contract->freelancer];
        Notify::offerAccepted($contract);

        $chat = Conversation::forContract($contract);
        $chat->send($client, 'Assalam o Alaikum Sana, welcome aboard! Our team will bring the Ajrak pieces to your studio tomorrow morning.');
        $chat->send($freelancer, 'Walaikum Assalam! Thank you. I will shoot them on a plain background in daylight and share a few test photos first.');
        $chat->send($client, 'Perfect. Please keep the colours true to the fabric, our customers notice that.');

        $first = $contract->milestones->sortBy('position')->first();
        $first->forceFill([
            'status' => Milestone::SUBMITTED, 'submitted_at' => now(),
            'submission_note' => "All 24 Ajrak pieces are shot and edited: front, back and a close-up of the print for each.\nThe photos are in the shared folder we agreed on. Please check the colours and let me know if any need changes.",
        ])->save();
        $contract->record('submitted', $freelancer, ['title' => $first->title]);
        $chat->note("“{$first->title}” was submitted for review.");
        Notify::milestoneSubmitted($first->setRelation('contract', $contract));

        $message = $chat->send($freelancer, 'I have submitted the Ajrak photos for your review. Have a look when you get a moment.');
        Notify::newMessage($message->setRelation('sender', $freelancer), $chat);
    }

    /** @param array<int, array{0: string, 1: int, 2: int}> $milestones title, amount, days from today */
    private function offer(string $who, string $title, array $milestones): ?Offer
    {
        $proposal = Proposal::whereHas('freelancer', fn ($q) => $q->where('email', "{$who}@demo.test"))
            ->whereHas('project', fn ($q) => $q->where('title', $title))->with('project')->first();
        if (! $proposal || $proposal->offers()->exists()) {
            return null;
        }

        $offer = $proposal->project->offers()->make([
            'title' => $proposal->project->title, 'budget_type' => 'fixed', 'currency' => $proposal->currency,
            'amount' => array_sum(array_column($milestones, 1)), 'start_date' => today()->addDays(3),
            'end_date' => today()->addDays(max(array_column($milestones, 2))),
            'scope' => 'The work described in the project post and in your proposal. We agree on any change in writing before it starts.',
            'message' => 'Thank you for your proposal. Here are the terms, with the work split into milestones.',
            'milestones' => array_map(fn ($m) => ['title' => $m[0], 'amount' => $m[1], 'due_on' => today()->addDays($m[2])->toDateString()], $milestones),
        ]);
        $offer->proposal()->associate($proposal);
        $offer->freelancer_id = $proposal->user_id;
        $offer->save();

        return $offer;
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
