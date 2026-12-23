<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Country;
use App\Models\Invitation;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use Tests\TestCase;

/** Module 5: Find Talent, saved talent and invitations. */
class TalentTest extends TestCase
{
    private function freelancer(string $first, array $profile = [], array $user = []): User
    {
        $freelancer = User::factory()->ready()->create($user + ['first_name' => $first, 'last_name' => 'Test']);
        $freelancer->freelancerProfile->update($profile);

        return $freelancer;
    }

    /** First names on the "Find Talent" page, in order. */
    private function found(string $query = ''): array
    {
        return $this->get('/find-talent?'.$query)->assertOk()->viewData('profiles')->map(fn ($p) => $p->user->first_name)->all();
    }

    /** The numbers next to the filters, countries in the order of their codes. */
    private function numbers(string $query = ''): array
    {
        $found = $this->get('/find-talent?'.$query)->assertOk()->viewData('found');
        ksort($found['country']);

        return $found;
    }

    public function test_search_and_filters(): void
    {
        Country::insert([['code' => 'AE', 'name' => 'United Arab Emirates', 'dial' => '+971'], ['code' => 'AF', 'name' => 'Afghanistan', 'dial' => '+93']]);
        $design = Category::create(['slug' => 'design', 'name' => 'Design', 'icon' => 'bi-palette', 'sort_order' => 2]);
        $ali = $this->freelancer('Ali', ['hourly_rate' => 2000, 'rate_currency' => 'PKR', 'experience_level' => 'expert', 'category_id' => Category::firstWhere('slug', 'dev')->id]);
        $ali->freelancerProfile->syncSkillNames(['Vue']);
        $this->freelancer('Sana', ['hourly_rate' => 30, 'rate_currency' => 'USD', 'category_id' => $design->id, 'title' => 'Logo designer'], ['city' => 'Hyderabad']);
        $this->freelancer('Tom', ['hourly_rate' => 12, 'rate_currency' => 'EUR', 'availability' => 'unavailable'], ['country_code' => 'GB', 'city' => 'London']);
        $this->freelancer('Hidden')->forceFill(['status' => 'suspended'])->save();
        $this->freelancer('Unverified', [], ['email_verified_at' => null]);

        $this->assertEqualsCanonicalizing(['Ali', 'Sana', 'Tom'], $this->found());
        foreach ([
            'q=vue' => ['Ali'],
            'q=logo' => ['Sana'],
            'q=hyderabad' => ['Sana'],
            'q=tom' => ['Tom'],
            'cat=design' => ['Sana'],
            'country=GB' => ['Tom'],
            'level[]=expert' => ['Ali'],
            'rate[]=under-10' => ['Ali'],                        // Rs 2,000 is about $7
            'rate[]=over-25' => ['Sana'],
            'rate[]=10-25&rate[]=under-10' => ['Ali', 'Tom'],    // €12 is about $13
            'available=1&sort=rate_low' => ['Ali', 'Sana'],
            'sort=rate_low' => ['Ali', 'Tom', 'Sana'],
            'sort=rate_high' => ['Sana', 'Tom', 'Ali'],
            'level[]=nope&rate[]=x&sort=y' => ['Ali', 'Sana', 'Tom'], // ignored
        ] as $query => $names) {
            $found = $this->found($query);
            str_contains($query, 'sort=rate') ? $this->assertSame($names, $found, $query) : $this->assertEqualsCanonicalizing($names, $found, $query);
        }

        // The numbers next to the filters count with the other filters in use, and leave out hidden freelancers
        $this->assertSame(['cat' => ['' => 3, 'dev' => 1, 'design' => 1], 'country' => ['GB' => 1, 'PK' => 2]], $this->numbers()); // Tom has no category
        $this->assertSame(['cat' => ['' => 2, 'dev' => 1, 'design' => 1], 'country' => ['PK' => 1]], $this->numbers('country=PK&cat=dev'));
        $this->assertSame(['cat' => ['' => 1, 'dev' => 0, 'design' => 1], 'country' => ['PK' => 1]], $this->numbers('q=logo'));

        // Every country can be chosen, those with freelancers first; an unknown one is ignored
        $this->get('/find-talent')->assertSeeInOrder(['Any country', 'Freelancers found in', 'data-count="2"', 'Pakistan', 'data-count="1"', 'United Kingdom', 'Other countries', 'Afghanistan', 'United Arab Emirates'], false);
        $this->assertCount(3, $this->found('country=XX'));
        $this->get('/find-talent?country=AE')->assertSee('No freelancers found')->assertSee('Remove filter: United Arab Emirates');

        // A freelancer does not find themselves; guests see "Invite" as a sign-up link.
        $this->browser($ali);
        $this->assertNotContains('Ali', $this->found());
        $this->assertSame(2, $this->numbers()['cat']['']);
        $this->browser()->get('/find-talent')->assertSee('Post a project')->assertDontSee($ali->email);

        // The filters in use are buttons above the list; each one's address leaves only that filter out
        $page = $this->get('/find-talent?q=test&rate[]=under-10&rate[]=10-25&available=1&sort=rate_low')->assertOk();
        $this->assertSame(['Under $10/hr', '$10 – $25/hr', 'Available now'], array_column($page->viewData('active'), 'label'));
        parse_str(parse_url($page->viewData('active')[0]['url'], PHP_URL_QUERY), $rest);
        $this->assertEquals(['q' => 'test', 'rate' => ['10-25'], 'available' => '1', 'sort' => 'rate_low'], $rest);
    }

