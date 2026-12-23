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
use App\Models\Review;
use App\Models\User;
use App\Services\ProfileStrength;
use App\Support\Notify;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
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
        $this->finishedJobs($strength);
        $this->services();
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

    /** Proposals, invitations and one contract under way, so the hiring screens have something in them. */
    private function hiring(): void
    {
        $user = fn (string $id) => User::where('email', "{$id}@demo.test")->first();
        $project = fn (string $title) => Project::where('title', $title)->first();
        $letter = 'Assalam o Alaikum! I have done very similar work before and can share examples. I will send progress every few days, '
            .'ask questions early and keep the scope clear, so there are no surprises at the end.';

        $milestones = [ // title, amount, days from today; the others are paid once, at the end
            'ali' => [['Design and product pages', 40000, 14], ['Cart, checkout and the Sindhi/English switch', 50000, 35], ['Launch and handover', 25000, 45]],
            'sana' => [['Shoot the Ajrak collection', 16000, 5], ['Shoot the Rilli collection and edit all photos', 16000, 10]],
        ];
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
                'milestones' => isset($milestones[$who])
                    ? array_map(fn ($m) => ['title' => $m[0], 'amount' => $m[1], 'due_on' => today()->addDays($m[2])->toDateString()], $milestones[$who]) : null,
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

        // Mehran accepted sana's bid.
        $title = 'Product photography for Ajrak and Rilli collection';
        $contract = $this->hire('sana', $title) ?? Contract::where('title', $title)->whereHas('freelancer', fn ($q) => $q->where('email', 'sana@demo.test'))->first();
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
        Notify::proposalAccepted($contract);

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

    /** The client accepts this freelancer's bid, unless that happened before. */
    private function hire(string $who, string $title): ?Contract
    {
        $proposal = Proposal::whereHas('freelancer', fn ($q) => $q->where('email', "{$who}@demo.test"))
            ->whereHas('project', fn ($q) => $q->where('title', $title))->with(['project.client.clientProfile', 'freelancer'])->first();
        if (! $proposal || $proposal->offers()->exists()) {
            return null;
        }
        $offer = $proposal->toOffer();
        $offer->save();

        return $offer->setRelation('project', $proposal->project)->setRelation('freelancer', $proposal->freelancer)->startContract($proposal->project->client);
    }

    /** Work that ended well, so profiles, "Top rated" and the rating filter have something to show. */
    private function finishedJobs(ProfileStrength $strength): void
    {
        $jobs = [ // freelancer, client, title, amount in rupees, weeks ago, on time, stars, comment
            ['ali', 'gulfmart', 'Online catalogue for a grocery wholesaler', 85000, 30, true, 5, 'Ali understood what we needed after one call. The catalogue is fast, and our staff can update it without help.'],
            ['ali', 'brightlearn', 'Student portal with fee vouchers', 140000, 21, true, 5, 'Clear updates every week and clean work. He also trained our accountant to use it.'],
            ['ali', 'gulfmart', 'Delivery tracking for the catalogue', 60000, 12, true, 5, 'Our second project with Ali, and again it was done on time.'],
            ['ali', 'sef', 'Survey website for district offices', 48000, 6, false, 4, 'Good result. It took a few days longer than planned, but he told us early.'],
            ['sana', 'individual', 'Logo and packaging for a honey brand', 28000, 18, true, 5, 'Beautiful work. The jars look like they belong in a big store.'],
            ['sana', 'sjp', 'Event photos and social media posts', 35000, 10, true, 5, 'Very professional on the day, and the edited photos came the next morning.'],
            ['sana', 'individual', 'Menu design for a tea house', 12000, 4, true, 4, 'Nice design, and quick with the changes I asked for.'],
            ['ayesha', 'brightlearn', 'Quiz app for grade 8 science', 95000, 15, true, 5, 'The children love it. Ayesha tested everything with us before the launch.'],
            ['ayesha', 'sef', 'Bug fixes for a teacher attendance app', 30000, 8, true, 4, 'Fixed all the points on our list.'],
            ['zainab', 'gulfmart', 'Monthly sales dashboard', 45000, 9, true, 5, 'Now we can see which products sell in which area. Very useful.'],
        ];
        foreach ($jobs as [$who, $by, $title, $amount, $weeks, $onTime, $stars, $comment]) {
            $freelancer = User::where('email', "{$who}@demo.test")->first();
            $client = User::where('email', "{$by}@demo.test")->first();
            if (! $freelancer?->freelancerProfile || ! $client || $client->projects()->where('title', $title)->exists()) {
                continue;
            }
            [$start, $end] = [now()->subWeeks($weeks), now()->subWeeks($weeks - 3)];
            $project = $client->projects()->make([
                'category_id' => $freelancer->freelancerProfile->category_id, 'title' => $title, 'description' => "{$title}. Finished on iWork4Sindh.",
                'budget_type' => 'fixed', 'currency' => 'PKR', 'budget_min' => $amount, 'size' => 'small', 'duration' => 'under_1_month',
                'experience_level' => 'intermediate', 'commitment' => 'part_time', 'talent_scope' => 'worldwide',
            ]);
            $project->forceFill(['status' => Project::HIRED, 'created_at' => $start])->save();
            $terms = [
                'project_id' => $project->id, 'freelancer_id' => $freelancer->id, 'title' => $title, 'scope' => 'As described in the project.',
                'budget_type' => 'fixed', 'currency' => 'PKR', 'amount' => $amount, 'start_date' => $start, 'created_at' => $start,
            ];
            ($offer = new Offer)->forceFill($terms + ['status' => Offer::ACCEPTED, 'responded_at' => $start])->save();
            ($contract = new Contract)->forceFill($terms + ['offer_id' => $offer->id, 'client_id' => $client->id, 'status' => Contract::COMPLETED, 'ended_at' => $end])->save();
            $contract->milestones()->make(['position' => 1, 'title' => $title, 'amount' => $amount, 'due_on' => $onTime ? $end : $end->copy()->subDays(4)])
                ->forceFill(['status' => Milestone::APPROVED, 'submitted_at' => $end->copy()->subDay(), 'approved_at' => $end])->save();
            (new Review)->forceFill(['contract_id' => $contract->id, 'reviewer_id' => $client->id, 'reviewee_id' => $freelancer->id, 'rating' => $stars, 'comment' => $comment, 'created_at' => $end])->save();
            $strength->refresh($freelancer->freelancerProfile);
        }
    }

    private function services(): void
    {
        foreach ($this->data('demo_services') as $i => $item) {
            $freelancer = User::where('email', "{$item['freelancer']}@demo.test")->first();
            if (! $freelancer || $freelancer->services()->where('title', $item['title'])->exists()) {
                continue;
            }
            $service = $freelancer->services()->make(Arr::except($item, ['freelancer', 'category']) + [
                'price_from' => min(array_column($item['packages'], 'price')), 'days_from' => min(array_column($item['packages'], 'days')),
                'images' => array_map(fn (int $n) => $this->picture($i * 47 + $n * 25), [0, 1, 2]),
            ]);
            $service->category_id = Category::where('slug', $item['category'])->value('id');
            $service->save();
        }
    }

    /** A plain coloured picture. $hue: 0 to 360. */
    private function picture(int $hue): string
    {
        $image = imagecreatetruecolor(1200, 900);
        for ($y = 0; $y < 900; $y++) {
            $colour = array_map(fn (int $shift) => (int) (120 + 70 * sin(deg2rad($hue + $shift + $y / 12))), [0, 120, 240]);
            imageline($image, 0, $y, 1200, $y, imagecolorallocate($image, ...$colour));
        }
        foreach ([[900, 250, 520], [260, 700, 380], [620, 480, 160]] as [$x, $y, $size]) {
            imagefilledellipse($image, $x, $y, $size, $size, imagecolorallocatealpha($image, 255, 255, 255, 100));
        }
        ob_start();
        imagewebp($image, null, 80);
        Storage::disk('public')->put($path = 'services/'.Str::uuid().'.webp', (string) ob_get_clean());

        return $path;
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
