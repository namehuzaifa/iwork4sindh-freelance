<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Project;
use App\Models\User;
use App\Notifications\SiteNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Module 11: what the live website needs besides its pages. */
class LaunchTest extends TestCase
{
    public function test_search_engines_get_robots_and_a_sitemap(): void
    {
        $open = Project::factory()->create(['title' => 'Logo for a tea shop']);
        $removed = Project::factory()->create(['title' => 'Removed one', 'status' => Project::REMOVED]);
        $freelancer = User::factory()->ready()->create();
        $suspended = User::factory()->ready()->create(['status' => 'suspended']);

        $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('Disallow: /admin')->assertSee('Sitemap: '.route('sitemap'));
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee(route('projects.show', $open->slug))->assertDontSee($removed->slug)
            ->assertSee($freelancer->profile_url)->assertDontSee($suspended->slug)
            ->assertSee($open->client->profile_url)->assertSee(route('find-talent'));
    }

    public function test_pages_send_security_headers(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()')
            ->assertHeaderMissing('Strict-Transport-Security'); // only on the live HTTPS site
    }

    public function test_emails_can_wait_in_the_queue_while_the_notice_is_saved_at_once(): void
    {
        config(['queue.default' => 'database']);
        Mail::fake();
        $contract = WorkspaceTest::contract();

        $this->browser($contract->client)->postJson('/messages/'.Conversation::sole()->id, ['body' => 'Hello!'])->assertOk();
        $this->assertSame(1, $contract->freelancer->notifications()->count(), 'On the site at once');
        $this->assertSame(1, DB::table('jobs')->count(), 'The email waits for the cron job');
        Mail::assertNothingOutgoing();

        $this->artisan('queue:work', ['--stop-when-empty' => true])->assertSuccessful();
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(1, $contract->freelancer->notifications()->count(), 'Not saved a second time');
    }

    public function test_emails_show_typed_links_as_text(): void
    {
        $user = User::factory()->ready()->create(['first_name' => 'Sana']);
        $notice = new SiteNotification('account', 'bi-chat', '[Click here](https://evil.example)', 'sent you a message', '/messages', 'Open');
        $html = (string) $notice->toMail($user)->render();

        $this->assertStringNotContainsString('href="https://evil.example"', $html);
        $this->assertStringContainsString('[Click here](https://evil.example)', $html);
    }

    public function test_a_notice_link_only_leads_to_this_site(): void
    {
        $user = User::factory()->ready()->create();
        $this->browser($user);
        foreach (['/\\evil.example' => '/dashboard', '//evil.example' => '/dashboard', 'https://evil.example' => '/dashboard', '/projects' => '/projects'] as $url => $goes) {
            $user->notifications()->delete();
            $user->notify(new SiteNotification('account', 'bi-bell', null, 'Test', $url, 'Open'));
            $this->get('/notifications/'.$user->notifications()->sole()->id)->assertRedirect($goes);
        }
    }

    public function test_the_launch_check_lists_what_to_fix(): void
    {
        User::factory()->create(['email' => 'ali@demo.test']);

        $this->artisan('launch:check')
            ->expectsOutputToContain('Set APP_ENV=production')
            ->expectsOutputToContain('Delete the @demo.test accounts')
            ->assertFailed();
    }
}
