<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\Project;
use App\Models\Skill;
use App\Models\User;
use Tests\TestCase;

class AdminTest extends TestCase
{
    private function admin(string $role = 'super_admin'): Admin
    {
        return Admin::create(['name' => ucfirst($role), 'email' => "{$role}@example.com", 'password' => 'admin-pass-1', 'role' => $role]);
    }

    private function login(string $role = 'super_admin'): Admin
    {
        $admin = $this->admin($role);
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    public function test_the_panel_is_closed_to_everyone_else(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->actingAs(User::factory()->ready()->create())->get('/admin/freelancers')->assertRedirect('/admin/login');
    }

    public function test_login_and_logout(): void
    {
        $admin = $this->admin();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => strtoupper($admin->email), 'password' => 'admin-pass-1'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('admin');

        $admin->update(['is_active' => false]);
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'admin-pass-1'])->assertSessionHasErrors('email');
    }

    public function test_login_is_limited(): void
    {
        $admin = $this->admin();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'admin-pass-1'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_an_admin_made_inactive_is_logged_out(): void
    {
        $admin = $this->login();
        $this->get('/admin')->assertOk();
        $admin->update(['is_active' => false]);
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_every_page_opens(): void
    {
        $this->login();
        $user = User::factory()->ready()->create();
        $client = User::factory()->client()->create();
        $message = ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'subject' => 'S', 'message' => 'Hello there']);
        $project = Project::factory()->skills(['PHP'])->create();
        foreach (['', "/projects/{$project->id}", '/projects', "/users/{$project->user_id}", '/freelancers', '/clients', "/users/{$user->id}", "/users/{$client->id}", '/categories', '/skills', '/skills?tab=approved', '/messages', "/messages/{$message->id}", '/admins', '/activity', '/account'] as $url) {
            $this->get("/admin{$url}")->assertOk();
        }
        $this->assertSame('read', $message->fresh()->status);
    }

    public function test_moderators_cannot_open_super_admin_pages(): void
    {
        $this->login('moderator');
        $this->get('/admin/freelancers')->assertOk();
        foreach (['/admin/admins', '/admin/activity', '/admin/people/freelancers/export'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/admin/admins', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'super_admin'])->assertForbidden();
        $this->assertDatabaseCount('admins', 1);
    }

    public function test_finding_users(): void
    {
        $this->login();
        User::factory()->ready()->create(['first_name' => 'Sana', 'last_name' => 'Rind', 'phone' => '+923001234567']);
        User::factory()->client()->unverified()->create(['first_name' => 'Bilal']);
        foreach (['', 'q=sana+rind', 'q=0300-1234567', 'status=active', 'country=PK'] as $query) {
            $this->get("/admin/freelancers?{$query}")->assertSee('Sana Rind')->assertDontSee('Bilal');
        }
        foreach (['q=%25', 'country=GB', 'status=suspended', 'status=unverified', 'status=no_profile'] as $query) {
            $this->get("/admin/freelancers?{$query}")->assertOk()->assertSee('No freelancers found')->assertDontSee('Sana Rind');
        }
        foreach (['', 'status=unverified', 'status=unverified&sort=spent&q=bilal'] as $query) {
            $this->get("/admin/clients?{$query}")->assertSee('Bilal')->assertDontSee('Sana Rind');
        }
        $this->get('/admin/freelancers')->assertSeeInOrder(['Active <b>1</b>', 'Suspended <b>0</b>', 'All countries', 'Freelancers from', 'data-count="1"', 'Pakistan', 'Other countries', 'United Kingdom'], false)->assertDontSee('</i>Clear</a>', false);
        $this->get('/admin/freelancers?country=PK')->assertSee('</i>Clear</a>', false);
        $this->get('/admin/users')->assertRedirect('/admin/freelancers'); // was one list of all accounts
    }

    public function test_suspend_and_reactivate(): void
    {
        $admin = $this->login('moderator');
        $user = User::factory()->ready()->create();
        $this->post("/admin/users/{$user->id}/suspend", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->get('/admin/freelancers')->assertSee("/admin/users/{$user->id}/suspend")->assertDontSee('Reactivate');
        $this->from('/admin/freelancers?status=active')->post("/admin/users/{$user->id}/suspend", ['reason' => 'Spam profile'])->assertRedirect('/admin/freelancers?status=active')->assertSessionHas('status');
        $this->get('/admin/freelancers?status=suspended')->assertSee($user->full_name)->assertSee("/admin/users/{$user->id}/reactivate")->assertDontSee("/admin/users/{$user->id}/suspend");
        $this->assertTrue($user->fresh()->isSuspended());
        $this->assertDatabaseHas('admin_activities', ['action' => 'user.suspended', 'subject_id' => $user->id]);
        $this->browser()->get($user->profile_url)->assertNotFound();

        $this->actingAs($admin, 'admin')->post("/admin/users/{$user->id}/reactivate")->assertSessionHas('status');
        $this->assertFalse($user->fresh()->isSuspended());
        $this->browser()->get($user->profile_url)->assertOk();
    }

    public function test_marking_an_email_as_verified(): void
    {
        $this->login();
        $user = User::factory()->unverified()->create();
        $this->post("/admin/users/{$user->id}/verify-email")->assertSessionHas('status');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_export_cannot_carry_spreadsheet_formulas(): void
    {
        $this->login();
        User::factory()->create(['first_name' => '=HYPERLINK("http://x")', 'last_name' => 'A', 'phone' => '+923001234567']);
        $csv = $this->get('/admin/people/freelancers/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString(',+923001234567,', $csv);
    }

    public function test_categories(): void
    {
        $this->login();
        $form = ['name' => 'Design', 'icon' => 'bi-palette', 'sort_order' => 2, 'is_active' => 1];
        $this->post('/admin/categories', ['icon' => '"><script>'] + $form)->assertSessionHasErrors('icon');
        $this->post('/admin/categories', $form)->assertSessionHas('status');
        $category = Category::firstWhere('slug', 'design');
        $this->put("/admin/categories/{$category->id}", ['name' => 'Zari Work', 'is_active' => 0] + $form)->assertSessionHas('status');
        $this->assertSame(['design', 'Zari Work', false], [$category->fresh()->slug, $category->fresh()->name, $category->fresh()->is_active]);
        $this->assertFalse(Category::active()->get()->contains($category));

        User::factory()->ready()->create()->freelancerProfile->update(['category_id' => $category->id]);
        $this->delete("/admin/categories/{$category->id}")->assertSessionHas('error');
        $this->assertModelExists($category);

        $used = Project::factory()->create(['category_id' => Category::create(['slug' => 'b', 'name' => 'B', 'icon' => 'bi-grid'])->id])->category;
        $this->delete("/admin/categories/{$used->id}")->assertSessionHas('error');
        $this->assertModelExists($used);
    }

    public function test_skills_are_approved_merged_and_deleted(): void
    {
        $this->login();
        $first = User::factory()->ready()->create()->freelancerProfile;
        $second = User::factory()->ready()->create()->freelancerProfile;
        $first->syncSkillNames(['Larvel', 'PHP']);
        $second->syncSkillNames(['Larvel', 'Laravel', 'Vue']);

        $project = Project::factory()->skills(['Larvel'])->create();
        $both = Project::factory()->skills(['Larvel', 'Laravel'])->create();
        $typo = Skill::firstWhere('name', 'Larvel');
        $this->put("/admin/skills/{$typo->id}", ['name' => 'Laravel'])->assertSessionHasErrors('name');
        $this->post("/admin/skills/{$typo->id}/merge", ['into' => 'Vue'])->assertSessionHasErrors('into'); // Vue is not approved yet
        $this->post("/admin/skills/{$typo->id}/merge", ['into' => 'Laravel'])->assertSessionHas('status');
        $this->assertModelMissing($typo);
        $this->assertSame(['Laravel', 'PHP'], $first->fresh()->skills->pluck('name')->all());
        $this->assertSame(['Laravel', 'Vue'], $second->fresh()->skills->pluck('name')->all());

        $this->assertSame(['Laravel'], $project->skills()->pluck('name')->all());
        $this->assertSame(['Laravel'], $both->skills()->pluck('name')->all());

        $vue = Skill::firstWhere('name', 'Vue');
        $this->put("/admin/skills/{$vue->id}", ['name' => 'Vue.js', 'categories' => [Category::first()->id]])->assertSessionHas('status');
        $this->assertTrue($vue->fresh()->is_approved);
        $this->delete("/admin/skills/{$vue->id}")->assertSessionHas('status');
        $this->assertSame(['Laravel'], $second->fresh()->skills->pluck('name')->all());
    }

    public function test_projects(): void
    {
        $admin = $this->login('moderator');
        $project = Project::factory()->create(['title' => 'Pay me first']);
        Project::factory()->create(['title' => 'Honest work']);
        $this->get('/admin/projects?q=pay+me')->assertSee('Pay me first')->assertDontSee('Honest work');
        $this->get("/admin/projects?client={$project->user_id}")->assertSee('Pay me first')->assertDontSee('Honest work');

        $this->post("/admin/projects/{$project->id}/feature", ['featured' => 1])->assertSessionHas('status');
        $this->assertTrue($project->fresh()->is_featured);
        $this->get('/admin/projects?status=featured')->assertSee('Pay me first')->assertDontSee('Honest work');

        $this->post("/admin/projects/{$project->id}/remove", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->post("/admin/projects/{$project->id}/remove", ['reason' => 'Asks for money'])->assertSessionHas('status');
        $this->assertFalse($project->fresh()->is_featured);
        $this->post("/admin/projects/{$project->id}/feature", ['featured' => 1])->assertSessionHas('error');
        $this->assertDatabaseHas('admin_activities', ['action' => 'project.removed', 'subject_id' => $project->id]);

        $this->browser()->get("/projects/{$project->slug}")->assertNotFound();
        $this->get('/find-work')->assertDontSee('Pay me first');
        // The client sees why, and cannot change or reopen it.
        $this->browser($project->client)->get("/projects/{$project->slug}")->assertOk()->assertSee('Asks for money');
        $this->get('/dashboard?tab=closed')->assertSee('Asks for money');
        $this->post("/projects/{$project->slug}/reopen")->assertForbidden();
        $this->get("/projects/{$project->slug}/edit")->assertForbidden();

        $this->browser()->actingAs($admin, 'admin')->post("/admin/projects/{$project->id}/restore")->assertSessionHas('status');
        $this->assertTrue($project->fresh()->isOpen());
        $project->refresh()->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
        $this->post("/admin/projects/{$project->id}/remove", ['reason' => 'Asks for money']);
        $this->post("/admin/projects/{$project->id}/restore");
        $this->assertSame('closed', $project->fresh()->status);
    }

    public function test_messages(): void
    {
        $admin = $this->login('moderator');
        $message = ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'subject' => 'S', 'message' => 'Hello there']);
        $this->put("/admin/messages/{$message->id}", ['status' => 'resolved']);
        $this->assertSame(['resolved', $admin->id], [$message->fresh()->status, $message->fresh()->handled_by]);
        $this->put("/admin/messages/{$message->id}", ['status' => 'read']);
        $this->assertNull($message->fresh()->handled_by);
    }

    public function test_managing_admins(): void
    {
        $me = $this->login();
        $new = $this->post('/admin/admins', ['name' => 'Mod', 'email' => 'Mod@Example.com', 'role' => 'moderator'])->getSession()->get('new_password');
        $this->assertSame('mod@example.com', $new['email']);
        $mod = Admin::firstWhere('email', 'mod@example.com');
        $this->assertTrue(password_verify($new['password'], $mod->password));

        $this->put("/admin/admins/{$me->id}", ['name' => 'Me', 'role' => 'moderator', 'is_active' => 0])->assertSessionHas('error');
        $this->assertTrue($me->fresh()->isSuper() && $me->fresh()->is_active);
        $this->put("/admin/admins/{$mod->id}", ['name' => 'Mod', 'role' => 'moderator', 'is_active' => 0])->assertSessionHas('status');
        $this->assertFalse($mod->fresh()->is_active);
    }

    public function test_changing_my_password(): void
    {
        $admin = $this->login();
        $form = ['name' => 'New Name', 'password' => 'another-pass-2', 'password_confirmation' => 'another-pass-2'];
        $this->put('/admin/account', $form)->assertSessionHasErrors('current_password');
        $this->put('/admin/account', $form + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->put('/admin/account', $form + ['current_password' => 'admin-pass-1'])->assertSessionHas('status');
        $this->assertTrue(password_verify('another-pass-2', $admin->fresh()->password));
        $this->get('/admin')->assertOk();
    }

    public function test_the_first_admin_is_created_from_the_command_line(): void
    {
        $this->artisan('admin:create', ['name' => 'Boss', 'email' => 'boss@example.com'])->assertSuccessful();
        $this->artisan('admin:create', ['name' => 'Boss', 'email' => 'boss@example.com'])->assertFailed();
        $this->assertTrue(Admin::firstWhere('email', 'boss@example.com')->isSuper());
    }
}