    public function test_a_client_saves_freelancers(): void
    {
        $client = User::factory()->client()->ready()->create();
        $sana = $this->freelancer('Sana');
        $this->browser($client)->get('/saved')->assertOk()->assertSee('Nothing saved yet');

        $this->putJson("/freelancers/{$sana->slug}/save")->assertNoContent();
        $this->putJson("/freelancers/{$sana->slug}/save")->assertNoContent();
        $this->assertDatabaseCount('saved_freelancers', 1);
        $this->get('/saved')->assertSee('Sana Test');
        $this->get('/find-talent')->assertSee('aria-pressed="true"', false);

        $this->deleteJson("/freelancers/{$sana->slug}/save")->assertNoContent();
        $this->assertDatabaseCount('saved_freelancers', 0);
        $this->putJson('/freelancers/nobody-here/save')->assertNotFound();

        $this->browser($sana)->putJson("/freelancers/{$sana->slug}/save")->assertForbidden();
    }

    public function test_a_client_invites_a_freelancer(): void
    {
        $client = User::factory()->client()->ready()->create();
        $project = Project::factory()->create(['user_id' => $client->id, 'title' => 'Shop website']);
        $other = Project::factory()->create();
        $sana = $this->freelancer('Sana');

        $this->browser($client)->get("/freelancers/{$sana->slug}?invite=1")->assertOk()->assertSee('Invite to a project')->assertSee('Shop website')->assertDontSee($other->title);
        $this->post("/freelancers/{$sana->slug}/invite", ['project' => $project->id, 'message' => 'Please apply'])
            ->assertRedirect($sana->profile_url)->assertSessionHas('status'); // not back to ?invite=1, which opens the form again
        $this->post("/freelancers/{$sana->slug}/invite", ['project' => $project->id])->assertSessionHasErrorsIn('invite', 'project');
        $this->post("/freelancers/{$sana->slug}/invite", ['project' => $other->id])->assertSessionHasErrorsIn('invite', 'project');
        $this->assertSame(1, Invitation::count());
        $this->get("/freelancers/{$sana->slug}")->assertSee('Shop website (already invited)');

        // The freelancer sees it, opens the form with the message, and can decline.
        $invitation = Invitation::sole();
        $this->browser($sana)->get('/proposals')->assertOk()->assertSee('Shop website')->assertSee('Please apply')->assertViewHas('tab', 'invites');
        $this->get("/projects/{$project->slug}/proposal")->assertOk()->assertSee('invited you to this project');
        $this->get('/dashboard')->assertSee('Invitation');
        $this->post("/invitations/{$invitation->id}/decline")->assertSessionHas('status');
        $this->assertSame('declined', $invitation->fresh()->status);
        $this->get('/proposals')->assertViewHas('lists', fn ($lists) => $lists['invites']->isEmpty());

        $this->browser($client)->post("/freelancers/{$sana->slug}/invite", ['project' => $project->id])->assertSessionHasErrorsIn('invite', 'project');
    }

    public function test_invitations_follow_the_rules_of_the_project(): void
    {
        $client = User::factory()->client()->ready()->create();
        $local = Project::factory()->create(['user_id' => $client->id, 'talent_scope' => 'pakistan']);
        $applied = Project::factory()->create(['user_id' => $client->id]);
        $tom = $this->freelancer('Tom', [], ['country_code' => 'GB']);
        Proposal::factory()->create(['project_id' => $applied->id, 'user_id' => $tom->id]);

        $this->browser($client);
        $this->post("/freelancers/{$tom->slug}/invite", ['project' => $local->id])->assertSessionHasErrorsIn('invite', ['project' => 'This project is only for freelancers based in Pakistan.']);
        $this->post("/freelancers/{$tom->slug}/invite", ['project' => $applied->id])->assertSessionHasErrorsIn('invite', 'project');
        $this->assertSame(0, Invitation::count());

        // Another freelancer cannot decline someone else's invitation.
        $invitation = Invitation::create(['project_id' => $applied->id, 'freelancer_id' => User::factory()->ready()->create()->id]);
        $this->browser($tom)->post("/invitations/{$invitation->id}/decline")->assertNotFound();
    }
}
