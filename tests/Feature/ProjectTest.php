<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Country;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    private function form(array $changes = []): array
    {
        return $changes + [
            'title' => '  Logo for   a bakery ', 'category' => 'dev', 'skills' => ['PHP', 'Cake Drawing'],
            'size' => 'small', 'duration' => '1_to_3_months', 'experience_level' => 'expert', 'commitment' => 'full_time', 'talent_scope' => 'pakistan',
            'budget_type' => 'fixed', 'currency' => 'PKR', 'budget_min' => '35000', 'budget_max' => '99',
            'description' => str_repeat('We need a friendly logo. ', 4), 'screening_question' => 'Share a similar logo',
        ];
    }

    private function client(): User
    {
        return User::factory()->client()->ready()->create();
    }

    /** Titles on the "Find Work" page, in order. */
    private function found(string $query = ''): array
    {
        return $this->get('/find-work?'.$query)->assertOk()->viewData('projects')->pluck('title')->all();
    }

    public function test_the_project_length_can_be_set_in_days(): void
    {
        $client = $this->client();
        $this->actingAs($client)->get('/post-project')->assertSee('Set the number of days yourself');
        $this->postJson('/projects', $this->form(['duration' => 'custom']))->assertStatus(422)->assertJsonValidationErrorFor('duration_days');
        $this->postJson('/projects', $this->form(['duration' => 'custom', 'duration_days' => '800']))->assertJsonValidationErrorFor('duration_days');
        $this->postJson('/projects', $this->form(['duration' => 'custom', 'duration_days' => '45']))->assertOk();

        // The days are shown, and the project is in the matching range of the "Project length" filter
        $project = $client->projects()->sole();
        $this->assertSame(['1_to_3_months', 45, '45 days'], [$project->duration, $project->duration_days, $project->duration_label]);
        $this->get("/projects/{$project->slug}")->assertSee('45 days');
        $this->assertSame([$project->title], $this->found('duration=1_to_3_months'));
        $this->assertSame([], $this->found('duration=under_1_month'));

        // Editing shows the days again; choosing a range clears them
        $this->get("/projects/{$project->slug}/edit")->assertSee('value="45"', false);
        $this->putJson("/projects/{$project->slug}", $this->form(['duration' => 'under_1_month', 'duration_days' => '45']))->assertOk();
        $this->assertSame(['under_1_month', null], [$project->fresh()->duration, $project->fresh()->duration_days]);
    }

    public function test_a_client_posts_a_project(): void
    {
        Storage::fake('local');
        $client = $this->client();
        $this->actingAs($client)->get('/post-project')->assertOk();
        $this->postJson('/projects', $this->form(['files' => [UploadedFile::fake()->create('Brief.pdf', 200)]]))
            ->assertOk()->assertJsonPath('redirect', route('dashboard'));

        $project = $client->projects()->sole();
        $this->assertSame('Logo for a bakery', $project->title);
        $this->assertStringStartsWith('logo-for-a-bakery-', $project->slug);
        $this->assertSame(['Rs 35,000', null, 'open'], [$project->budget_label, $project->budget_max, $project->status]);
        $this->assertSame(['PHP', 'Cake Drawing'], $project->skills->pluck('name')->all());
        $this->assertFalse(Skill::firstWhere('name', 'Cake Drawing')->is_approved);
        Storage::disk('local')->assertExists($project->attachments[0]->path);

        $this->assertSame('pakistan', $project->talent_scope);
        $project->update(['talent_scope' => 'worldwide']);

        $this->get('/dashboard')->assertSee('Logo for a bakery')->assertSee('Your project is live');
        $this->browser()->get("/projects/{$project->slug}")->assertOk()
            ->assertSee('Logo for a bakery')->assertSee('Share a similar logo')->assertDontSee($client->email)->assertDontSee($client->phone);
        $this->get($client->profile_url)->assertSee('Logo for a bakery');
        $this->get('/')->assertSee('Logo for a bakery');
    }

    public function test_bad_input_is_refused(): void
    {
        $this->actingAs($this->client());
        $bad = [
            'title' => ['title' => 'Hi'],
            'category' => ['category' => 'nope'],
            'skills' => ['skills' => []],
            'skills.1' => ['skills' => ['PHP', 'php']],
            'budget_min' => ['budget_min' => '0'],
            'budget_max' => ['budget_type' => 'hourly', 'budget_min' => '20', 'budget_max' => '10'],
            'currency' => ['currency' => 'INR'],
            'size' => ['size' => 'huge'],
            'description' => ['description' => 'Too short'],
            'files.0' => ['files' => [UploadedFile::fake()->create('virus.exe', 10)]],
            'files' => ['files' => array_fill(0, 6, UploadedFile::fake()->create('a.pdf', 10))],
        ];
        foreach ($bad as $field => $changes) {
            $this->postJson('/projects', $this->form($changes))->assertStatus(422)->assertJsonValidationErrorFor($field);
        }
        $this->postJson('/projects', $this->form(['budget_type' => 'hourly', 'budget_min' => '20', 'budget_max' => '']))->assertJsonValidationErrorFor('budget_max');
        $this->postJson('/projects', $this->form(['skills' => array_map(fn ($i) => "Skill {$i}", range(1, 11))]))->assertJsonValidationErrorFor('skills');
        $this->postJson('/projects', $this->form(['files' => [UploadedFile::fake()->create('a.zip', 15000), UploadedFile::fake()->create('b.zip', 15000)]]))->assertJsonValidationErrorFor('files');
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_only_clients_with_a_profile_can_post(): void
    {
        $this->get('/post-project')->assertRedirect('/login');
        $this->browser(User::factory()->ready()->create())->get('/post-project')->assertRedirect('/dashboard');
        $this->postJson('/projects', $this->form())->assertForbidden();

        $this->browser(User::factory()->client()->create())->get('/post-project')->assertRedirect('/company-profile');
        $this->postJson('/projects', $this->form())->assertForbidden();
        $this->assertDatabaseCount('projects', 0);
    }

    public function test_editing_a_project(): void
    {
        Storage::fake('local');
        $client = $this->client();
        $this->actingAs($client)->postJson('/projects', $this->form(['files' => [UploadedFile::fake()->create('old.pdf', 10), UploadedFile::fake()->create('keep.pdf', 10)]]));
        $project = $client->projects()->sole();
        [$old, $keep] = $project->attachments;

        // The category was hidden after posting; the project may keep it.
        Category::query()->update(['is_active' => false]);
        $this->get("/projects/{$project->slug}/edit")->assertOk()->assertSee('old.pdf')->assertSee('Web Dev');
        $this->putJson("/projects/{$project->slug}", $this->form([
            'title' => 'New title here', 'budget_type' => 'hourly', 'currency' => 'USD', 'budget_min' => '8', 'budget_max' => '15.5', 'skills' => ['MySQL'],
            'remove_files' => [$old->id], 'files' => [UploadedFile::fake()->create('new.docx', 10)],
        ]))->assertOk()->assertJsonPath('redirect', route('projects.show', $project->slug));

        $edited = $project->fresh();
        $this->assertSame(['New title here', $project->slug, '$8 – $15.50/hr'], [$edited->title, $edited->slug, $edited->budget_label]);
        $this->assertSame(['MySQL'], $edited->skills->pluck('name')->all());
        $this->assertSame(['keep.pdf', 'new.docx'], $edited->attachments->pluck('name')->all());
        Storage::disk('local')->assertMissing($old->path)->assertExists($keep->path);

        $this->putJson("/projects/{$project->slug}", $this->form(['files' => array_fill(0, 4, UploadedFile::fake()->create('x.pdf', 1))]))->assertJsonValidationErrorFor('files');
    }

    public function test_nobody_can_change_the_project_of_someone_else(): void
    {
        $project = Project::factory()->create();
        $mine = Project::factory()->create();
        $file = $project->attachments()->create(['name' => 'a.pdf', 'path' => 'project-files/a.pdf', 'size' => 1]);
        $this->browser($mine->client)->get("/projects/{$project->slug}/edit")->assertNotFound();
        $this->putJson("/projects/{$project->slug}", $this->form())->assertNotFound();
        $this->post("/projects/{$project->slug}/close")->assertNotFound();
        // A file id of another project in my own form does nothing.
        $this->putJson("/projects/{$mine->slug}", $this->form(['remove_files' => [$file->id]]))->assertOk();
        $this->assertModelExists($file);
        $this->assertTrue($project->fresh()->isOpen());
    }

    public function test_closing_and_reopening(): void
    {
        $project = Project::factory()->create();
        $this->browser($project->client)->post("/projects/{$project->slug}/close")->assertSessionHas('status');
        $this->assertSame([], $this->found());
        $this->get('/dashboard?tab=closed')->assertSee($project->title);

        $this->browser(User::factory()->ready()->create())->get("/projects/{$project->slug}")->assertOk()->assertSee('no longer accepting proposals')->assertDontSee('Submit a proposal');
        $this->browser($project->client)->post("/projects/{$project->slug}/reopen");
        $this->assertSame([$project->title], $this->found());
    }

    public function test_projects_of_suspended_clients_are_hidden(): void
    {
        $project = Project::factory()->create();
        $project->client->forceFill(['status' => 'suspended'])->save();
        $this->assertSame([], $this->found());
        $this->get("/projects/{$project->slug}")->assertNotFound();
        $this->get('/')->assertDontSee($project->title);
    }

    public function test_search_and_filters(): void
    {
        Country::insert([['code' => 'AE', 'name' => 'United Arab Emirates', 'dial' => '+971'], ['code' => 'AF', 'name' => 'Afghanistan', 'dial' => '+93']]);
        $design = Category::create(['slug' => 'design', 'name' => 'Design', 'icon' => 'bi-palette', 'sort_order' => 2]);
        $uk = User::factory()->client()->ready()->create(['country_code' => 'GB']);
        Project::factory()->skills(['Laravel'])->create(['title' => 'Shop website', 'created_at' => now()->subHours(3)]);
        Project::factory()->hourly(10, 20)->create(['title' => 'Monthly design', 'category_id' => $design->id, 'experience_level' => 'expert', 'created_at' => now()->subHours(2)]);
        Project::factory()->create(['title' => 'School 100% poster', 'user_id' => $uk->id, 'currency' => 'USD', 'budget_min' => 1200, 'duration' => 'over_6_months', 'created_at' => now()->subHour()]);

        $this->assertSame(['School 100% poster', 'Monthly design', 'Shop website'], $this->found());
        foreach ([
            'q=laravel' => ['Shop website'],
            'q=website+laravel' => ['Shop website'],
            'q=website+design' => [],
            'q=100%25' => ['School 100% poster'],
            'cat=design' => ['Monthly design'],
            'type[]=hourly' => ['Monthly design'],
            'level[]=expert&level[]=intermediate' => ['Monthly design'],
            'duration[]=over_6_months' => ['School 100% poster'],
            'country=GB' => ['School 100% poster'],
            'type[]=fixed&country=PK' => ['Shop website'],
            'type[]=nonsense&q[]=x&cat[]=y&page=1' => ['School 100% poster', 'Monthly design', 'Shop website'], // ignored
        ] as $query => $titles) {
            $this->assertSame($titles, $this->found($query), $query);
        }

        // The numbers next to the filters count projects (a client can have several) with the other filters in use
        $numbers = fn (string $query = '') => $this->get('/find-work?'.$query)->assertOk()->viewData('found');
        Project::factory()->create(['user_id' => $uk->id]);
        Project::factory()->create(['user_id' => $uk->id, 'status' => Project::CLOSED]);
        $this->assertSame(['' => 4, 'dev' => 3, 'design' => 1], $numbers()['cat']);
        $this->assertEquals(['PK' => 2, 'GB' => 2], $numbers()['country']);
        $this->assertSame(['' => 1, 'dev' => 0, 'design' => 1], $numbers('type[]=hourly&cat=dev')['cat']);
        $this->assertSame([], $numbers('type[]=hourly&cat=dev')['country']);
        $this->get('/find-work')->assertSeeInOrder(['Any country', 'Projects found from', 'Pakistan', 'United Kingdom', 'Other countries', 'Afghanistan']);
    }

    public function test_budget_filter_compares_currencies(): void
    {
        config(['marketplace.currencies.USD.pkr' => 280, 'marketplace.currencies.EUR.pkr' => 300]);
        foreach ([['PKR', 27999], ['PKR', 28000], ['USD', 499], ['USD', 500], ['EUR', 933], ['EUR', 934]] as $i => [$currency, $amount]) {
            Project::factory()->create(['title' => "{$currency} {$amount}", 'currency' => $currency, 'budget_min' => $amount, 'created_at' => now()->subMinutes($i)]);
        }
        Project::factory()->hourly(50, 60)->create();

        $this->assertSame(['PKR 27999'], $this->found('budget[]=under-100'));
        $this->assertSame(['PKR 28000', 'USD 499'], $this->found('budget[]=100-500'));
        $this->assertSame(['USD 500', 'EUR 933'], $this->found('budget[]=500-1000'));
        $this->assertSame(['PKR 27999', 'EUR 934'], $this->found('budget[]=under-100&budget[]=over-1000'));
    }

    public function test_best_matches_come_first_for_freelancers(): void
    {
        $other = Category::create(['slug' => 'other', 'name' => 'Other', 'icon' => 'bi-grid', 'sort_order' => 2]);
        $make = fn (string $title, array $skills, array $with = []) => Project::factory()->skills($skills)->create($with + ['title' => $title, 'category_id' => $other->id]);
        $make('Two skills', ['PHP', 'MySQL'], ['created_at' => now()->subDays(3)]);
        $make('My category and a skill', ['PHP'], ['category_id' => Category::firstWhere('slug', 'dev')->id, 'created_at' => now()->subDays(9)]);
        $make('Newest', ['Cooking']);
        Project::firstWhere('title', 'Two skills')->forceFill(['is_featured' => true])->save();

        $user = User::factory()->ready()->create(['country_code' => 'GB']);
        $user->freelancerProfile->update(['category_id' => Category::firstWhere('slug', 'dev')->id]);
        $user->freelancerProfile->syncSkillNames(['PHP', 'MySQL', 'Laravel']);

        $this->assertSame('Two skills', $this->found()[0], 'Guests see featured projects first');
        $this->browser($user);
        $this->assertSame(['My category and a skill', 'Two skills', 'Newest'], $this->found());
        $this->assertSame('My category and a skill', last($this->found('sort=recent')));
        $this->get('/dashboard')->assertOk()->assertSee('My category and a skill');
    }

    public function test_pakistan_only_projects_are_shown_to_freelancers_in_pakistan(): void
    {
        $client = User::factory()->client()->ready()->create();
        $world = Project::factory()->create(['user_id' => $client->id, 'title' => 'Worldwide work']);
        $local = Project::factory()->create(['user_id' => $client->id, 'title' => 'Local work', 'talent_scope' => 'pakistan']);
        [$ali, $tom] = [User::factory()->ready()->create(), User::factory()->ready()->create(['country_code' => 'GB'])];
        foreach ([$ali, $tom] as $freelancer) {
            $freelancer->savedProjects()->attach([$world->id, $local->id], ['created_at' => now()]);
        }
        $pages = ['/', '/find-work', "/clients/{$client->slug}", "/projects/{$world->slug}"];
        $own = ['/dashboard', '/saved'];

        // A freelancer in Pakistan sees it everywhere and can filter on it
        $this->browser($ali);
        foreach ([...$pages, ...$own] as $page) {
            $this->get($page)->assertOk()->assertSee('Local work');
        }
        $this->get("/projects/{$local->slug}")->assertOk()->assertSee('Submit a proposal');
        $this->get("/projects/{$local->slug}/proposal")->assertOk();
        $this->assertSame(['Local work'], $this->found('talent[]=pakistan'));
        $this->get('/find-work')->assertSee('Open to talent from')->assertViewHas('found', fn ($found) => $found['cat'][''] === 2 && $found['country'] === ['PK' => 2]);

        // Freelancers elsewhere, visitors and other clients do not
        $other = User::factory()->client()->ready()->create();
        foreach ([[$tom, [...$pages, ...$own]], [null, $pages], [$other, $pages]] as [$viewer, $addresses]) {
            $this->browser($viewer);
            foreach ($addresses as $page) {
                $this->get($page)->assertOk()->assertDontSee('Local work');
            }
            $this->assertSame(['Worldwide work'], $this->found('talent[]=pakistan'));
            $this->get('/find-work')->assertDontSee('Open to talent from')->assertViewHas('found', fn ($found) => $found['cat'][''] === 1);
            $this->get("/projects/{$local->slug}")->assertRedirect($viewer ? '/find-work' : '/login')->assertSessionHas('status');
        }
        $this->get('/sitemap.xml')->assertSee($world->slug)->assertDontSee($local->slug);

        // Not by a direct address either
        $this->browser($tom)->get("/projects/{$local->slug}/proposal")->assertRedirect("/projects/{$local->slug}");
        $this->putJson("/projects/{$local->slug}/save")->assertNotFound();

        // The client who posted it sees it like any other project
        $this->browser($client);
        foreach (['/dashboard', '/find-work', "/clients/{$client->slug}", "/projects/{$local->slug}"] as $page) {
            $this->get($page)->assertOk()->assertSee('Local work');
        }
    }

    public function test_a_bid_from_before_the_project_became_pakistan_only_stays_valid(): void
    {
        $tom = User::factory()->ready()->create(['country_code' => 'GB']);
        $project = Project::factory()->create();
        $proposal = Proposal::factory()->create(['project_id' => $project->id, 'user_id' => $tom->id]);
        $project->update(['talent_scope' => 'pakistan']);

        $this->browser($tom)->get("/projects/{$project->slug}")->assertOk()->assertSee('View your proposal');
        $this->get("/proposals/{$proposal->id}")->assertOk();
        $this->assertSame([], $this->found());
        $this->browser($project->client)->post("/proposals/{$proposal->id}/accept", self::SIGNED + ['terms' => $proposal->fresh()->termsKey()])->assertSessionHasNoErrors();
        $this->assertTrue($project->fresh()->isHired());
    }

    public function test_saving_projects(): void
    {
        $project = Project::factory()->create();
        $user = User::factory()->ready()->create();
        $this->browser($user)->putJson("/projects/{$project->slug}/save")->assertNoContent();
        $this->putJson("/projects/{$project->slug}/save")->assertNoContent();
        $this->assertDatabaseCount('saved_projects', 1);
        $this->get('/saved')->assertOk()->assertSee($project->title);

        $this->browser($project->client)->putJson("/projects/{$project->slug}/save")->assertForbidden();
        $this->get('/dashboard')->assertOk();

        $this->browser($user)->deleteJson("/projects/{$project->slug}/save")->assertNoContent();
        $this->browser($user)->get('/saved')->assertDontSee($project->title);
    }

    public function test_attachments_need_a_login_and_are_always_downloads(): void
    {
        Storage::fake('local')->put('project-files/a', '<script>alert(1)</script>');
        $project = Project::factory()->create();
        $file = $project->attachments()->create(['name' => 'ہدایات.txt', 'path' => 'project-files/a', 'size' => 5]);
        $url = "/project-files/{$file->id}";

        $this->get($url)->assertRedirect('/login');
        $user = User::factory()->ready()->create();
        $answer = $this->browser($user)->get($url)->assertOk()->assertHeader('Content-Type', 'application/octet-stream')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment', $answer->headers->get('Content-Disposition'));

        $project->forceFill(['status' => 'removed'])->save();
        $this->browser($user)->get($url)->assertNotFound();
        $this->browser()->get($url)->assertNotFound();
        $this->browser($project->client)->get($url)->assertOk();
    }

    public function test_applying_asks_guests_to_log_in_and_brings_them_back(): void
    {
        $project = Project::factory()->create();
        $user = User::factory()->ready()->create();
        $this->get("/projects/{$project->slug}")->assertSee('Log in to apply');
        $this->get("/projects/{$project->slug}/proposal")->assertRedirect('/login');
        $this->post('/login', ['login' => $user->email, 'password' => 'secret123'])->assertRedirect("/projects/{$project->slug}/proposal");
    }
}
