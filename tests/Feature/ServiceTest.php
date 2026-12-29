<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Contract;
use App\Models\Conversation;
use App\Models\Invitation;
use App\Models\Milestone;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Review;
use App\Models\Service;
use App\Models\User;
use App\Services\FreelancerFacts;
use App\Services\ProfileStrength;
use App\Support\Site;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Files;
use Tests\TestCase;

/** Services with packages, orders, and what finished work adds to a freelancer's profile. */
class ServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    private function form(array $changes = []): array
    {
        return $changes + [
            'title' => 'I will design a logo for your shop', 'category' => 'dev', 'skills' => ['Laravel', 'Logo Design'], 'currency' => 'PKR',
            'description' => '<p>'.str_repeat('A clean logo that works on signs and phones. ', 4).'</p><script>alert(1)</script>',
            'packages' => [
                ['name' => 'Basic', 'description' => 'One logo idea', 'price' => '5000', 'days' => '3', 'revisions' => '1', 'features' => [0]],
                ['name' => 'Premium', 'description' => 'Three ideas and all files', 'price' => '12000', 'days' => '7', 'revisions' => '', 'features' => [0, 1]],
            ],
            'features' => ['PNG file', 'Source file', 'In no package'],
            'needs' => 'The name of your shop', 'faqs' => [['question' => 'Do you make signs too?', 'answer' => 'Yes, ask me.']],
            'images' => [UploadedFile::fake()->image('one.png', 800, 600), UploadedFile::fake()->image('two.png', 600, 900)], 'order' => ['new:1', 'new:0'],
        ];
    }

    private function service(?User $freelancer = null, array $changes = []): Service
    {
        $freelancer ??= User::factory()->ready()->create(['first_name' => 'Sana']);
        $this->browser($freelancer)->postJson('/my-services', $this->form($changes))->assertOk();

        return $freelancer->services()->latest('id')->first();
    }

    /** An order of the first package, as the client sends it. */
    private function order(Service $service, User $client, array $changes = []): Project
    {
        $this->browser($client)->post("/services/{$service->slug}/order", $changes + ['package' => 0, 'brief' => 'My shop sells Ajrak. I like red and indigo colours.'])
            ->assertRedirect()->assertSessionHas('status');

        return $client->projects()->latest('id')->first();
    }

    private function bid(array $changes = []): array
    {
        return $changes + self::SIGNED + ['amount' => '5000', 'currency' => 'PKR', 'duration' => 'under_1_week', 'start_date' => today()->toDateString(), 'cover_letter' => str_repeat('I can do this. ', 5)];
    }

    /** A finished contract, with the client's stars when given. */
    private function job(User $freelancer, ?int $stars = null, ?User $client = null, ?Service $service = null): Contract
    {
        $client ??= User::factory()->client()->ready()->create();
        $project = Project::factory()->create(['user_id' => $client->id]);
        $project->forceFill(['status' => Project::HIRED, 'service_id' => $service?->id])->save();
        $terms = [
            'project_id' => $project->id, 'freelancer_id' => $freelancer->id, 'title' => $project->title, 'scope' => 'Work',
            'budget_type' => 'fixed', 'currency' => 'PKR', 'amount' => 5000, 'start_date' => today()->subDays(9),
        ];
        ($offer = new Offer)->forceFill($terms + ['status' => Offer::ACCEPTED])->save();
        ($contract = new Contract)->forceFill($terms + ['offer_id' => $offer->id, 'client_id' => $client->id, 'status' => Contract::COMPLETED])->save();
        if ($stars) {
            (new Review)->forceFill(['contract_id' => $contract->id, 'reviewer_id' => $client->id, 'reviewee_id' => $freelancer->id, 'rating' => $stars, 'comment' => "Stars: {$stars}"])->save();
        }

        return $contract;
    }

    public function test_a_freelancer_creates_and_edits_a_service(): void
    {
        $sana = User::factory()->ready()->create(['first_name' => 'Sana']);
        $this->browser($sana)->get('/my-services')->assertRedirect(route('freelancer.profile.edit').'#sec-services');
        $this->get('/profile/edit')->assertOk()->assertSee('Offer your first service');
        $this->get('/my-services/create')->assertOk()->assertSee('Packages and prices');
        $service = $this->service($sana);

        $this->assertSame([5000.0, 3, 'active', ['Laravel', 'Logo Design']], [(float) $service->price_from, $service->days_from, $service->status, $service->skills]);
        $this->assertSame(['PNG file', 'Source file'], $service->features, 'A line that is in no package is left out');
        $this->assertSame([1, null], array_column($service->packages, 'revisions'), 'Empty means unlimited');
        $this->assertStringNotContainsString('script', $service->description);
        $this->assertCount(2, $service->images);
        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($service->images[0]));
        $this->assertGreaterThan($width, $height, 'The second picture comes first');
        Storage::disk('public')->assertExists($service->thumbnail);

        // Everyone finds it on the profile, on its own page and, when there is one, in the list
        app(Site::class)->save(['services_page' => true]);
        $this->browser()->get('/services')->assertOk()->assertSee($service->title)->assertSee('Rs 5,000');
        $this->get($sana->profile_url)->assertOk()->assertSee($service->title);
        $this->get($service->url)->assertOk()->assertSee('Premium')->assertSee('Unlimited revisions')->assertSee('No platform fee')->assertSee('Do you make signs too?')
            ->assertDontSee($sana->email);

        // Edit: one saved picture stays, the other is replaced; its file goes
        [$first, $second] = $service->images;
        $this->browser($sana)->get("/my-services/{$service->id}/edit")->assertOk()->assertSee(basename($first));
        $this->putJson("/my-services/{$service->id}", $this->form(['title' => 'I will design a sign for your shop', 'images' => [UploadedFile::fake()->image('new.png', 500, 500)], 'order' => [basename($second), 'new:0', 'x.webp']]))
            ->assertOk()->assertJsonPath('redirect', $service->url);
        $this->assertSame(['I will design a sign for your shop', $second, 2], [$service->fresh()->title, $service->fresh()->images[0], count($service->fresh()->images)]);
        Storage::disk('public')->assertMissing($first);

        // Pause, resume, delete
        $this->post("/my-services/{$service->id}/toggle")->assertRedirect(route('freelancer.profile.edit').'#sec-services')->assertSessionHas('service_status');
        $this->get('/profile/edit')->assertSee('is paused. Clients cannot find or order it.')->assertSee('Go live');
        $this->get($service->url)->assertOk()->assertSee('This service is paused');
        $this->browser()->get($service->url)->assertRedirect($sana->profile_url);
        $this->assertSame([], $this->get('/services')->viewData('services')->items());
        $this->browser($sana)->post("/my-services/{$service->id}/toggle");
        $this->delete("/my-services/{$service->id}")->assertRedirect(route('freelancer.profile.edit').'#sec-services');
        $this->assertSame(0, Service::count());
        $this->assertSame([], Storage::disk('public')->allFiles('services'));
    }

    public function test_the_rules_of_a_service(): void
    {
        $sana = User::factory()->ready()->create();
        $wrong = [
            'title' => 'Logo', 'category' => 'nope', 'skills' => [], 'description' => 'Too short', 'order' => [], 'images' => [],
            'packages' => [['name' => '', 'description' => '', 'price' => '0', 'days' => '0', 'revisions' => '50']], 'faqs' => [['question' => 'And?', 'answer' => '']],
        ];
        $this->browser($sana)->postJson('/my-services', $this->form($wrong))->assertStatus(422)->assertJsonValidationErrors([
            'title', 'category', 'skills', 'description', 'order', 'packages.0.name', 'packages.0.description', 'packages.0.price', 'packages.0.days', 'packages.0.revisions', 'faqs.0.answer',
        ]);
        $this->postJson('/my-services', $this->form(['order' => ['another-file.webp']]))->assertStatus(422)->assertJsonValidationErrors('images');
        $this->postJson('/my-services', $this->form(['packages' => array_fill(0, 4, $this->form()['packages'][0])]))->assertStatus(422);

        // Only the owner, and only freelancers with a profile
        $service = $this->service($sana);
        $this->browser(User::factory()->ready()->create());
        $this->get("/my-services/{$service->id}/edit")->assertNotFound();
        $this->putJson("/my-services/{$service->id}", $this->form())->assertNotFound();
        $this->post("/my-services/{$service->id}/toggle")->assertNotFound();
        $this->delete("/my-services/{$service->id}")->assertNotFound();
        $this->browser(User::factory()->client()->ready()->create())->get('/my-services')->assertRedirect();
        $this->browser(User::factory()->create())->get('/my-services')->assertRedirect(route('freelancer.profile.create'));

        // No more than the limit
        config(['marketplace.limits.services' => 1]);
        $this->browser($sana)->postJson('/my-services', $this->form())->assertStatus(422);
        $this->get('/my-services/create')->assertRedirect(route('freelancer.profile.edit').'#sec-services')->assertSessionHas('error');
    }

    public function test_an_order_becomes_a_contract(): void
    {
        $service = $this->service();
        $sana = $service->user;
        $client = User::factory()->client()->ready()->create();
        $this->browser()->get("/services/{$service->slug}/order")->assertRedirect(route('login'));
        $this->browser($client)->get("/services/{$service->slug}/order?package=1")->assertOk()->assertSee('The name of your shop');
        $this->post("/services/{$service->slug}/order", ['package' => 5, 'brief' => 'Short'])->assertSessionHasErrors(['package', 'brief']);
        $project = $this->order($service, $client, ['files' => [Files::make('brief.pdf', 20)]]);

        $this->assertSame(["{$service->title} (Basic)", 5000.0, 3, $sana->id, 'Basic'], [$project->title, (float) $project->budget_min, $project->duration_days, $project->for_freelancer_id, $project->package['name']]);
        $this->assertCount(1, $project->attachments);
        $this->assertTrue($sana->notifications()->where('data->text', 'like', '%ordered%')->exists());
        $url = "/projects/{$project->slug}";
        $this->get($url)->assertOk()->assertSee('Waiting for Sana')->assertSee('Open to all freelancers');
        $this->get("{$url}/edit")->assertForbidden();
        $this->post("/services/{$service->slug}/order", ['package' => 0, 'brief' => str_repeat('Again please. ', 4)])->assertRedirect(route('projects.show', $project)); // not twice
        $this->assertSame(1, $client->projects()->count());

        // Private: other freelancers and visitors neither find it nor open it nor bid on it
        $other = User::factory()->ready()->create();
        $this->browser()->get($url)->assertNotFound();
        $this->browser($other)->get($url)->assertNotFound();
        $this->get('/find-work')->assertDontSee($project->title);
        $this->postJson("{$url}/proposal", $this->bid())->assertStatus(422);
        $this->get($client->profile_url)->assertDontSee($project->title);

        // The freelancer answers with a bid that is already filled in
        $this->browser($sana)->get('/proposals')->assertOk()->assertSee('Answer the order');
        $this->get($url)->assertOk()->assertSee('Take the order')->assertSee('Decline this order?')->assertSee('indigo colours');
        $this->get("{$url}/proposal")->assertOk()->assertSee('Thank you for your order')->assertSee('PNG file')->assertSee('value="under_1_week" selected', false);
        $this->postJson("{$url}/proposal", $this->bid())->assertOk();
        $this->browser($client)->get($url)->assertSee('Review Sana’s answer');
        $this->assertSame(0, Conversation::count(), 'The chat opens with the contract');

        $proposal = $sana->proposals()->sole();
        $this->get("{$url}/proposals")->assertOk()->assertSee('Accept bid')->assertDontSee('Invite freelancers');
        $this->post("/proposals/{$proposal->id}/accept", ['terms' => $proposal->fresh()->termsKey()] + self::SIGNED)->assertRedirect(route('contracts.show', Contract::sole()));
        $this->assertSame(today()->addDays(3)->toDateString(), Milestone::sole()->due_on->toDateString(), 'The delivery time of the package');
        $this->get($url)->assertOk()->assertSee('Ordered service');
    }

    public function test_a_declined_order_is_opened_to_everyone(): void
    {
        $service = $this->service();
        $client = User::factory()->client()->ready()->create();
        $project = $this->order($service, $client);
        $invitation = Invitation::sole();

        $this->browser($service->user)->post("/invitations/{$invitation->id}/decline")->assertSessionHasErrorsIn('decline', 'reason_code');
        $this->post("/invitations/{$invitation->id}/decline", ['reason_code' => 'other', 'reason' => 'I am away until Monday'])->assertRedirect('/proposals');
        $this->assertTrue($client->notifications()->where('data->text', 'like', '%away until Monday%')->exists());

        $other = User::factory()->ready()->create();
        $this->browser($other)->post("/projects/{$project->slug}/open")->assertRedirect();
        $this->assertTrue($project->fresh()->isReserved());
        $this->browser(User::factory()->client()->ready()->create())->post("/projects/{$project->slug}/open")->assertNotFound();
        $this->browser($client)->get("/projects/{$project->slug}")->assertSee('cannot take this order')->assertSee('I am away until Monday');
        $this->post("/projects/{$project->slug}/open")->assertSessionHas('status');

        $this->assertStringStartsNotWith('I will', $project->refresh()->title);
        $this->browser($other)->get('/find-work')->assertSee($project->title);
        $this->get("/projects/{$project->slug}")->assertOk()->assertSee('Submit a proposal')->assertSee('What the work must include')->assertDontSee('Ordered service');
        $this->postJson("/projects/{$project->slug}/proposal", $this->bid())->assertOk();
    }

    public function test_who_can_order(): void
    {
        $service = $this->service();
        $client = User::factory()->client()->ready()->create();
        $this->browser(User::factory()->client()->create())->get("/services/{$service->slug}/order")->assertRedirect(route('client.profile.edit'));
        $this->browser(User::factory()->ready()->create())->get("/services/{$service->slug}/order")->assertRedirect();
        $this->get($service->url)->assertSee('Only client accounts can order');

        $service->user->freelancerProfile->forceFill(['availability' => 'unavailable'])->save();
        $this->browser($client)->get($service->url)->assertDontSee('Continue (');
        $this->post("/services/{$service->slug}/order", ['package' => 0, 'brief' => str_repeat('Please help me. ', 4)])->assertRedirect($service->url)->assertSessionHas('error');
        $service->user->forceFill(['status' => 'suspended'])->save();
        $this->get($service->url)->assertNotFound();
        $this->get('/services')->assertDontSee($service->title);
    }

    public function test_searching_services(): void
    {
        app(Site::class)->save(['services_page' => true]);
        $sana = User::factory()->ready()->create(['first_name' => 'Sana', 'country_code' => 'PK']);
        $cheap = $this->service($sana);
        $slow = $this->service($sana, ['title' => 'I will build your online store', 'currency' => 'USD', 'packages' => [['name' => 'Shop', 'description' => 'A full store', 'price' => '400', 'days' => '30', 'revisions' => '2']], 'features' => []]);
        $found = fn (string $query) => collect($this->browser()->get("/services?{$query}")->assertOk()->viewData('services')->items())->pluck('id')->all();

        $this->assertSame([$slow->id], $found('q=online+store'));
        $this->assertSame([$cheap->id], $found('days=7'));
        $this->assertSame([$cheap->id, $slow->id], $found('sort=price_low'));
        $this->assertSame([], $found('country=GB'));
        $this->assertCount(2, $found('cat=dev&country=PK'));
        $this->job($sana, 5, service: $slow);
        $this->assertSame($slow->id, $found('sort=best')[0], 'Ordered and liked services come first');
        $this->browser()->get($slow->url)->assertSee('What clients say about this service')->assertSee('Stars: 5');
        $this->get($cheap->url)->assertDontSee('What clients say about this service');
    }

    public function test_finished_jobs_and_ratings_show_on_cards_and_profiles(): void
    {
        [$new, $good, $best] = [User::factory()->ready()->create(), User::factory()->ready()->create(), User::factory()->ready()->create()];
        $client = User::factory()->client()->ready()->create();
        array_map(fn ($stars) => $this->job($best, $stars, $client), [5, 5, 4]);
        $this->job($good, 3);
        $this->job($good);

        $found = fn (string $query = '') => collect($this->browser()->get("/find-talent?{$query}")->assertOk()->viewData('profiles')->items())->pluck('user_id')->all();
        $this->assertSame([$best->id], $found('rating=4.5'));
        $this->get('/find-talent?rating=4.5')->assertSee('Rated 4.5 and up');
        $this->assertSame([$best->id, $good->id], $found('rating=3&sort=rating'));
        $this->assertSame([$best->id, $good->id, $new->id], $found('sort=jobs'));
        $this->assertCount(3, $found('rating=9')); // an unknown value is ignored
        $this->get('/find-talent')->assertSee('Top rated')->assertSee('New freelancer');

        $this->get($best->profile_url)->assertOk()->assertSee('4.7 out of 5')->assertSee('Jobs completed')->assertSee('hired again')->assertSee('Top rated');
        $this->get($new->profile_url)->assertOk()->assertSee('New freelancer')->assertDontSee('completed')->assertDontSee('Employment history');
        $facts = app(FreelancerFacts::class)->for($best);
        $this->assertSame([3, 3, 1, null], [$facts['completed'], $facts['reviews'], $facts['returning'], $facts['onTime']]);

        $strength = app(ProfileStrength::class);
        $done = fn (User $user) => collect($strength->for($user->freelancerProfile)['tasks'])->firstWhere('key', 'jobs')['done'];
        $this->assertSame([true, false], [$done($best), $done($new)]);
        $this->assertSame(100, array_sum(array_column(config('marketplace.strength'), 'points')));
    }

    public function test_the_home_page_shows_top_rated_freelancers(): void
    {
        $people = User::factory()->ready()->count(4)->create();
        $this->browser()->get('/')->assertOk()->assertSee('Meet our freelancers')->assertDontSee('Top rated freelancers');
        foreach ([4, 5, 5] as $i => $stars) {
            $this->job($people[$i], $stars);
        }
        $home = $this->get('/')->assertOk()->assertSee('Top rated freelancers');
        $this->assertSame([$people[2]->id, $people[1]->id, $people[0]->id], $home->viewData('topTalent')->pluck('user_id')->all(), 'Without the one who has no reviews');
    }

    public function test_work_on_time(): void
    {
        $sana = User::factory()->ready()->create();
        foreach ([[-5, -6], [-5, -5], [-5, -5], [-5, -2]] as $i => [$due, $sent]) {
            (new Milestone)->forceFill([
                'contract_id' => $this->job($sana)->id, 'title' => "Step {$i}", 'amount' => 100, 'position' => 1, 'status' => Milestone::APPROVED,
                'due_on' => today()->addDays($due), 'submitted_at' => now()->addDays($sent), 'approved_at' => now(),
            ])->save();
        }
        $this->assertSame(75, app(FreelancerFacts::class)->for($sana)['onTime']);
        $this->browser()->get($sana->profile_url)->assertSee('75%')->assertSee('Work delivered on time');
    }

    public function test_an_admin_removes_and_restores_a_service(): void
    {
        $service = $this->service();
        $admin = Admin::create(['name' => 'Mod', 'email' => 'mod@example.com', 'password' => 'password1', 'role' => 'moderator']);
        $this->browser()->actingAs($admin, 'admin');
        $this->get('/admin/services?q=logo')->assertOk()->assertSee($service->title);
        $this->get("/admin/services/{$service->id}")->assertOk()->assertSee('Remove this service');
        $this->post("/admin/services/{$service->id}/remove", ['reason' => 'This is not allowed here'])->assertSessionHas('status');

        $this->browser()->get($service->url)->assertNotFound();
        $this->browser($service->user)->get('/profile/edit')->assertOk()->assertSee('This is not allowed here');
        $this->get("/my-services/{$service->id}/edit")->assertRedirect(route('freelancer.profile.edit').'#sec-services');
        $this->putJson("/my-services/{$service->id}", $this->form())->assertForbidden();
        $this->post("/my-services/{$service->id}/toggle")->assertNotFound();
        $this->browser()->actingAs($admin, 'admin')->post("/admin/services/{$service->id}/restore")->assertSessionHas('status');
        $this->browser()->get($service->url)->assertOk();
    }
}
