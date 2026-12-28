<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AdminActivity;
use App\Models\Contract;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The activity log: what freelancers, clients and admins did. */
class ActivityTest extends TestCase
{
    private function admin(string $role = 'super_admin'): static
    {
        $admin = Admin::firstOrCreate(['email' => "{$role}@example.com"], ['name' => 'Admin', 'password' => 'admin-pass-1', 'role' => $role]);

        return $this->browser()->actingAs($admin, 'admin');
    }

    /** @return array<int, string> what this person did, oldest first */
    private function log(User $user): array
    {
        return UserActivity::where('user_id', $user->id)->orderBy('id')->pluck('description')->all();
    }

    public function test_logging_in_and_out(): void
    {
        $user = User::factory()->ready()->create(['password' => 'secret123', 'last_login_at' => now()->subDay()]);
        foreach ([1, 2] as $try) {
            $this->browser()->post('/login', ['login' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('login');
        }
        $this->post('/login', ['login' => 'nobody@example.com', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => $user->email, 'password' => 'secret123'])->assertRedirect('/dashboard');
        $this->put('/settings/password', ['current_password' => 'secret123', 'password' => 'secret456', 'password_confirmation' => 'secret456'])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->assertSame(['Someone tried to log in with a wrong password', 'Logged in', 'Changed the password', 'Logged out'], $this->log($user), 'The same thing twice in a row is one entry');
        $this->assertSame('127.0.0.1', UserActivity::latest('id')->value('ip_address'));

        $new = User::factory()->create(['password' => 'secret123', 'last_login_at' => null]);
        $this->browser()->post('/login', ['login' => $new->email, 'password' => 'secret123']);
        $this->assertSame(['Signed up as a freelancer'], $this->log($new));
    }

    public function test_the_whole_way_from_a_project_to_feedback(): void
    {
        Storage::fake('local');
        $client = User::factory()->client()->ready()->create();
        $sana = User::factory()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Rind']);
        $this->browser($client)->postJson('/projects', [
            'title' => 'Website for a shop', 'category' => 'dev', 'skills' => ['PHP', 'Laravel', 'MySQL'], 'description' => str_repeat('A small shop needs a website. ', 5), 'budget_type' => 'fixed',
            'currency' => 'PKR', 'budget_min' => 50000, 'size' => 'small', 'duration' => 'under_1_month', 'experience_level' => 'entry', 'commitment' => 'part_time', 'talent_scope' => 'worldwide',
        ])->assertOk();
        $project = $client->projects()->firstOrFail();
        $this->browser($sana)->postJson("/projects/{$project->slug}/proposal", self::SIGNED + ['amount' => '40000', 'currency' => 'PKR', 'duration' => '1_to_2_weeks', 'start_date' => today()->toDateString(), 'cover_letter' => str_repeat('I can do this. ', 8)])->assertOk();
        $bid = $sana->proposals()->firstOrFail();
        $this->browser($client)->post("/proposals/{$bid->id}/shortlist");
        $this->post("/proposals/{$bid->id}/accept", self::SIGNED + ['terms' => $bid->fresh()->termsKey()])->assertSessionHasNoErrors();
        $contract = Contract::firstOrFail();
        $step = $contract->milestones()->firstOrFail();
        $this->browser($sana)->post("/workspace/{$contract->id}/milestones/{$step->id}/submit", ['note' => 'Everything is ready for you.'])->assertSessionHasNoErrors();
        $this->browser($client)->post("/workspace/{$contract->id}/milestones/{$step->id}/approve");
        $this->post("/workspace/{$contract->id}/end", ['rating' => 5]);

        $this->assertSame([
            'Posted the project “Website for a shop” with a budget of Rs 50,000', 'Shortlisted the bid of Sana Rind on “Website for a shop”', 'Hired Sana Rind for Rs 40,000: “Website for a shop”',
            "Approved “{$step->title}” in “Website for a shop”", 'Ended the contract “Website for a shop”', 'Left feedback for “Website for a shop”',
        ], $this->log($client));
        $this->assertSame(['Sent a bid of Rs 40,000 on “Website for a shop”', "Submitted “{$step->title}” for review in “Website for a shop”"], $this->log($sana));

        // Each entry leads to what it is about; people and moderators see less
        $this->admin()->get('/admin/activity')->assertOk()->assertSee("/admin/projects/{$project->id}")->assertSee("/admin/bids/{$bid->id}")->assertSee("/admin/contracts/{$contract->id}")->assertSee('127.0.0.1');
        $this->get('/admin')->assertOk()->assertSee('Hired Sana Rind for Rs 40,000');
        $this->get("/admin/users/{$sana->id}?tab=history")->assertOk()->assertSee('What Sana did')->assertSee('Sent a bid of Rs 40,000')->assertSee('127.0.0.1')->assertDontSee('Posted the project');
        $this->admin('moderator')->get("/admin/users/{$sana->id}?tab=history")->assertOk()->assertSee('Sent a bid of Rs 40,000')->assertDontSee('127.0.0.1');
        $this->get('/admin/activity')->assertForbidden();
        $this->get('/admin')->assertOk()->assertDontSee(route('admin.activity').'"', false);
    }

    public function test_changes_to_a_profile(): void
    {
        $sana = User::factory()->ready()->create();
        $this->browser($sana)->putJson('/profile/skills', ['skills' => ['PHP', 'Laravel', 'MySQL']])->assertOk();
        $this->putJson('/profile/settings', ['visibility' => 'members', 'project_preference' => 'both'])->assertOk();
        $this->postJson('/profile/items/languages', ['name' => 'Sindhi', 'level' => 'Native'])->assertOk();
        $this->deleteJson('/profile/items/languages/'.$sana->freelancerProfile->languages()->where('name', 'Sindhi')->value('id'))->assertOk();
        $this->assertSame(['Changed the skills', 'Changed who can see the profile: only logged-in users', 'Added the language “Sindhi”', 'Removed the language “Sindhi”'], $this->log($sana));
    }

    public function test_searching_the_log(): void
    {
        [$sana, $client] = [User::factory()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Rind']), User::factory()->client()->ready()->create()];
        $project = Project::factory()->create(['title' => 'Paint a mural']);
        UserActivity::record('bid.sent', 'Sent a bid on “Paint a mural”', $project, $sana);
        UserActivity::record('account.logged_in', 'Logged in', user: $client);
        UserActivity::where('user_id', $client->id)->update(['created_at' => now()->subDays(20)]);
        AdminActivity::create(['action' => 'skill.approved', 'description' => 'Approved the skill Rilli']);

        $found = fn (string $query) => collect($this->get("/admin/activity?{$query}")->assertOk()->viewData('entries')->items())->pluck('description')->all();
        $this->admin();
        [$bid, $login] = ['Sent a bid on “Paint a mural”', 'Logged in'];
        $this->assertSame([$login, $bid], $found(''));
        $this->assertSame([$bid], $found('q=mural'));
        $this->assertSame([$bid], $found('q=Sana+Rind'));
        $this->assertSame([$login], $found('role=client'));
        $this->assertSame([$login], $found('type=account'));
        $this->assertSame([$bid], $found('from='.today()->subDays(3)->toDateString()));
        $this->assertSame([$login], $found('to='.today()->subDays(3)->toDateString()));
        $this->assertSame([$login, $bid], $found('type=nothing&role=admin&from=never'));
        $this->assertSame(['Approved the skill Rilli'], $found('by=admins&q=Rilli'));

        // What an entry is about may be gone; entries of users go after a year, those of admins stay
        $project->forceDelete();
        $this->get('/admin/activity')->assertOk()->assertSee('Paint a mural')->assertDontSee("/admin/projects/{$project->id}");
        UserActivity::where('user_id', $client->id)->update(['created_at' => now()->subDays(366)]);
        AdminActivity::query()->update(['created_at' => now()->subDays(366)]);
        $this->artisan('model:prune')->assertSuccessful();
        $this->assertSame([1, 1], [UserActivity::count(), AdminActivity::count()]);
    }

    public function test_the_log_starts_with_what_the_website_already_knew(): void
    {
        $contract = WorkspaceTest::contract();
        UserActivity::query()->delete();
        $migration = require database_path('migrations/2026_12_28_000200_create_user_activities.php');
        (fn () => $this->addWhatIsKnown())->call($migration);
        $title = $contract->project->title;
        $this->assertContains("Sent a bid on “{$title}”", $this->log($contract->freelancer));
        $this->assertContains('Accepted the offer for “Shop website”', $this->log($contract->freelancer));
        $this->assertContains("Posted the project “{$title}”", $this->log($contract->client));
        $this->assertTrue(UserActivity::where('action', 'bid.sent')->firstOrFail()->subject->is(Proposal::firstOrFail()));
        $this->admin()->get('/admin/activity')->assertOk()->assertSee("/admin/contracts/{$contract->id}");
    }
}
